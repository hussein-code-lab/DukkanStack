<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Order\Database\Factories;

use DukkanStack\Modules\Order\Models\Order;
use DukkanStack\Modules\Order\Models\OrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    protected $model = OrderItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $unitPrice = 25000;
        $quantity = 2;

        return [
            'order_id' => Order::factory(),
            'sku' => 'SKU-'.strtoupper($this->faker->unique()->bothify('????-#####')),
            'product_name' => ucwords($this->faker->word().' '.$this->faker->word()),
            'variant_name' => 'Standard',
            'unit_price_amount' => $unitPrice,
            'quantity' => $quantity,
            'total_price_amount' => $unitPrice * $quantity,
            'currency' => 'EGP',
        ];
    }
}
