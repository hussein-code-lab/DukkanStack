<?php

declare(strict_types=1);

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use DukkanStack\Modules\Order\Models\Order;
use Filament\Resources\Pages\ViewRecord;

/**
 * @extends ViewRecord<Order>
 */
class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return OrderResource::lifecycleActions();
    }
}
