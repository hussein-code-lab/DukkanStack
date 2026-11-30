<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Order\DTOs;

use DukkanStack\Shared\ValueObjects\Money;

final readonly class OrderDashboardMetricsDTO
{
    /**
     * @param  array<string, int>  $statusBreakdown
     * @param  list<DailyOrderTrendPointDTO>  $dailyTrend
     */
    public function __construct(
        public Money $confirmedRevenue,
        public Money $averageOrderValue,
        public int $totalOrders,
        public int $activeOrders,
        public int $pendingOrders,
        public int $processingOrders,
        public array $statusBreakdown,
        public array $dailyTrend,
    ) {}
}
