<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\Models;

use DukkanStack\Modules\Cart\Database\Factories\CouponFactory;
use DukkanStack\Modules\Cart\Enums\CouponType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['code', 'type', 'value', 'min_order_amount', 'max_uses', 'used_count', 'expires_at', 'is_active'])]
class Coupon extends Model
{
    /** @use HasFactory<CouponFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'min_order_amount' => 0,
        'used_count' => 0,
        'is_active' => true,
    ];

    protected static function newFactory(): CouponFactory
    {
        return CouponFactory::new();
    }

    /**
     * @return array{
     *     type: 'DukkanStack\Modules\Cart\Enums\CouponType',
     *     value: 'integer',
     *     min_order_amount: 'integer',
     *     max_uses: 'integer',
     *     used_count: 'integer',
     *     expires_at: 'datetime',
     *     is_active: 'boolean'
     * }
     */
    protected function casts(): array
    {
        return [
            'type' => CouponType::class,
            'value' => 'integer',
            'min_order_amount' => 'integer',
            'max_uses' => 'integer',
            'used_count' => 'integer',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
