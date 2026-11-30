<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Order\Notifications;

use DukkanStack\Modules\Order\DTOs\OrderDTO;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class OrderPlacedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly OrderDTO $order,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Order Confirmation — {$this->order->orderNumber}")
            ->greeting('Thank you for shopping with DukkanStack!')
            ->line("Your order **{$this->order->orderNumber}** has been received.")
            ->line("Order Total: **{$this->order->total->format()}**")
            ->line('We will notify you as soon as your payment is confirmed and your items ship.');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'order_id' => $this->order->id,
            'order_number' => $this->order->orderNumber,
            'total_amount' => $this->order->total->amount,
            'currency' => $this->order->total->currency,
        ];
    }
}
