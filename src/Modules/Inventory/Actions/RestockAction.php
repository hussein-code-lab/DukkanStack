<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Inventory\Actions;

use DukkanStack\Modules\Inventory\DTOs\StockStatusDTO;
use DukkanStack\Modules\Inventory\Enums\StockMovementType;
use DukkanStack\Modules\Inventory\Exceptions\InvalidStockOperationException;
use DukkanStack\Modules\Inventory\Models\StockItem;
use Illuminate\Support\Facades\DB;

final readonly class RestockAction
{
    public function handle(
        string $sku,
        int $quantity,
        string $referenceId,
        string $referenceType = 'restock',
        ?string $notes = null,
        int $lowStockThreshold = 5,
    ): StockStatusDTO {
        if ($quantity <= 0) {
            throw new InvalidStockOperationException('Quantity to restock must be greater than zero.');
        }

        return DB::transaction(function () use ($sku, $quantity, $referenceId, $referenceType, $notes, $lowStockThreshold): StockStatusDTO {
            $stockItem = StockItem::query()
                ->where('sku', $sku)
                ->lockForUpdate()
                ->first();

            if ($stockItem === null) {
                $stockItem = StockItem::query()->create([
                    'sku' => $sku,
                    'available_quantity' => $quantity,
                    'reserved_quantity' => 0,
                    'low_stock_threshold' => $lowStockThreshold,
                ]);
            } else {
                $stockItem->available_quantity += $quantity;
                $stockItem->save();
            }

            $stockItem->movements()->create([
                'type' => StockMovementType::Restock,
                'quantity' => $quantity,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'notes' => $notes,
            ]);

            return StockStatusDTO::fromModel($stockItem);
        });
    }
}
