<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\Models;

use DukkanStack\Modules\Cart\Database\Factories\CartFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

#[Fillable(['user_id', 'guest_token', 'coupon_code', 'currency', 'expires_at'])]
class Cart extends Model
{
    /** @use HasFactory<CartFactory> */
    use HasFactory, HasUuids;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'currency' => 'EGP',
    ];

    protected static function newFactory(): CartFactory
    {
        return CartFactory::new();
    }

    /**
     * @return array{user_id: 'integer', expires_at: 'datetime'}
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<CartItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class, 'cart_id');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    #[Scope]
    protected function notExpired(Builder $query): Builder
    {
        return $query->where(static function (Builder $inner): void {
            $inner->whereNull('expires_at')
                ->orWhere('expires_at', '>', Carbon::now());
        });
    }
}
