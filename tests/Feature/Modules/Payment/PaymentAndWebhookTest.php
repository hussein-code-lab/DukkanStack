<?php

declare(strict_types=1);

use DukkanStack\Modules\Catalog\Models\Product;
use DukkanStack\Modules\Catalog\Models\ProductVariant;
use DukkanStack\Modules\Inventory\Contracts\InventoryContract;
use DukkanStack\Modules\Inventory\Models\StockItem;
use DukkanStack\Modules\Order\Contracts\OrderContract;
use DukkanStack\Modules\Order\Enums\OrderStatus;
use DukkanStack\Modules\Payment\Events\PaymentFailed;
use DukkanStack\Modules\Payment\Events\PaymentSucceeded;
use DukkanStack\Modules\Payment\Models\Payment;
use DukkanStack\Modules\Payment\Models\PaymentWebhookLog;
use DukkanStack\Modules\Payment\Strategies\FawaterakGatewayStrategy;
use Illuminate\Support\Facades\Event;

function placePendingTestOrder(string $sku, int $priceAmount, int $initialStock, int $orderQuantity): string
{
    $product = Product::factory()->create(['is_active' => true]);
    ProductVariant::factory()->for($product, 'product')->create([
        'sku' => $sku,
        'price_amount' => $priceAmount,
        'currency' => 'EGP',
    ]);
    StockItem::factory()->create([
        'sku' => $sku,
        'available_quantity' => $initialStock,
        'reserved_quantity' => 0,
    ]);

    $guestToken = 'guest-pay-'.uniqid('', true);
    $cartId = (string) test()->withHeader('X-Cart-Token', $guestToken)
        ->postJson('/api/v1/cart/items', ['sku' => $sku, 'quantity' => $orderQuantity])
        ->assertOk()
        ->json('data.cart_id');

    return (string) test()->postJson('/api/v1/orders', [
        'cart_id' => $cartId,
        'customer_email' => 'customer@dukkanstack.test',
        'customer_phone' => '+201012340000',
        'shipping_address' => [
            'recipient_name' => 'Salma Adel',
            'line1' => '12 Zamalek St',
            'city' => 'Cairo',
            'governorate' => 'Cairo',
            'country' => 'EG',
        ],
    ])->assertCreated()->json('data.id');
}

