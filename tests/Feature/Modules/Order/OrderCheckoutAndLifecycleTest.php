<?php

declare(strict_types=1);

use App\Models\User;
use DukkanStack\Modules\Cart\Contracts\CartContract;
use DukkanStack\Modules\Cart\Models\Coupon;
use DukkanStack\Modules\Catalog\Models\Product;
use DukkanStack\Modules\Catalog\Models\ProductVariant;
use DukkanStack\Modules\Inventory\Contracts\InventoryContract;
use DukkanStack\Modules\Inventory\Models\StockItem;
use DukkanStack\Modules\Order\Contracts\OrderContract;
use DukkanStack\Modules\Order\Enums\OrderStatus;
use DukkanStack\Modules\Order\Events\OrderCancelled;
use DukkanStack\Modules\Order\Events\OrderPaid;
use DukkanStack\Modules\Order\Events\OrderPlaced;
use DukkanStack\Modules\Order\Exceptions\InvalidOrderStateTransitionException;
use DukkanStack\Modules\Order\Models\Order;
use Illuminate\Support\Facades\Event;

function createCheckoutVariant(string $sku, int $priceAmount, int $availableQuantity): ProductVariant
{
    $product = Product::factory()->create(['name' => "Product {$sku}", 'is_active' => true]);

    $variant = ProductVariant::factory()->for($product, 'product')->create([
        'sku' => $sku,
        'name' => "Variant {$sku}",
        'price_amount' => $priceAmount,
        'currency' => 'EGP',
    ]);

    StockItem::factory()->create([
        'sku' => $sku,
        'available_quantity' => $availableQuantity,
        'reserved_quantity' => 0,
    ]);

    return $variant;
}

/**
 * @return array<string, mixed>
 */
function sampleCheckoutPayload(string $cartId): array
{
    return [
        'cart_id' => $cartId,
        'customer_email' => 'Customer@Example.com',
        'customer_phone' => '+201012345678',
        'shipping_address' => [
            'recipient_name' => 'Omar Hassan',
            'line1' => '15 Tahrir Square',
            'line2' => 'Floor 3',
            'city' => 'Cairo',
            'governorate' => 'Cairo',
            'postal_code' => '11511',
            'country' => 'EG',
        ],
    ];
}

test('places an order end-to-end, reserves stock, consumes coupon, snapshots prices, clears cart, and dispatches OrderPlaced', function (): void {
    Event::fake([OrderPlaced::class]);

    $variant = createCheckoutVariant('SKU-LAPTOP-PRO', 50000, availableQuantity: 5); // 500.00 EGP
    $coupon = Coupon::factory()->fixed(10000)->create([
        'code' => 'LAUNCH100',
        'max_uses' => 2,
        'used_count' => 0,
    ]);

    $headers = ['X-Cart-Token' => 'checkout-guest-1'];
    $this->withHeaders($headers)
        ->postJson('/api/v1/cart/items', ['sku' => 'SKU-LAPTOP-PRO', 'quantity' => 2])
        ->assertOk();

    $cartRes = $this->withHeaders($headers)
        ->postJson('/api/v1/cart/coupon', ['code' => 'LAUNCH100'])
        ->assertOk();

    /** @var string $cartId */
    $cartId = $cartRes->json('data.cart_id');

    // Subtotal = 100,000, Discount = 10,000 -> Net = 90,000 (< 100,000 free shipping threshold)
    // VAT 14% of 90,000 = 12,600; Shipping = 5,000 -> Total = 107,600
    $orderRes = $this->postJson('/api/v1/orders', sampleCheckoutPayload($cartId));

    $orderRes->assertCreated()
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.customer_email', 'customer@example.com')
        ->assertJsonPath('data.subtotal.amount', 100000)
        ->assertJsonPath('data.discount.amount', 10000)
        ->assertJsonPath('data.tax.amount', 12600)
        ->assertJsonPath('data.shipping_fee.amount', 5000)
        ->assertJsonPath('data.total.amount', 107600)
        ->assertJsonPath('data.coupon_code', 'LAUNCH100')
        ->assertJsonCount(1, 'data.items')
        ->assertJsonPath('data.items.0.unit_price.amount', 50000);

    /** @var string $orderId */
    $orderId = $orderRes->json('data.id');

    // Mutate catalog price AFTER checkout: order snapshot must remain immutable!
    $variant->update(['price_amount' => 999999]);

    $this->getJson("/api/v1/orders/{$orderId}")
        ->assertOk()
        ->assertJsonPath('data.items.0.unit_price.amount', 50000)
        ->assertJsonPath('data.total.amount', 107600);

    // Stock reserved (available: 5 -> 3, reserved: 0 -> 2)
    $stockStatus = app(InventoryContract::class)->getStockStatus('SKU-LAPTOP-PRO');
    expect($stockStatus->availableQuantity)->toBe(3)
        ->and($stockStatus->reservedQuantity)->toBe(2);

    // Coupon used_count incremented (0 -> 1)
    expect($coupon->fresh()?->used_count)->toBe(1);

    // Cart cleared
    expect(app(CartContract::class)->getCartSummary($cartId)->items)->toBeEmpty();

    // OrderPlaced event dispatched
    Event::assertDispatchedTimes(OrderPlaced::class, 1);
});

