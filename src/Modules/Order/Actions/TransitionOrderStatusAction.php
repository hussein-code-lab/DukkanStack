<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Order\Actions;

use DukkanStack\Modules\Inventory\Contracts\InventoryContract;
use DukkanStack\Modules\Order\DTOs\OrderDTO;
use DukkanStack\Modules\Order\Enums\OrderStatus;
use DukkanStack\Modules\Order\Events\OrderCancelled;
use DukkanStack\Modules\Order\Events\OrderPaid;
use DukkanStack\Modules\Order\Exceptions\OrderNotFoundException;
use DukkanStack\Modules\Order\Models\Order;
use DukkanStack\Modules\Order\Models\OrderItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final readonly class TransitionOrderStatusAction
{
    public function __construct(
        private InventoryContract $inventory,
    ) {}

    public function handle(
        string $orderId,
        OrderStatus $targetStatus,
        ?string $paymentReference = null,
        ?string $cancellationReason = null,
    ): OrderDTO {
        return DB::transaction(function () use ($orderId, $targetStatus, $paymentReference, $cancellationReason): OrderDTO {
            $order = Order::query()
                ->whereKey($orderId)
                ->lockForUpdate()
                ->first();

            if ($order === null) {
                throw new OrderNotFoundException($orderId);
            }

            $order->load('items');

            $previousStatus = $order->status;
            $nextState = $order->state()->transitionTo($targetStatus);

            $order->status = $nextState->status();
            $now = Carbon::now();

            if ($targetStatus === OrderStatus::Paid) {
                $order->paid_at = $now;
                $order->payment_reference = $paymentReference;
            } elseif ($targetStatus === OrderStatus::Processing && $paymentReference !== null) {
                $order->payment_reference = $paymentReference;
            } elseif ($targetStatus === OrderStatus::Shipped) {
                $order->shipped_at = $now;
            } elseif ($targetStatus === OrderStatus::Delivered) {
                $order->delivered_at = $now;
            } elseif ($targetStatus === OrderStatus::Cancelled) {
                $order->cancelled_at = $now;
                $order->cancellation_reason = $cancellationReason;
            }

            $order->save();

            /** @var list<OrderItem> $sortedItems */
            $sortedItems = $order->items->all();
            usort(
                $sortedItems,
                static fn (OrderItem $a, OrderItem $b): int => $a->sku <=> $b->sku,
            );

            if (
                $previousStatus === OrderStatus::Pending
                && ($targetStatus === OrderStatus::Paid || $targetStatus === OrderStatus::Processing)
            ) {
                foreach ($sortedItems as $item) {
                    $this->inventory->deductStock(
                        sku: $item->sku,
                        quantity: $item->quantity,
                        referenceId: $order->order_number,
                        fromReservation: true,
                        referenceType: 'order',
                        notes: $targetStatus === OrderStatus::Paid
                            ? 'Order payment confirmed'
                            : 'Cash on delivery order confirmed for fulfillment',
                    );
                }
            } elseif ($previousStatus === OrderStatus::Pending && $targetStatus === OrderStatus::Cancelled) {
                foreach ($sortedItems as $item) {
                    $this->inventory->releaseStock(
                        sku: $item->sku,
                        quantity: $item->quantity,
                        referenceId: $order->order_number,
                        referenceType: 'order',
                        notes: $cancellationReason,
                    );
                }
            } elseif ($previousStatus === OrderStatus::Paid && $targetStatus === OrderStatus::Cancelled) {
                foreach ($sortedItems as $item) {
                    $this->inventory->restockStock(
                        sku: $item->sku,
                        quantity: $item->quantity,
                        referenceId: $order->order_number,
                        referenceType: 'order_cancellation',
                        notes: $cancellationReason,
                    );
                }
            }

            $orderDTO = OrderDTO::fromModel($order);

            if ($targetStatus === OrderStatus::Paid) {
                OrderPaid::dispatch($orderDTO, (string) $paymentReference);
            } elseif ($targetStatus === OrderStatus::Cancelled) {
                OrderCancelled::dispatch($orderDTO, (string) $cancellationReason);
            }

            return $orderDTO;
        });
    }
}
