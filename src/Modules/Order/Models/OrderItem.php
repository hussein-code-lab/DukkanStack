<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Order\Models;

use DukkanStack\Modules\Order\Database\Factories\OrderItemFactory;
use DukkanStack\Shared\ValueObjects\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'order_id',
    'sku',
    'product_name',
    'variant_name',
    'unit_price_amount',
    'quantity',
    'total_price_amount',
    'currency',
])]
class OrderItem extends Model
{
    /** @use HasFactory<OrderItemFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'currency' => 'EGP',
    ];

    protected static function newFactory(): OrderItemFactory
    {
        return OrderItemFactory::new();
    }

    /**
     * @return array{unit_price_amount: 'integer', quantity: 'integer', total_price_amount: 'integer'}
     */
    protected function casts(): array
    {
        return [
            'unit_price_amount' => 'integer',
            'quantity' => 'integer',
            'total_price_amount' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function unitPrice(): Money
    {
        return new Money($this->unit_price_amount, $this->currency);
    }

    public function totalPrice(): Money
    {
        return new Money($this->total_price_amount, $this->currency);
    }
}
