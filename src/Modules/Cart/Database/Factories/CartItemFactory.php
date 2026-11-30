<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\Database\Factories;

use DukkanStack\Modules\Cart\Models\Cart;
use DukkanStack\Modules\Cart\Models\CartItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CartItem>
 */
class CartItemFactory extends Factory
{
    protected $model = CartItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'cart_id' => Cart::factory(),
            'sku' => 'SKU-'.strtoupper($this->faker->unique()->bothify('????-#####')),
            'quantity' => $this->faker->numberBetween(1, 5),
        ];
    }
}
