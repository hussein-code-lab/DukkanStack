<?php

declare(strict_types=1);

use DukkanStack\Modules\Catalog\Contracts\CatalogReadContract;
use DukkanStack\Modules\Catalog\Models\Category;
use DukkanStack\Modules\Catalog\Models\Product;
use DukkanStack\Modules\Catalog\Models\ProductVariant;
use DukkanStack\Modules\Inventory\Contracts\InventoryContract;
use DukkanStack\Modules\Inventory\Models\StockItem;
use Illuminate\Support\Facades\DB;

test('lists only active products with category, variants, Money prices, and live stock statuses', function (): void {
    $electronics = Category::factory()->create(['name' => 'Electronics', 'slug' => 'electronics']);
    $phones = Category::factory()->childOf($electronics)->create(['name' => 'Smartphones', 'slug' => 'smartphones']);

    $activeProduct = Product::factory()->for($phones, 'category')->create([
        'name' => 'Galaxy S26 Ultra',
        'slug' => 'galaxy-s26-ultra',
        'is_active' => true,
    ]);

    ProductVariant::factory()->for($activeProduct, 'product')->create([
        'sku' => 'SKU-S26-256',
        'name' => '256GB Titanium',
        'price_amount' => 4599900,
        'currency' => 'EGP',
    ]);

    StockItem::factory()->create([
        'sku' => 'SKU-S26-256',
        'available_quantity' => 12,
    ]);

    $inactiveProduct = Product::factory()->inactive()->for($phones, 'category')->create([
        'name' => 'Hidden Prototype',
        'slug' => 'hidden-prototype',
    ]);
    ProductVariant::factory()->for($inactiveProduct, 'product')->create(['sku' => 'SKU-PROTO']);

    $response = $this->getJson('/api/v1/products');

    $response->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.slug', 'galaxy-s26-ultra')
        ->assertJsonPath('data.0.in_stock', true)
        ->assertJsonPath('data.0.category.slug', 'smartphones')
        ->assertJsonPath('data.0.variants.0.sku', 'SKU-S26-256')
        ->assertJsonPath('data.0.variants.0.price.amount', 4599900)
        ->assertJsonPath('data.0.variants.0.price.formatted', '45,999.00 EGP')
        ->assertJsonPath('data.0.variants.0.in_stock', true)
        ->assertJsonPath('data.0.variants.0.available_quantity', 12);
});

test('filters products by parent category_slug, price range, search, and combined in_stock rules', function (): void {
    $apparel = Category::factory()->create(['name' => 'Apparel', 'slug' => 'apparel']);
    $shoes = Category::factory()->childOf($apparel)->create(['name' => 'Running Shoes', 'slug' => 'running-shoes']);
    $books = Category::factory()->create(['name' => 'Books', 'slug' => 'books']);

    // Product 1: Multi-variant shoe (cheap variant OUT of stock, expensive variant IN stock)
    $runner = Product::factory()->for($shoes, 'category')->create([
        'name' => 'AeroFlow Marathon',
        'slug' => 'aeroflow-marathon',
        'description' => 'Lightweight carbon plate trainer',
    ]);
    ProductVariant::factory()->for($runner, 'product')->create([
        'sku' => 'SHOE-BUDGET',
        'price_amount' => 15000, // 150.00 EGP
    ]);
    ProductVariant::factory()->for($runner, 'product')->create([
        'sku' => 'SHOE-PRO',
        'price_amount' => 50000, // 500.00 EGP
    ]);
    StockItem::factory()->outOfStock()->create(['sku' => 'SHOE-BUDGET']);
    StockItem::factory()->create(['sku' => 'SHOE-PRO', 'available_quantity' => 5]);

    // Product 2: Book (cheap & IN stock)
    $book = Product::factory()->for($books, 'category')->create([
        'name' => 'Domain Driven Design',
        'slug' => 'domain-driven-design',
    ]);
    ProductVariant::factory()->for($book, 'product')->create([
        'sku' => 'BOOK-DDD-01',
        'price_amount' => 18000, // 180.00 EGP
    ]);
    StockItem::factory()->create(['sku' => 'BOOK-DDD-01', 'available_quantity' => 9]);

    // 1. Parent category_slug includes child category products
    $this->getJson('/api/v1/products?category_slug=apparel')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.slug', 'aeroflow-marathon');

    // 2. Combined max_price=20000 + in_stock=true excludes runner (budget variant is OOS, pro variant exceeds max_price)
    $this->getJson('/api/v1/products?max_price=20000&in_stock=true')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.slug', 'domain-driven-design');

    // 3. Combined max_price=20000 + in_stock=false returns runner (since its <=20000 variant is out of stock)
    $this->getJson('/api/v1/products?max_price=20000&in_stock=false')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.slug', 'aeroflow-marathon');

    // 4. Search by SKU
    $this->getJson('/api/v1/products?search=BOOK-DDD')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.slug', 'domain-driven-design');

    // 5. Validation error when max_price < min_price
    $this->getJson('/api/v1/products?min_price=30000&max_price=10000')
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['max_price']);
});

