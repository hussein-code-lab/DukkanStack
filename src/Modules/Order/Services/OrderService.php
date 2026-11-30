<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Order\Services;

use DukkanStack\Modules\Order\Actions\PlaceOrderAction;
use DukkanStack\Modules\Order\Actions\TransitionOrderStatusAction;
use DukkanStack\Modules\Order\Contracts\OrderContract;
use DukkanStack\Modules\Order\DTOs\CheckoutDTO;
use DukkanStack\Modules\Order\DTOs\CustomerOrderStatsDTO;
use DukkanStack\Modules\Order\DTOs\DailyOrderTrendPointDTO;
use DukkanStack\Modules\Order\DTOs\OrderDashboardMetricsDTO;
use DukkanStack\Modules\Order\DTOs\OrderDTO;
use DukkanStack\Modules\Order\DTOs\PaginatedOrdersDTO;
use DukkanStack\Modules\Order\Enums\OrderStatus;
use DukkanStack\Modules\Order\Models\Order;
use DukkanStack\Modules\Order\States\OrderState;
use DukkanStack\Shared\ValueObjects\Money;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

final readonly class OrderService implements OrderContract
{
    public function __construct(
        private PlaceOrderAction $placeOrderAction,
        private TransitionOrderStatusAction $transitionStatusAction,
    ) {}

    public function placeOrder(CheckoutDTO $dto): OrderDTO
    {
        return $this->placeOrderAction->handle($dto);
    }

    public function findOrderById(string $orderId): ?OrderDTO
    {
        $order = Order::query()
            ->with('items')
            ->whereKey($orderId)
            ->first();

        return $order !== null ? OrderDTO::fromModel($order) : null;
    }

    public function findOrderByReference(string $reference): ?OrderDTO
    {
        $clean = trim($reference);

        if ($clean === '') {
            return null;
        }

        if (Str::isUuid($clean)) {
            return $this->findOrderById($clean);
        }

        $order = Order::query()
            ->with('items')
            ->where('order_number', strtoupper($clean))
            ->first();

        return $order !== null ? OrderDTO::fromModel($order) : null;
    }

    public function getOrdersForUser(int|string $userId, int $perPage = 10, int $page = 1): PaginatedOrdersDTO
    {
        $resolvedUserId = (int) $userId;
        $safePerPage = max(1, min(50, $perPage));
        $safePage = max(1, $page);

        $paginator = Order::query()
            ->with('items')
            ->where('user_id', $resolvedUserId)
            ->latest('created_at')
            ->paginate(perPage: $safePerPage, page: $safePage);

        /** @var list<OrderDTO> $items */
        $items = [];
        foreach ($paginator->items() as $order) {
            $items[] = OrderDTO::fromModel($order);
        }

        return new PaginatedOrdersDTO(
            items: $items,
            total: $paginator->total(),
            perPage: $paginator->perPage(),
            currentPage: $paginator->currentPage(),
            lastPage: $paginator->lastPage(),
        );
    }

    public function getCustomerOrderStats(int|string $userId): CustomerOrderStatsDTO
    {
        $resolvedUserId = (int) $userId;

        $totalOrders = Order::query()
            ->where('user_id', $resolvedUserId)
            ->count();

        $activeOrders = Order::query()
            ->where('user_id', $resolvedUserId)
            ->whereIn('status', [
                OrderStatus::Pending->value,
                OrderStatus::Paid->value,
                OrderStatus::Processing->value,
                OrderStatus::Shipped->value,
            ])
            ->count();

        $spentMinor = (int) Order::query()
            ->where('user_id', $resolvedUserId)
            ->whereIn('status', [
                OrderStatus::Paid->value,
                OrderStatus::Processing->value,
                OrderStatus::Shipped->value,
                OrderStatus::Delivered->value,
            ])
            ->sum('total_amount');

        return new CustomerOrderStatsDTO(
            totalOrders: $totalOrders,
            activeOrders: $activeOrders,
            totalSpent: new Money(max(0, $spentMinor), 'EGP'),
        );
    }

    public function getOrderDashboardMetrics(int $trendDays = 7): OrderDashboardMetricsDTO
    {
        $safeDays = max(1, min(90, $trendDays));

        $rawCounts = Order::query()
            ->toBase()
            ->selectRaw('status, COUNT(*) as aggregate_count')
            ->groupBy('status')
            ->pluck('aggregate_count', 'status');

        $statusBreakdown = [];
        foreach (OrderStatus::cases() as $case) {
            $val = $rawCounts->get($case->value, 0);
            $statusBreakdown[$case->value] = is_numeric($val) ? (int) $val : 0;
        }

        $confirmedStatuses = [
            OrderStatus::Paid->value,
            OrderStatus::Processing->value,
            OrderStatus::Shipped->value,
            OrderStatus::Delivered->value,
        ];

        $confirmedRevenueMinor = (int) Order::query()
            ->whereIn('status', $confirmedStatuses)
            ->sum('total_amount');

        $confirmedOrdersCount = $statusBreakdown[OrderStatus::Paid->value]
            + $statusBreakdown[OrderStatus::Processing->value]
            + $statusBreakdown[OrderStatus::Shipped->value]
            + $statusBreakdown[OrderStatus::Delivered->value];

        $avgMinor = $confirmedOrdersCount > 0
            ? (int) round($confirmedRevenueMinor / $confirmedOrdersCount, 0, PHP_ROUND_HALF_UP)
            : 0;

        $totalOrders = array_sum($statusBreakdown);
        $pendingOrders = $statusBreakdown[OrderStatus::Pending->value];
        $processingOrders = $statusBreakdown[OrderStatus::Processing->value];
        $activeOrders = $pendingOrders
            + $statusBreakdown[OrderStatus::Paid->value]
            + $processingOrders
            + $statusBreakdown[OrderStatus::Shipped->value];

        $startDate = Carbon::now()->subDays($safeDays - 1)->startOfDay();

        /** @var array<string, array{revenue_minor: int, orders_count: int, label: string}> $buckets */
        $buckets = [];
        for ($i = 0; $i < $safeDays; $i++) {
            $day = $startDate->copy()->addDays($i);
            $key = $day->format('Y-m-d');
            $buckets[$key] = [
                'revenue_minor' => 0,
                'orders_count' => 0,
                'label' => $day->format('m/d'),
            ];
        }

        $recentOrders = Order::query()
            ->select(['status', 'total_amount', 'created_at'])
            ->where('created_at', '>=', $startDate)
            ->get();

        foreach ($recentOrders as $recent) {
            $dayKey = $recent->created_at?->format('Y-m-d');
            if ($dayKey === null || ! isset($buckets[$dayKey])) {
                continue;
            }

            $buckets[$dayKey]['orders_count']++;

            if (in_array($recent->status->value, $confirmedStatuses, true)) {
                $buckets[$dayKey]['revenue_minor'] += $recent->total_amount;
            }
        }

        /** @var list<DailyOrderTrendPointDTO> $dailyTrend */
        $dailyTrend = [];
        foreach ($buckets as $dateKey => $bucket) {
            $dailyTrend[] = new DailyOrderTrendPointDTO(
                date: $dateKey,
                label: $bucket['label'],
                revenueMajor: round($bucket['revenue_minor'] / 100, 2),
                ordersCount: $bucket['orders_count'],
            );
        }

        return new OrderDashboardMetricsDTO(
            confirmedRevenue: new Money(max(0, $confirmedRevenueMinor), 'EGP'),
            averageOrderValue: new Money(max(0, $avgMinor), 'EGP'),
            totalOrders: $totalOrders,
            activeOrders: $activeOrders,
            pendingOrders: $pendingOrders,
            processingOrders: $processingOrders,
            statusBreakdown: $statusBreakdown,
            dailyTrend: $dailyTrend,
        );
    }

    public function canTransition(OrderStatus $from, OrderStatus $to): bool
    {
        return OrderState::fromStatus($from)->canTransitionTo($to);
    }

    public function markOrderAsPaid(string $orderId, string $paymentReference): OrderDTO
    {
        return $this->transitionStatusAction->handle(
            orderId: $orderId,
            targetStatus: OrderStatus::Paid,
            paymentReference: $paymentReference,
        );
    }

    public function markOrderProcessingForCod(string $orderId, string $paymentReference): OrderDTO
    {
        return $this->transitionStatusAction->handle(
            orderId: $orderId,
            targetStatus: OrderStatus::Processing,
            paymentReference: $paymentReference,
        );
    }

    public function cancelOrder(string $orderId, string $reason): OrderDTO
    {
        return $this->transitionStatusAction->handle(
            orderId: $orderId,
            targetStatus: OrderStatus::Cancelled,
            cancellationReason: $reason,
        );
    }

    public function transitionStatus(string $orderId, OrderStatus $targetStatus): OrderDTO
    {
        return $this->transitionStatusAction->handle(
            orderId: $orderId,
            targetStatus: $targetStatus,
        );
    }
}