test('rolls back entire checkout when a concurrent stock depletion causes second item reservation to fail', function (): void {
    Event::fake([OrderPlaced::class]);

    createCheckoutVariant('SKU-A-FIRST', 20000, availableQuantity: 5);
    createCheckoutVariant('SKU-B-SECOND', 30000, availableQuantity: 2);

    $headers = ['X-Cart-Token' => 'checkout-rollback-guest'];
    $this->withHeaders($headers)->postJson('/api/v1/cart/items', ['sku' => 'SKU-A-FIRST', 'quantity' => 2])->assertOk();
    $cartRes = $this->withHeaders($headers)->postJson('/api/v1/cart/items', ['sku' => 'SKU-B-SECOND', 'quantity' => 2])->assertOk();

    /** @var string $cartId */
    $cartId = $cartRes->json('data.cart_id');

    // Another customer concurrently reserves 1 unit of SKU-B-SECOND right before checkout!
    app(InventoryContract::class)->reserveStock('SKU-B-SECOND', 1, 'ORD-CONCURRENT');

    // Checkout fails with 422 InsufficientStockException
    $this->postJson('/api/v1/orders', sampleCheckoutPayload($cartId))
        ->assertUnprocessable()
        ->assertJsonPath('sku', 'SKU-B-SECOND');

    // Verify SKU-A-FIRST reservation was rolled back cleanly (still available = 5, reserved = 0)!
    $skuAStatus = app(InventoryContract::class)->getStockStatus('SKU-A-FIRST');
    expect($skuAStatus->availableQuantity)->toBe(5)
        ->and($skuAStatus->reservedQuantity)->toBe(0)
        ->and(Order::query()->count())->toBe(0)
        ->and(app(CartContract::class)->getCartSummary($cartId)->items)->toHaveCount(2);

    Event::assertNotDispatched(OrderPlaced::class);
});

test('rejects checkout for an empty cart', function (): void {
    $cartRes = $this->withHeader('X-Cart-Token', 'empty-cart-guest')
        ->getJson('/api/v1/cart')
        ->assertOk();

    /** @var string $cartId */
    $cartId = $cartRes->json('data.cart_id');

    $this->postJson('/api/v1/orders', sampleCheckoutPayload($cartId))
        ->assertUnprocessable()
        ->assertJsonFragment(['message' => "Cannot place an order for empty cart [{$cartId}]."]);
});

test('cancels a Pending order via API, releasing reserved stock and dispatching OrderCancelled', function (): void {
    Event::fake([OrderCancelled::class]);

    createCheckoutVariant('SKU-SPEAKER', 35000, availableQuantity: 4);

    $headers = ['X-Cart-Token' => 'cancel-pending-guest'];
    $cartRes = $this->withHeaders($headers)
        ->postJson('/api/v1/cart/items', ['sku' => 'SKU-SPEAKER', 'quantity' => 3])
        ->assertOk();

    $orderRes = $this->postJson('/api/v1/orders', sampleCheckoutPayload((string) $cartRes->json('data.cart_id')))
        ->assertCreated();

    /** @var string $orderId */
    $orderId = $orderRes->json('data.id');

    // Before cancel: available = 1, reserved = 3
    expect(app(InventoryContract::class)->getStockStatus('SKU-SPEAKER')->availableQuantity)->toBe(1);

    $this->postJson("/api/v1/orders/{$orderId}/cancel", ['reason' => 'Customer changed mind'])
        ->assertOk()
        ->assertJsonPath('data.status', 'cancelled')
        ->assertJsonPath('data.cancellation_reason', 'Customer changed mind');

    // After cancel: available restored to 4, reserved = 0
    $stockAfter = app(InventoryContract::class)->getStockStatus('SKU-SPEAKER');
    expect($stockAfter->availableQuantity)->toBe(4)
        ->and($stockAfter->reservedQuantity)->toBe(0);

    Event::assertDispatchedTimes(OrderCancelled::class, 1);

    // Cancelling again from terminal Cancelled state is rejected with 422
    $this->postJson("/api/v1/orders/{$orderId}/cancel", ['reason' => 'Duplicate cancel'])
        ->assertUnprocessable()
        ->assertJsonPath('from_status', 'cancelled')
        ->assertJsonPath('to_status', 'cancelled');
});