test('initiates Cash on Delivery payment, keeps Payment pending, transitions Order to Processing, and deducts reserved stock', function (): void {
    $orderId = placePendingTestOrder('SKU-COD-AIRFRYER', 60000, initialStock: 5, orderQuantity: 2);

    $response = $this->postJson('/api/v1/payments/initiate', [
        'order_id' => $orderId,
        'gateway' => 'cod',
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.gateway', 'cod')
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.checkout_url', null);

    $order = app(OrderContract::class)->findOrderById($orderId);
    $stock = app(InventoryContract::class)->getStockStatus('SKU-COD-AIRFRYER');

    expect($order?->status)->toBe(OrderStatus::Processing)
        ->and($order?->paidAt)->toBeNull()
        ->and($stock->availableQuantity)->toBe(3)
        ->and($stock->reservedQuantity)->toBe(0);
});

test('initiates Fawaterak payment with hosted checkout URL and enforces client idempotency_key', function (): void {
    $orderId = placePendingTestOrder('SKU-FAW-TABLET', 80000, initialStock: 6, orderQuantity: 1);

    $first = $this->postJson('/api/v1/payments/initiate', [
        'order_id' => $orderId,
        'gateway' => 'fawaterak',
        'idempotency_key' => 'idem-checkout-001',
    ]);

    $first->assertCreated()
        ->assertJsonPath('data.gateway', 'fawaterak')
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.idempotent_replay', false);

    $paymentId = $first->json('data.id');
    $checkoutUrl = (string) $first->json('data.checkout_url');
    expect($checkoutUrl)->toStartWith('https://app.fawaterk.com/pay/FAW-');

    // Re-submitting identical idempotency_key returns 200 OK with the exact same payment record
    $replay = $this->postJson('/api/v1/payments/initiate', [
        'order_id' => $orderId,
        'gateway' => 'fawaterak',
        'idempotency_key' => 'idem-checkout-001',
    ]);

    $replay->assertOk()
        ->assertJsonPath('data.id', $paymentId)
        ->assertJsonPath('data.idempotent_replay', true);

    expect(Payment::query()->where('order_id', $orderId)->count())->toBe(1);
});

test('processes valid Fawaterak webhook idempotently without double-deducting inventory on duplicate webhook deliveries', function (): void {
    Event::fake([PaymentSucceeded::class]);

    $orderId = placePendingTestOrder('SKU-IDEMPOTENT-TV', 100000, initialStock: 10, orderQuantity: 3);

    $initResponse = $this->postJson('/api/v1/payments/initiate', [
        'order_id' => $orderId,
        'gateway' => 'fawaterak',
    ])->assertCreated();

    $providerReference = (string) $initResponse->json('data.provider_reference');

    // Stock before webhook: available = 7, reserved = 3
    expect(app(InventoryContract::class)->getStockStatus('SKU-IDEMPOTENT-TV')->reservedQuantity)->toBe(3);

    $webhookPayload = [
        'event_id' => 'evt_fawaterak_paid_1001',
        'provider_reference' => $providerReference,
        'status' => 'paid',
    ];
    $signature = app(FawaterakGatewayStrategy::class)->signPayload($webhookPayload);

    // 1. First webhook delivery: processes payment, transitions Order -> Paid, deducts reserved stock
    $this->withHeader('X-Webhook-Signature', $signature)
        ->postJson('/api/v1/payments/webhooks/fawaterak', $webhookPayload)
        ->assertOk()
        ->assertJsonPath('duplicate', false)
        ->assertJsonPath('payment.status', 'paid');

    $orderAfterFirst = app(OrderContract::class)->findOrderById($orderId);
    $stockAfterFirst = app(InventoryContract::class)->getStockStatus('SKU-IDEMPOTENT-TV');

    expect($orderAfterFirst?->status)->toBe(OrderStatus::Paid)
        ->and($stockAfterFirst->availableQuantity)->toBe(7)
        ->and($stockAfterFirst->reservedQuantity)->toBe(0);
    Event::assertDispatchedTimes(PaymentSucceeded::class, 1);

    // 2. Duplicate delivery of SAME event_id: returns 200 OK duplicate=true, ZERO extra stock deduction or events
    $this->withHeader('X-Webhook-Signature', $signature)
        ->postJson('/api/v1/payments/webhooks/fawaterak', $webhookPayload)
        ->assertOk()
        ->assertJsonPath('duplicate', true)
        ->assertJsonPath('payment.idempotent_replay', true);

    // 3. Even a DIFFERENT event_id for the same already-paid payment is safely absorbed idempotently
    $secondEventPayload = [
        'event_id' => 'evt_fawaterak_paid_1002_retry',
        'provider_reference' => $providerReference,
        'status' => 'paid',
    ];
    $secondSignature = app(FawaterakGatewayStrategy::class)->signPayload($secondEventPayload);

    $this->withHeader('X-Webhook-Signature', $secondSignature)
        ->postJson('/api/v1/payments/webhooks/fawaterak', $secondEventPayload)
        ->assertOk()
        ->assertJsonPath('duplicate', true);

    $stockFinal = app(InventoryContract::class)->getStockStatus('SKU-IDEMPOTENT-TV');
    expect($stockFinal->availableQuantity)->toBe(7)
        ->and($stockFinal->reservedQuantity)->toBe(0)
        ->and(PaymentWebhookLog::query()->count())->toBe(2);

    Event::assertDispatchedTimes(PaymentSucceeded::class, 1);
});

test('rejects missing or invalid webhook signatures with 401 Unauthorized and handles failed payment webhooks', function (): void {
    Event::fake([PaymentFailed::class]);

    $orderId = placePendingTestOrder('SKU-SEC-PHONE', 70000, initialStock: 4, orderQuantity: 1);
    $providerReference = (string) $this->postJson('/api/v1/payments/initiate', [
        'order_id' => $orderId,
        'gateway' => 'fawaterak',
    ])->assertCreated()->json('data.provider_reference');

    $payload = [
        'event_id' => 'evt_bad_sig',
        'provider_reference' => $providerReference,
        'status' => 'paid',
    ];

    // Missing signature header -> 401
    $this->postJson('/api/v1/payments/webhooks/fawaterak', $payload)->assertUnauthorized();

    // Tampered signature header -> 401
    $this->withHeader('X-Webhook-Signature', 'forged-hmac-signature')
        ->postJson('/api/v1/payments/webhooks/fawaterak', $payload)
        ->assertUnauthorized();

    // COD webhook attempt -> 401
    $this->withHeader('X-Webhook-Signature', 'any-sig')
        ->postJson('/api/v1/payments/webhooks/cod', $payload)
        ->assertUnauthorized();

    // Valid failed payment webhook -> marks Payment failed & dispatches PaymentFailed while Order stays Pending
    $failedPayload = [
        'event_id' => 'evt_failed_01',
        'provider_reference' => $providerReference,
        'status' => 'failed',
    ];
    $validSig = app(FawaterakGatewayStrategy::class)->signPayload($failedPayload);

    $this->withHeader('X-Webhook-Signature', $validSig)
        ->postJson('/api/v1/payments/webhooks/fawaterak', $failedPayload)
        ->assertOk()
        ->assertJsonPath('payment.status', 'failed');

    expect(app(OrderContract::class)->findOrderById($orderId)?->status)->toBe(OrderStatus::Pending);
    Event::assertDispatchedTimes(PaymentFailed::class, 1);
});
