<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\Actions;

use DukkanStack\Modules\Cart\DTOs\CartContextDTO;
use DukkanStack\Modules\Cart\Exceptions\CartIdentityRequiredException;
use DukkanStack\Modules\Cart\Models\Cart;
use Illuminate\Support\Carbon;

final readonly class ResolveCartAction
{
    public function resolveOrCreate(CartContextDTO $context, bool $lockForUpdate = false): Cart
    {
        $this->assertValidIdentity($context);

        $defaultCurrency = $this->defaultCurrency();
        $ttlDays = $this->guestTtlDays();

        if ($context->userId !== null) {
            $query = Cart::query()->where('user_id', $context->userId);
            if ($lockForUpdate) {
                $query->lockForUpdate();
            }

            $cart = $query->first();

            if ($cart !== null) {
                return $cart;
            }

            return Cart::query()->create([
                'user_id' => $context->userId,
                'currency' => $defaultCurrency,
            ]);
        }

        $guestToken = trim((string) $context->guestToken);
        $query = Cart::query()->where('guest_token', $guestToken);
        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        $cart = $query->first();

        if ($cart !== null) {
            if ($cart->expires_at !== null && $cart->expires_at->isPast()) {
                $cart->items()->delete();
                $cart->coupon_code = null;
            }

            $cart->expires_at = Carbon::now()->addDays($ttlDays);
            $cart->save();

            return $cart;
        }

        return Cart::query()->create([
            'guest_token' => $guestToken,
            'currency' => $defaultCurrency,
            'expires_at' => Carbon::now()->addDays($ttlDays),
        ]);
    }

    public function resolveExisting(CartContextDTO $context, bool $lockForUpdate = false): ?Cart
    {
        $this->assertValidIdentity($context);

        if ($context->userId !== null) {
            $query = Cart::query()->where('user_id', $context->userId)->notExpired();
            if ($lockForUpdate) {
                $query->lockForUpdate();
            }

            return $query->first();
        }

        $guestToken = trim((string) $context->guestToken);
        $query = Cart::query()->where('guest_token', $guestToken)->notExpired();
        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    private function assertValidIdentity(CartContextDTO $context): void
    {
        if ($context->userId === null && ($context->guestToken === null || trim($context->guestToken) === '')) {
            throw new CartIdentityRequiredException;
        }
    }

    private function defaultCurrency(): string
    {
        $currency = config('cart.default_currency', 'EGP');

        return is_string($currency) && $currency !== '' ? $currency : 'EGP';
    }

    private function guestTtlDays(): int
    {
        $days = config('cart.guest_cart_ttl_days', 30);

        return is_numeric($days) ? max(1, (int) $days) : 30;
    }
}
