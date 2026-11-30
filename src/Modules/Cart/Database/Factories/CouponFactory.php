<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\Database\Factories;

use DukkanStack\Modules\Cart\Enums\CouponType;
use DukkanStack\Modules\Cart\Models\Coupon;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<Coupon>
 */
class CouponFactory extends Factory
{
    protected $model = Coupon::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper($this->faker->unique()->bothify('SAVE-####')),
            'type' => CouponType::Percentage,
            'value' => 1000, // 10.00%
            'min_order_amount' => 0,
            'max_uses' => null,
            'used_count' => 0,
            'expires_at' => Carbon::now()->addDays(14),
            'is_active' => true,
        ];
    }

    public function fixed(int $amountInMinorUnits): static
    {
        return $this->state(fn (): array => [
            'type' => CouponType::Fixed,
            'value' => $amountInMinorUnits,
        ]);
    }

    public function percentage(int $basisPoints): static
    {
        return $this->state(fn (): array => [
            'type' => CouponType::Percentage,
            'value' => $basisPoints,
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (): array => [
            'expires_at' => Carbon::now()->subDay(),
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'is_active' => false,
        ]);
    }
}
