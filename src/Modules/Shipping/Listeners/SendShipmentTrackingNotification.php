<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Shipping\Listeners;

use DukkanStack\Modules\Order\Contracts\OrderContract;
use DukkanStack\Modules\Shipping\Events\ShipmentDispatched;
use DukkanStack\Modules\Shipping\Notifications\ShipmentDispatchedNotification;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Notification;

final class SendShipmentTrackingNotification implements ShouldHandleEventsAfterCommit, ShouldQueue
{
    use InteractsWithQueue;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [5, 15, 60];

    public function __construct(
        private readonly OrderContract $orders,
    ) {}

    public function handle(ShipmentDispatched $event): void
    {
        $order = $this->orders->findOrderById($event->shipment->orderId);

        if ($order === null) {
            return;
        }

        Notification::route('mail', $order->customerEmail)
            ->notify(new ShipmentDispatchedNotification($event->shipment));
    }
}
