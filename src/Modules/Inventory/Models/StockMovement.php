<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Inventory\Models;

use DukkanStack\Modules\Inventory\Enums\StockMovementType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['stock_item_id', 'type', 'quantity', 'reference_type', 'reference_id', 'notes'])]
class StockMovement extends Model
{
    /**
     * @return array{
     *     type: 'DukkanStack\Modules\Inventory\Enums\StockMovementType',
     *     quantity: 'integer'
     * }
     */
    protected function casts(): array
    {
        return [
            'type' => StockMovementType::class,
            'quantity' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<StockItem, $this>
     */
    public function stockItem(): BelongsTo
    {
        return $this->belongsTo(StockItem::class, 'stock_item_id');
    }
}
