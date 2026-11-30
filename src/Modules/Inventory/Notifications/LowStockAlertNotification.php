<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Inventory\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class LowStockAlertNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $sku,
        public readonly int $availableQuantity,
        public readonly int $threshold,
        public readonly string $referenceId,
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
            ->subject("Low Stock Alert — {$this->sku}")
            ->greeting('Warehouse Inventory Alert')
            ->line("SKU **{$this->sku}** dropped to **{$this->availableQuantity}** available units (threshold: {$this->threshold}).")
            ->line("Triggered by reference: `{$this->referenceId}`");
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'sku' => $this->sku,
            'available_quantity' => $this->availableQuantity,
            'threshold' => $this->threshold,
            'reference_id' => $this->referenceId,
        ];
    }
}
