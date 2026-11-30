<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Inventory\Actions;

use DukkanStack\Modules\Inventory\DTOs\StockStatusDTO;
use DukkanStack\Modules\Inventory\Enums\StockMovementType;
use DukkanStack\Modules\Inventory\Events\LowStockReached;
use DukkanStack\Modules\Inventory\Events\StockDepleted;
use DukkanStack\Modules\Inventory\Exceptions\InsufficientStockException;
use DukkanStack\Modules\Inventory\Exceptions\InvalidStockOperationException;
use DukkanStack\Modules\Inventory\Models\StockItem;
use Illuminate\Support\Facades\DB;

final readonly class DeductStockAction
{
    public function handle(
        string $sku,
        int $quantity,
        string $referenceId,
        bool $fromReservation = false,
        string $referenceType = 'order',
        ?string $notes = null,
    ): StockStatusDTO {
        if ($quantity <= 0) {
            throw new InvalidStockOperationException('Quantity to deduct must be greater than zero.');
        }

        return DB::transaction(function () use ($sku, $quantity, $referenceId, $fromReservation, $referenceType, $notes): StockStatusDTO {
            $stockItem = StockItem::query()
                ->where('sku', $sku)
                ->lockForUpdate()
                ->first();

            if ($stockItem === null) {
                throw new InsufficientStockException($sku, $quantity, 0);
            }

            if ($fromReservation) {
                if ($stockItem->reserved_quantity < $quantity) {
                    throw new InsufficientStockException($sku, $quantity, $stockItem->reserved_quantity);
                }

                $stockItem->reserved_quantity = max(0, $stockItem->reserved_quantity - $quantity);
                $stockItem->save();
            } else {
                if ($stockItem->available_quantity < $quantity) {
                    throw new InsufficientStockException($sku, $quantity, $stockItem->available_quantity);
                }

                $previousAvailable = $stockItem->available_quantity;
                $newAvailable = max(0, $previousAvailable - $quantity);

                $stockItem->available_quantity = $newAvailable;
                $stockItem->save();

                if ($newAvailable === 0) {
                    StockDepleted::dispatch($stockItem->sku, $stockItem->reserved_quantity, $referenceId);
                } elseif (
                    $newAvailable <= $stockItem->low_stock_threshold
                    && $previousAvailable > $stockItem->low_stock_threshold
                ) {
                    LowStockReached::dispatch(
                        $stockItem->sku,
                        $newAvailable,
                        $stockItem->low_stock_threshold,
                        $referenceId,
                    );
                }
            }

            $stockItem->movements()->create([
                'type' => StockMovementType::Deduct,
                'quantity' => $quantity,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'notes' => $notes,
            ]);

            return StockStatusDTO::fromModel($stockItem);
        });
    }
}