test('marks order Paid via OrderContract (deducting reserved stock) and supports Paid -> Cancelled restocking or full delivery progression', function (): void {
    Event::fake([OrderPaid::class, OrderCancelled::class]);

    createCheckoutVariant('SKU-MONITOR', 80000, availableQuantity: 10);

    $orderContract = app(OrderContract::class);
    $inventory = app(InventoryContract::class);

    // Order 1: Pending -> Paid -> Cancelled (restocks deducted inventory)
    $cart1 = $this->withHeader('X-Cart-Token', 'paid-cancel-guest')
        ->postJson('/api/v1/cart/items', ['sku' => 'SKU-MONITOR', 'quantity' => 2])
        ->json('data.cart_id');
    $order1Id = (string) $this->postJson('/api/v1/orders', sampleCheckoutPayload((string) $cart1))->json('data.id');

    $paidDto = $orderContract->markOrderAsPaid($order1Id, 'PAYMOB-TX-9001');
    expect($paidDto->status)->toBe(OrderStatus::Paid)
        ->and($paidDto->paymentReference)->toBe('PAYMOB-TX-9001')
        ->and($paidDto->paidAt)->not->toBeNull()
        ->and($inventory->getStockStatus('SKU-MONITOR')->availableQuantity)->toBe(8)
        ->and($inventory->getStockStatus('SKU-MONITOR')->reservedQuantity)->toBe(0);

    Event::assertDispatchedTimes(OrderPaid::class, 1);

    $cancelledPaidDto = $orderContract->cancelOrder($order1Id, 'Refund requested before processing');
    expect($cancelledPaidDto->status)->toBe(OrderStatus::Cancelled)
        ->and($inventory->getStockStatus('SKU-MONITOR')->availableQuantity)->toBe(10)
        ->and($inventory->getStockStatus('SKU-MONITOR')->reservedQuantity)->toBe(0);

    // Order 2: Pending -> Paid -> Processing -> Shipped -> Delivered (rejects cancel once Shipped/Delivered)
    $cart2 = $this->withHeader('X-Cart-Token', 'full-flow-guest')
        ->postJson('/api/v1/cart/items', ['sku' => 'SKU-MONITOR', 'quantity' => 1])
        ->json('data.cart_id');
    $order2Id = (string) $this->postJson('/api/v1/orders', sampleCheckoutPayload((string) $cart2))->json('data.id');

    $orderContract->markOrderAsPaid($order2Id, 'PAYMOB-TX-9002');
    $orderContract->transitionStatus($order2Id, OrderStatus::Processing);
    $shipped = $orderContract->transitionStatus($order2Id, OrderStatus::Shipped);

    expect($shipped->status)->toBe(OrderStatus::Shipped)
        ->and($shipped->shippedAt)->not->toBeNull()
        ->and(fn () => $orderContract->cancelOrder($order2Id, 'Too late'))
        ->toThrow(InvalidOrderStateTransitionException::class);

    $delivered = $orderContract->transitionStatus($order2Id, OrderStatus::Delivered);
    expect($delivered->status)->toBe(OrderStatus::Delivered)
        ->and($delivered->deliveredAt)->not->toBeNull();
});

test('enforces ownership authorization when viewing or cancelling user-owned orders', function (): void {
    createCheckoutVariant('SKU-CAMERA', 95000, availableQuantity: 5);

    $owner = User::factory()->create();
    $intruder = User::factory()->create();

    $cartId = (string) $this->actingAs($owner)
        ->postJson('/api/v1/cart/items', ['sku' => 'SKU-CAMERA', 'quantity' => 1])
        ->json('data.cart_id');

    $orderId = (string) $this->actingAs($owner)
        ->postJson('/api/v1/orders', sampleCheckoutPayload($cartId))
        ->assertCreated()
        ->json('data.id');

    // Intruder receives 403 Forbidden on both show and cancel
    $this->actingAs($intruder)->getJson("/api/v1/orders/{$orderId}")->assertForbidden();
    $this->actingAs($intruder)->postJson("/api/v1/orders/{$orderId}/cancel", ['reason' => 'Malicious'])->assertForbidden();

    // Owner succeeds
    $this->actingAs($owner)->getJson("/api/v1/orders/{$orderId}")->assertOk();
});
