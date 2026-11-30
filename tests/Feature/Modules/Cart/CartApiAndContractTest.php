<?php

declare(strict_types=1);

use App\Models\User;
use DukkanStack\Modules\Cart\Contracts\CartContract;
use DukkanStack\Modules\Cart\Exceptions\CartNotFoundException;
use DukkanStack\Modules\Cart\Models\Coupon;
use DukkanStack\Modules\Catalog\Models\Product;
use DukkanStack\Modules\Catalog\Models\ProductVariant;
use DukkanStack\Modules\Inventory\Models\StockItem;
use Illuminate\Support\Facades\DB;

function seedSellableVariant(string $sku, int $priceAmount, int $availableQuantity, bool $isActive = true): ProductVariant
{
    $product = Product::factory()->create(['is_active' => $isActive]);

    $variant = ProductVariant::factory()->for($product, 'product')->create([
        'sku' => $sku,
        'price_amount' => $priceAmount,
        'currency' => 'EGP',
    ]);

    StockItem::factory()->create([
        'sku' => $sku,
        'available_quantity' => $availableQuantity,
    ]);

    return $variant;
}

test('requires authentication or X-Cart-Token header to access cart endpoints', function (): void {
    $this->getJson('/api/v1/cart')
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Cart identity is required. Authenticate or provide a valid X-Cart-Token header.');
});

test('manages guest cart lifecycle: add, increment duplicate SKU, update quantity, and remove item', function (): void {
    seedSellableVariant('SKU-COFFEE-1KG', 40000, 10); // 400.00 EGP
    seedSellableVariant('SKU-MUG', 15000, 5); // 150.00 EGP

    $headers = ['X-Cart-Token' => 'guest-session-abc'];

    // 1. Add 1 bag of coffee (400.00 EGP -> VAT 56.00 + Shipping 50.00 = 506.00 EGP)
    $this->withHeaders($headers)
        ->postJson('/api/v1/cart/items', ['sku' => 'SKU-COFFEE-1KG', 'quantity' => 1])
        ->assertOk()
        ->assertJsonPath('data.total_quantity', 1)
        ->assertJsonPath('data.subtotal.amount', 40000)
        ->assertJsonPath('data.tax.amount', 5600)
        ->assertJsonPath('data.shipping_fee.amount', 5000)
        ->assertJsonPath('data.total.amount', 50600);

    // 2. Add 1 more bag of same SKU -> cumulative quantity = 2 (800.00 EGP) + add 2 mugs (300.00 EGP) = 1,100.00 EGP (Free shipping!)
    $this->withHeaders($headers)
        ->postJson('/api/v1/cart/items', ['sku' => 'SKU-COFFEE-1KG', 'quantity' => 1])
        ->assertOk()
        ->assertJsonPath('data.total_quantity', 2);

    $this->withHeaders($headers)
        ->postJson('/api/v1/cart/items', ['sku' => 'SKU-MUG', 'quantity' => 2])
        ->assertOk()
        ->assertJsonPath('data.total_quantity', 4)
        ->assertJsonPath('data.subtotal.amount', 110000)
        ->assertJsonPath('data.shipping_fee.amount', 0)
        ->assertJsonPath('data.tax.amount', 15400)
        ->assertJsonPath('data.total.amount', 125400);

    // 3. Update coffee quantity to 1 -> subtotal = 700.00 EGP -> shipping 50.00 EGP re-applied
    $this->withHeaders($headers)
        ->patchJson('/api/v1/cart/items/SKU-COFFEE-1KG', ['quantity' => 1])
        ->assertOk()
        ->assertJsonPath('data.subtotal.amount', 70000)
        ->assertJsonPath('data.shipping_fee.amount', 5000);

    // 4. Remove mug -> only 1 coffee left
    $this->withHeaders($headers)
        ->deleteJson('/api/v1/cart/items/SKU-MUG')
        ->assertOk()
        ->assertJsonCount(1, 'data.items')
        ->assertJsonPath('data.subtotal.amount', 40000);

    // 5. Removing unknown SKU returns 404
    $this->withHeaders($headers)
        ->deleteJson('/api/v1/cart/items/SKU-MUG')
        ->assertNotFound();
});

test('isolates authenticated user cart by user_id from guest token carts', function (): void {
    seedSellableVariant('SKU-DESK', 120000, 5);
    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson('/api/v1/cart/items', ['sku' => 'SKU-DESK', 'quantity' => 1])
        ->assertOk()
        ->assertJsonPath('data.total_quantity', 1);

    auth()->forgetGuards();

    $this->withHeader('X-Cart-Token', 'other-guest')
        ->getJson('/api/v1/cart')
        ->assertOk()
        ->assertJsonPath('data.total_quantity', 0);

    $this->actingAs($user)
        ->getJson('/api/v1/cart')
        ->assertOk()
        ->assertJsonPath('data.total_quantity', 1);
});

