<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Payment\Notifications;

use DukkanStack\Modules\Payment\DTOs\PaymentDTO;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class PaymentReceiptNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly PaymentDTO $payment,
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
            ->subject("Payment Receipt — {$this->payment->orderNumber}")
            ->greeting('Payment Confirmed!')
            ->line("We received your payment of **{$this->payment->amount->format()}** for order **{$this->payment->orderNumber}**.")
            ->line("Reference: `{$this->payment->providerReference}`");
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'payment_id' => $this->payment->id,
            'order_id' => $this->payment->orderId,
            'order_number' => $this->payment->orderNumber,
            'provider_reference' => $this->payment->providerReference,
            'amount' => $this->payment->amount->amount,
            'currency' => $this->payment->amount->currency,
        ];
    }
}
