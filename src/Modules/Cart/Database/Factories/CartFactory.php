<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\Database\Factories;

use DukkanStack\Modules\Cart\Models\Cart;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @extends Factory<Cart>
 */
class CartFactory extends Factory
{
    protected $model = Cart::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => null,
            'guest_token' => 'guest-'.Str::uuid()->toString(),
            'coupon_code' => null,
            'currency' => 'EGP',
            'expires_at' => Carbon::now()->addDays(30),
        ];
    }

    public function forUser(int $userId): static
    {
        return $this->state(fn (): array => [
            'user_id' => $userId,
            'guest_token' => null,
            'expires_at' => null,
        ]);
    }
}