test('rejects adding or updating non-existent, inactive, or insufficient-stock SKUs', function (): void {
    seedSellableVariant('SKU-LOW', 20000, availableQuantity: 2);
    seedSellableVariant('SKU-ARCHIVED', 20000, availableQuantity: 10, isActive: false);

    $headers = ['X-Cart-Token' => 'guest-stock-test'];

    // Non-existent SKU
    $this->withHeaders($headers)
        ->postJson('/api/v1/cart/items', ['sku' => 'SKU-UNKNOWN', 'quantity' => 1])
        ->assertUnprocessable();

    // Inactive product SKU
    $this->withHeaders($headers)
        ->postJson('/api/v1/cart/items', ['sku' => 'SKU-ARCHIVED', 'quantity' => 1])
        ->assertUnprocessable();

    // Add 2 (allowed), then try adding 1 more (cumulative 3 > available 2 -> rejected)
    $this->withHeaders($headers)
        ->postJson('/api/v1/cart/items', ['sku' => 'SKU-LOW', 'quantity' => 2])
        ->assertOk();

    $this->withHeaders($headers)
        ->postJson('/api/v1/cart/items', ['sku' => 'SKU-LOW', 'quantity' => 1])
        ->assertUnprocessable()
        ->assertJsonPath('available_quantity', 2)
        ->assertJsonPath('requested_quantity', 3);

    // Patching above available stock also rejected
    $this->withHeaders($headers)
        ->patchJson('/api/v1/cart/items/SKU-LOW', ['quantity' => 5])
        ->assertUnprocessable()
        ->assertJsonPath('available_quantity', 2);
});

test('validates coupons on apply and automatically drops discount if subtotal falls below min_order_amount', function (): void {
    seedSellableVariant('SKU-JACKET', 60000, 10); // 600.00 EGP
    seedSellableVariant('SKU-SOCKS', 10000, 10); // 100.00 EGP

    Coupon::factory()->fixed(15000)->create([
        'code' => 'EGP150',
        'min_order_amount' => 50000, // Requires >= 500.00 EGP
    ]);
    Coupon::factory()->expired()->create(['code' => 'OLD10']);

    $headers = ['X-Cart-Token' => 'guest-coupon-flow'];

    // Empty cart cannot apply coupon
    $this->withHeaders($headers)
        ->postJson('/api/v1/cart/coupon', ['code' => 'EGP150'])
        ->assertUnprocessable();

    // Add socks only (100.00 EGP < 500.00 EGP min_order_amount) -> rejected
    $this->withHeaders($headers)
        ->postJson('/api/v1/cart/items', ['sku' => 'SKU-SOCKS', 'quantity' => 1])
        ->assertOk();

    $this->withHeaders($headers)
        ->postJson('/api/v1/cart/coupon', ['code' => 'EGP150'])
        ->assertUnprocessable();

    // Expired coupon -> rejected
    $this->withHeaders($headers)
        ->postJson('/api/v1/cart/coupon', ['code' => 'OLD10'])
        ->assertUnprocessable();

    // Add jacket -> subtotal = 700.00 EGP -> apply EGP150 succeeds (case-insensitive)
    $this->withHeaders($headers)->postJson('/api/v1/cart/items', ['sku' => 'SKU-JACKET', 'quantity' => 1]);

    $this->withHeaders($headers)
        ->postJson('/api/v1/cart/coupon', ['code' => 'egp150'])
        ->assertOk()
        ->assertJsonPath('data.subtotal.amount', 70000)
        ->assertJsonPath('data.discount.amount', 15000)
        ->assertJsonPath('data.applied_coupon.code', 'EGP150')
        ->assertJsonPath('data.tax.amount', 7700) // 14% of (70000 - 15000 = 55000)
        ->assertJsonPath('data.shipping_fee.amount', 5000)
        ->assertJsonPath('data.total.amount', 67700);

    // Removing jacket drops subtotal back to 100.00 EGP (< 500.00 EGP) -> pipeline gracefully skips coupon!
    $this->withHeaders($headers)
        ->deleteJson('/api/v1/cart/items/SKU-JACKET')
        ->assertOk()
        ->assertJsonPath('data.subtotal.amount', 10000)
        ->assertJsonPath('data.discount.amount', 0)
        ->assertJsonPath('data.applied_coupon', null);
});

test('exposes CartContract for Order module integration and prices multi-item carts with zero N+1 queries', function (): void {
    $headers = ['X-Cart-Token' => 'guest-contract-test'];

    for ($i = 1; $i <= 6; $i++) {
        seedSellableVariant("SKU-BATCH-{$i}", 10000 * $i, 10);
        $this->withHeaders($headers)
            ->postJson('/api/v1/cart/items', ['sku' => "SKU-BATCH-{$i}", 'quantity' => 1])
            ->assertOk();
    }

    Coupon::factory()->percentage(1000)->create(['code' => 'TENOFF']);
    $cartResponse = $this->withHeaders($headers)
        ->postJson('/api/v1/cart/coupon', ['code' => 'TENOFF'])
        ->assertOk();

    /** @var string $cartId */
    $cartId = $cartResponse->json('data.cart_id');
    $cartContract = app(CartContract::class);

    DB::enableQueryLog();
    DB::flushQueryLog();

    $summary = $cartContract->getCartSummary($cartId);

    // Constant bounded queries: 1 cart + 1 items + 1 variants + 1 products + 1 stock_items + 1 coupon = 6 queries for 6 items!
    expect(count(DB::getQueryLog()))->toBeLessThanOrEqual(6)
        ->and($summary->items)->toHaveCount(6)
        ->and($summary->subtotal->amount)->toBe(210000)
        ->and($summary->discount->amount)->toBe(21000)
        ->and($summary->appliedCoupon?->code)->toBe('TENOFF');

    $cartContract->clearCart($cartId);

    $clearedSummary = $cartContract->getCartSummary($cartId);
    expect($clearedSummary->items)->toBeEmpty()
        ->and($clearedSummary->total->amount)->toBe(0)
        ->and($clearedSummary->appliedCoupon)->toBeNull();

    expect(fn () => $cartContract->getCartSummary('00000000-0000-0000-0000-000000000000'))
        ->toThrow(CartNotFoundException::class);
});