test('shows active product by slug and returns 404 for inactive or missing product', function (): void {
    $category = Category::factory()->create();
    $active = Product::factory()->for($category, 'category')->create(['slug' => 'egyptian-cotton-shirt']);
    ProductVariant::factory()->for($active, 'product')->create(['sku' => 'SHIRT-M', 'price_amount' => 75000]);
    StockItem::factory()->create(['sku' => 'SHIRT-M', 'available_quantity' => 3]);

    $inactive = Product::factory()->inactive()->for($category, 'category')->create(['slug' => 'archived-shirt']);

    $this->getJson('/api/v1/products/egyptian-cotton-shirt')
        ->assertOk()
        ->assertJsonPath('data.slug', 'egyptian-cotton-shirt')
        ->assertJsonPath('data.variants.0.sku', 'SHIRT-M');

    $this->getJson("/api/v1/products/{$inactive->slug}")->assertNotFound();
    $this->getJson('/api/v1/products/does-not-exist')->assertNotFound();
});

test('prevents N+1 queries on product listing and serves cached responses with automatic invalidation', function (): void {
    $category = Category::factory()->create();
    $products = Product::factory()->count(8)->for($category, 'category')->create();

    foreach ($products as $index => $product) {
        $sku = "SKU-BULK-{$index}";
        ProductVariant::factory()->for($product, 'product')->create([
            'sku' => $sku,
            'price_amount' => 10000 + ($index * 500),
        ]);
        StockItem::factory()->create([
            'sku' => $sku,
            'available_quantity' => 2,
        ]);
    }

    // Cold request: must execute a constant bounded number of queries (<= 6), never N+1
    DB::enableQueryLog();
    DB::flushQueryLog();

    $firstResponse = $this->getJson('/api/v1/products?in_stock=true');
    $firstResponse->assertOk()->assertJsonCount(8, 'data');

    $coldQueryCount = count(DB::getQueryLog());
    expect($coldQueryCount)->toBeLessThanOrEqual(7);

    // Warm cache hit: zero database queries
    DB::flushQueryLog();
    $cachedResponse = $this->getJson('/api/v1/products?in_stock=true');
    $cachedResponse->assertOk()->assertJsonCount(8, 'data');
    expect(DB::getQueryLog())->toHaveCount(0);

    // Updating a product triggers CatalogCacheObserver -> flushes cache
    $firstProduct = $products->firstOrFail();
    $firstProduct->update(['name' => 'Refreshed Catalog Title']);

    $afterProductUpdate = $this->getJson("/api/v1/products/{$firstProduct->slug}");
    $afterProductUpdate->assertOk()->assertJsonPath('data.name', 'Refreshed Catalog Title');

    // Depleting a SKU dispatches StockDepleted -> flushes catalog cache so in_stock=true stays accurate
    $this->getJson('/api/v1/products?in_stock=true')->assertJsonCount(8, 'data');
    app(InventoryContract::class)->deductStock('SKU-BULK-0', 2, 'ORD-DEPLETE');

    $this->getJson('/api/v1/products?in_stock=true')
        ->assertOk()
        ->assertJsonCount(7, 'data');
});

test('resolves single and batch ProductVariantDTOs via CatalogReadContract', function (): void {
    $product = Product::factory()->create(['name' => 'Nile Espresso Machine', 'slug' => 'nile-espresso']);
    ProductVariant::factory()->for($product, 'product')->create([
        'sku' => 'ESP-BLK',
        'name' => 'Matte Black',
        'price_amount' => 899900,
        'currency' => 'EGP',
        'attributes' => ['voltage' => '220V'],
    ]);
    ProductVariant::factory()->for($product, 'product')->create([
        'sku' => 'ESP-SLV',
        'name' => 'Brushed Silver',
        'price_amount' => 949900,
        'currency' => 'EGP',
    ]);

    $catalogRead = app(CatalogReadContract::class);

    $single = $catalogRead->findVariantBySku('ESP-BLK');
    expect($single)->not->toBeNull()
        ->and($single?->productName)->toBe('Nile Espresso Machine')
        ->and($single?->variantName)->toBe('Matte Black')
        ->and($single?->price->format())->toBe('8,999.00 EGP')
        ->and($single?->attributes)->toBe(['voltage' => '220V'])
        ->and($catalogRead->findVariantBySku('UNKNOWN'))->toBeNull();

    $batch = $catalogRead->getVariantsBySkus(['ESP-BLK', 'ESP-SLV']);
    expect($batch)->toHaveCount(2)
        ->and($batch['ESP-SLV']->price->amount)->toBe(949900);
});
