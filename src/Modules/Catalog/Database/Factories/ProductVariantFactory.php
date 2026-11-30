<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Catalog\Database\Factories;

use DukkanStack\Modules\Catalog\Models\Product;
use DukkanStack\Modules\Catalog\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
{
    protected $model = ProductVariant::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'sku' => 'SKU-'.strtoupper($this->faker->unique()->bothify('????-#####')),
            'name' => ucwords($this->faker->word().' '.$this->faker->word()),
            'price_amount' => $this->faker->numberBetween(5000, 250000),
            'currency' => 'EGP',
            'attributes' => [
                'color' => $this->faker->safeColorName(),
                'size' => $this->faker->randomElement(['S', 'M', 'L', 'XL']),
            ],
        ];
    }
}
