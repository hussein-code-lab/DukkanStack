<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Inventory\Listeners;

use DukkanStack\Modules\Inventory\Events\LowStockReached;
use DukkanStack\Modules\Inventory\Notifications\LowStockAlertNotification;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

final class AlertWarehouseLowStockListener implements ShouldHandleEventsAfterCommit, ShouldQueue
{
    use InteractsWithQueue;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [5, 15, 60];

    public function handle(LowStockReached $event): void
    {
        Log::warning('Inventory low stock threshold reached.', [
            'sku' => $event->sku,
            'available_quantity' => $event->availableQuantity,
            'threshold' => $event->threshold,
            'reference_id' => $event->referenceId,
        ]);

        $configuredEmail = config('services.warehouse.alert_email', 'warehouse@dukkanstack.com');
        $alertEmail = is_string($configuredEmail) && trim($configuredEmail) !== ''
            ? trim($configuredEmail)
            : 'warehouse@dukkanstack.com';

        Notification::route('mail', $alertEmail)
            ->notify(new LowStockAlertNotification(
                sku: $event->sku,
                availableQuantity: $event->availableQuantity,
                threshold: $event->threshold,
                referenceId: $event->referenceId,
            ));
    }
}
