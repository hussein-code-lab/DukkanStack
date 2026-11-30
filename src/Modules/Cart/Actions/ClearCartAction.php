<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\Actions;

use DukkanStack\Modules\Cart\Exceptions\CartNotFoundException;
use DukkanStack\Modules\Cart\Models\Cart;
use Illuminate\Support\Facades\DB;

final readonly class ClearCartAction
{
    public function handle(string $cartId): void
    {
        DB::transaction(static function () use ($cartId): void {
            $cart = Cart::query()
                ->whereKey($cartId)
                ->lockForUpdate()
                ->first();

            if ($cart === null) {
                throw new CartNotFoundException($cartId);
            }

            $cart->items()->delete();
            $cart->coupon_code = null;
            $cart->save();
        });
    }
}
