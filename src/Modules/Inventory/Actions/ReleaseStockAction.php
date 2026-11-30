<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Inventory\Actions;

use DukkanStack\Modules\Inventory\DTOs\StockStatusDTO;
use DukkanStack\Modules\Inventory\Enums\StockMovementType;
use DukkanStack\Modules\Inventory\Exceptions\InvalidStockOperationException;
use DukkanStack\Modules\Inventory\Models\StockItem;
use Illuminate\Support\Facades\DB;

final readonly class ReleaseStockAction
{
    public function handle(
        string $sku,
        int $quantity,
        string $referenceId,
        string $referenceType = 'order',
        ?string $notes = null,
    ): StockStatusDTO {
        if ($quantity <= 0) {
            throw new InvalidStockOperationException('Quantity to release must be greater than zero.');
        }

        return DB::transaction(function () use ($sku, $quantity, $referenceId, $referenceType, $notes): StockStatusDTO {
            $stockItem = StockItem::query()
                ->where('sku', $sku)
                ->lockForUpdate()
                ->first();

            if ($stockItem === null) {
                throw new InvalidStockOperationException(sprintf(
                    'Cannot release stock for untracked SKU [%s].',
                    $sku,
                ));
            }

            if ($stockItem->reserved_quantity < $quantity) {
                throw new InvalidStockOperationException(sprintf(
                    'Cannot release %d units for SKU [%s]: only %d units are currently reserved.',
                    $quantity,
                    $sku,
                    $stockItem->reserved_quantity,
                ));
            }

            $stockItem->reserved_quantity = max(0, $stockItem->reserved_quantity - $quantity);
            $stockItem->available_quantity += $quantity;
            $stockItem->save();

            $stockItem->movements()->create([
                'type' => StockMovementType::Release,
                'quantity' => $quantity,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'notes' => $notes,
            ]);

            return StockStatusDTO::fromModel($stockItem);
        });
    }
}
