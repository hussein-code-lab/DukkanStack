<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use DukkanStack\Modules\Cart\Enums\CouponType;
use DukkanStack\Modules\Cart\Models\Coupon;
use DukkanStack\Modules\Catalog\Models\Category;
use DukkanStack\Modules\Catalog\Models\Product;
use DukkanStack\Modules\Catalog\Models\ProductVariant;
use DukkanStack\Modules\Catalog\Support\CatalogCacheManager;
use DukkanStack\Modules\Inventory\Enums\StockMovementType;
use DukkanStack\Modules\Inventory\Models\StockItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class DukkanStackDemoSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@dukkanstack.test'],
            [
                'name' => 'DukkanStack Operations Admin',
                'password' => Hash::make('password'),
                'is_admin' => true,
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'demo@dukkanstack.com'],
            [
                'name' => 'DukkanStack Demo Customer',
                'password' => Hash::make('password'),
                'is_admin' => false,
            ],
        );

        // 1. Categories (Root + Child Hierarchy)
        $electronics = Category::query()->updateOrCreate(
            ['slug' => 'electronics'],
            ['name' => 'Electronics', 'parent_id' => null],
        );
        $smartphones = Category::query()->updateOrCreate(
            ['slug' => 'smartphones'],
            ['name' => 'Smartphones', 'parent_id' => $electronics->id],
        );
        $audio = Category::query()->updateOrCreate(
            ['slug' => 'audio'],
            ['name' => 'Audio & Headphones', 'parent_id' => $electronics->id],
        );

        $fashion = Category::query()->updateOrCreate(
            ['slug' => 'fashion'],
            ['name' => 'Fashion', 'parent_id' => null],
        );
        $footwear = Category::query()->updateOrCreate(
            ['slug' => 'footwear'],
            ['name' => 'Footwear', 'parent_id' => $fashion->id],
        );

        $home = Category::query()->updateOrCreate(
            ['slug' => 'home'],
            ['name' => 'Home & Kitchen', 'parent_id' => null],
        );
        $kitchen = Category::query()->updateOrCreate(
            ['slug' => 'kitchen-appliances'],
            ['name' => 'Kitchen Appliances', 'parent_id' => $home->id],
        );

        // 2. Products, Multi-Variants & Stock Levels (including 1 low-stock SKU)
        $catalogData = [
            [
                'category_id' => $smartphones->id,
                'slug' => 'nilephone-pro-max',
                'name' => 'NilePhone 16 Pro Max',
                'description' => 'Flagship 5G smartphone with 120Hz OLED display and triple camera array.',
                'variants' => [
                    [
                        'sku' => 'ELEC-NP16-256-BLK',
                        'name' => '256GB Obsidian Black',
                        'price_amount' => 4299900, // 42,999.00 EGP
                        'attributes' => ['storage' => '256GB', 'color' => 'Obsidian Black'],
                        'available_quantity' => 25,
                        'low_stock_threshold' => 5,
                    ],
                    [
                        'sku' => 'ELEC-NP16-512-GLD',
                        'name' => '512GB Desert Gold',
                        'price_amount' => 4899900, // 48,999.00 EGP
                        'attributes' => ['storage' => '512GB', 'color' => 'Desert Gold'],
                        'available_quantity' => 3, // Low-stock item (<= threshold 5)
                        'low_stock_threshold' => 5,
                    ],
                ],
            ],
            [
                'category_id' => $audio->id,
                'slug' => 'cairo-anc-wireless-headphones',
                'name' => 'Cairo Studio ANC Headphones',
                'description' => 'Active noise-cancelling over-ear Bluetooth headphones with 40-hour battery.',
                'variants' => [
                    [
                        'sku' => 'ELEC-ANC-BLK',
                        'name' => 'Matte Black',
                        'price_amount' => 649900, // 6,499.00 EGP
                        'attributes' => ['color' => 'Matte Black'],
                        'available_quantity' => 40,
                        'low_stock_threshold' => 5,
                    ],
                    [
                        'sku' => 'ELEC-ANC-SND',
                        'name' => 'Sahara Sand',
                        'price_amount' => 649900,
                        'attributes' => ['color' => 'Sahara Sand'],
                        'available_quantity' => 18,
                        'low_stock_threshold' => 5,
                    ],
                ],
            ],
            [
                'category_id' => $footwear->id,
                'slug' => 'delta-runner-knit-sneakers',
                'name' => 'Delta Runner Knit Sneakers',
                'description' => 'Breathable everyday running sneakers engineered for urban comfort.',
                'variants' => [
                    [
                        'sku' => 'FASH-SNK-42-NVY',
                        'name' => 'EU 42 / Navy',
                        'price_amount' => 189900, // 1,899.00 EGP
                        'attributes' => ['size' => '42', 'color' => 'Navy'],
                        'available_quantity' => 30,
                        'low_stock_threshold' => 5,
                    ],
                    [
                        'sku' => 'FASH-SNK-44-NVY',
                        'name' => 'EU 44 / Navy',
                        'price_amount' => 189900,
                        'attributes' => ['size' => '44', 'color' => 'Navy'],
                        'available_quantity' => 22,
                        'low_stock_threshold' => 5,
                    ],
                ],
            ],
            [
                'category_id' => $kitchen->id,
                'slug' => 'barista-espresso-station',
                'name' => 'Barista Pro 15-Bar Espresso Station',
                'description' => 'Stainless steel espresso machine with integrated conical burr grinder.',
                'variants' => [
                    [
                        'sku' => 'HOME-ESP-SS',
                        'name' => 'Brushed Stainless Steel',
                        'price_amount' => 1249900, // 12,499.00 EGP
                        'attributes' => ['finish' => 'Stainless Steel', 'voltage' => '220V'],
                        'available_quantity' => 12,
                        'low_stock_threshold' => 4,
                    ],
                ],
            ],
        ];

        foreach ($catalogData as $productSpec) {
            $product = Product::query()->updateOrCreate(
                ['slug' => $productSpec['slug']],
                [
                    'category_id' => $productSpec['category_id'],
                    'name' => $productSpec['name'],
                    'description' => $productSpec['description'],
                    'is_active' => true,
                ],
            );

            foreach ($productSpec['variants'] as $variantSpec) {
                ProductVariant::query()->updateOrCreate(
                    ['sku' => $variantSpec['sku']],
                    [
                        'product_id' => $product->id,
                        'name' => $variantSpec['name'],
                        'price_amount' => $variantSpec['price_amount'],
                        'currency' => 'EGP',
                        'attributes' => $variantSpec['attributes'],
                    ],
                );

                $stockItem = StockItem::query()->updateOrCreate(
                    ['sku' => $variantSpec['sku']],
                    [
                        'available_quantity' => $variantSpec['available_quantity'],
                        'reserved_quantity' => 0,
                        'low_stock_threshold' => $variantSpec['low_stock_threshold'],
                    ],
                );

                if (! $stockItem->movements()->exists()) {
                    $stockItem->movements()->create([
                        'type' => StockMovementType::Restock,
                        'quantity' => $variantSpec['available_quantity'],
                        'reference_type' => 'seeder',
                        'reference_id' => 'DEMO-INIT',
                        'notes' => 'Initial demo warehouse stock',
                    ]);
                }
            }
        }

        // 3. Active Promotional Coupons
        Coupon::query()->updateOrCreate(
            ['code' => 'WELCOME10'],
            [
                'type' => CouponType::Percentage,
                'value' => 1000, // 10.00%
                'min_order_amount' => 20000, // 200.00 EGP
                'max_uses' => 1000,
                'used_count' => 0,
                'expires_at' => Carbon::now()->addYear(),
                'is_active' => true,
            ],
        );

        Coupon::query()->updateOrCreate(
            ['code' => 'SAVE50'],
            [
                'type' => CouponType::Fixed,
                'value' => 5000, // 50.00 EGP
                'min_order_amount' => 30000, // 300.00 EGP
                'max_uses' => 500,
                'used_count' => 0,
                'expires_at' => Carbon::now()->addYear(),
                'is_active' => true,
            ],
        );

        app(CatalogCacheManager::class)->flush();
    }
}
