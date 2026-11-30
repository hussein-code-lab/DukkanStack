<?php

declare(strict_types=1);

namespace App\Filament\Resources\StockItems\Pages;

use App\Filament\Resources\StockItems\StockItemResource;
use DukkanStack\Modules\Inventory\Models\StockItem;
use Filament\Resources\Pages\ViewRecord;

/**
 * @extends ViewRecord<StockItem>
 */
class ViewStockItem extends ViewRecord
{
    protected static string $resource = StockItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            StockItemResource::makeRestockRowAction(),
        ];
    }
}
