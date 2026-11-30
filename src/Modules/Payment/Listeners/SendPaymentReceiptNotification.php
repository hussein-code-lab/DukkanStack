<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Payment\Listeners;

use DukkanStack\Modules\Order\Contracts\OrderContract;
use DukkanStack\Modules\Payment\Events\PaymentSucceeded;
use DukkanStack\Modules\Payment\Notifications\PaymentReceiptNotification;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Notification;

final class SendPaymentReceiptNotification implements ShouldHandleEventsAfterCommit, ShouldQueue
{
    use InteractsWithQueue;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [5, 15, 60];

    public function __construct(
        private readonly OrderContract $orders,
    ) {}

    public function handle(PaymentSucceeded $event): void
    {
        $order = $this->orders->findOrderById($event->payment->orderId);

        if ($order === null) {
            return;
        }

        Notification::route('mail', $order->customerEmail)
            ->notify(new PaymentReceiptNotification($event->payment));
    }
}
