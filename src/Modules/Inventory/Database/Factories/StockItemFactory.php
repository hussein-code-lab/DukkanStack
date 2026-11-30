<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Inventory\Database\Factories;

use DukkanStack\Modules\Inventory\Models\StockItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockItem>
 */
class StockItemFactory extends Factory
{
    protected $model = StockItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sku' => 'SKU-'.strtoupper($this->faker->unique()->bothify('????-#####')),
            'available_quantity' => $this->faker->numberBetween(10, 100),
            'reserved_quantity' => 0,
            'low_stock_threshold' => 5,
        ];
    }

    public function outOfStock(): static
    {
        return $this->state(fn (): array => [
            'available_quantity' => 0,
        ]);
    }
}
