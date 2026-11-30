<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Order\Listeners;

use DukkanStack\Modules\Order\Events\OrderPlaced;
use DukkanStack\Modules\Order\Notifications\OrderPlacedNotification;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Notification;

final class SendOrderConfirmationNotification implements ShouldHandleEventsAfterCommit, ShouldQueue
{
    use InteractsWithQueue;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [5, 15, 60];

    public function handle(OrderPlaced $event): void
    {
        Notification::route('mail', $event->order->customerEmail)
            ->notify(new OrderPlacedNotification($event->order));
    }
}
