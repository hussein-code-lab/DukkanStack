<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Order\Models;

use DukkanStack\Modules\Order\Database\Factories\OrderFactory;
use DukkanStack\Modules\Order\Enums\OrderStatus;
use DukkanStack\Modules\Order\States\OrderState;
use DukkanStack\Shared\ValueObjects\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'order_number',
    'user_id',
    'customer_email',
    'customer_phone',
    'shipping_address',
    'status',
    'subtotal_amount',
    'discount_amount',
    'tax_amount',
    'shipping_fee_amount',
    'total_amount',
    'currency',
    'coupon_code',
    'payment_reference',
    'cancellation_reason',
    'paid_at',
    'shipped_at',
    'delivered_at',
    'cancelled_at',
])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory, HasUuids;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
        'discount_amount' => 0,
        'tax_amount' => 0,
        'shipping_fee_amount' => 0,
        'currency' => 'EGP',
    ];

    protected static function newFactory(): OrderFactory
    {
        return OrderFactory::new();
    }

    /**
     * @return array{
     *     user_id: 'integer',
     *     shipping_address: 'array',
     *     status: 'DukkanStack\Modules\Order\Enums\OrderStatus',
     *     subtotal_amount: 'integer',
     *     discount_amount: 'integer',
     *     tax_amount: 'integer',
     *     shipping_fee_amount: 'integer',
     *     total_amount: 'integer',
     *     paid_at: 'datetime',
     *     shipped_at: 'datetime',
     *     delivered_at: 'datetime',
     *     cancelled_at: 'datetime'
     * }
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'shipping_address' => 'array',
            'status' => OrderStatus::class,
            'subtotal_amount' => 'integer',
            'discount_amount' => 'integer',
            'tax_amount' => 'integer',
            'shipping_fee_amount' => 'integer',
            'total_amount' => 'integer',
            'paid_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }

    public function state(): OrderState
    {
        return OrderState::fromStatus($this->status);
    }

    public function subtotal(): Money
    {
        return new Money($this->subtotal_amount, $this->currency);
    }

    public function discount(): Money
    {
        return new Money($this->discount_amount, $this->currency);
    }

    public function tax(): Money
    {
        return new Money($this->tax_amount, $this->currency);
    }

    public function shippingFee(): Money
    {
        return new Money($this->shipping_fee_amount, $this->currency);
    }

    public function total(): Money
    {
        return new Money($this->total_amount, $this->currency);
    }

    /**
     * @return array<string, mixed>
     */
    public function shippingAddressData(): array
    {
        $raw = $this->getAttribute('shipping_address');

        if (! is_array($raw)) {
            return [];
        }

        /** @var array<string, mixed> $raw */
        return $raw;
    }
}
