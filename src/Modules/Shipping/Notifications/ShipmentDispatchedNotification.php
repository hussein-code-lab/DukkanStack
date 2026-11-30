<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Shipping\Notifications;

use DukkanStack\Modules\Shipping\DTOs\ShipmentDTO;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class ShipmentDispatchedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly ShipmentDTO $shipment,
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
        $carrier = strtoupper($this->shipment->provider);

        return (new MailMessage)
            ->subject("Your Order {$this->shipment->orderNumber} Has Shipped!")
            ->greeting('Your package is on its way!')
            ->line("Order **{$this->shipment->orderNumber}** has been handed over to **{$carrier}**.")
            ->line("Tracking Number: **{$this->shipment->trackingNumber}**");
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'shipment_id' => $this->shipment->id,
            'order_id' => $this->shipment->orderId,
            'order_number' => $this->shipment->orderNumber,
            'provider' => $this->shipment->provider,
            'tracking_number' => $this->shipment->trackingNumber,
        ];
    }
}
