<?php

declare(strict_types=1);

use Database\Seeders\DukkanStackDemoSeeder;
use DukkanStack\Modules\Cart\Models\Coupon;
use DukkanStack\Modules\Catalog\Models\Category;
use DukkanStack\Modules\Catalog\Models\Product;
use DukkanStack\Modules\Catalog\Models\ProductVariant;
use DukkanStack\Modules\Inventory\Contracts\InventoryContract;
use DukkanStack\Modules\Inventory\Models\StockMovement;
use DukkanStack\Modules\Order\Contracts\OrderContract;
use DukkanStack\Modules\Order\Enums\OrderStatus;
use DukkanStack\Modules\Order\Models\Order;
use DukkanStack\Modules\Order\Notifications\OrderPlacedNotification;
use DukkanStack\Modules\Payment\Notifications\PaymentReceiptNotification;
use DukkanStack\Modules\Payment\Strategies\FawaterakGatewayStrategy;
use DukkanStack\Modules\Shipping\Notifications\ShipmentDispatchedNotification;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;

test('completes full end-to-end storefront journey across Catalog, Cart, Order, Payment, Inventory, and Shipping', function (): void {
    Notification::fake();

    // 0. Seed realistic storefront data twice to verify seeder idempotency
    $this->seed(DukkanStackDemoSeeder::class);
    $initialCounts = [
        'categories' => Category::query()->count(),
        'products' => Product::query()->count(),
        'variants' => ProductVariant::query()->count(),
        'movements' => StockMovement::query()->count(),
        'coupons' => Coupon::query()->count(),
        'orders' => Order::query()->count(),
    ];

    $this->seed(DukkanStackDemoSeeder::class);
    expect([
        'categories' => Category::query()->count(),
        'products' => Product::query()->count(),
        'variants' => ProductVariant::query()->count(),
        'movements' => StockMovement::query()->count(),
        'coupons' => Coupon::query()->count(),
        'orders' => Order::query()->count(),
    ])->toBe($initialCounts);

    // 1. Browse & filter Catalog via GET /api/v1/products
    $catalogResponse = $this->getJson('/api/v1/products?category_slug=electronics&in_stock=true');
    $catalogResponse->assertOk()
        ->assertJsonCount(4, 'data');

    $productDetail = $this->getJson('/api/v1/products/cairo-anc-wireless-headphones')
        ->assertOk()
        ->assertJsonPath('data.variants.0.sku', 'ELEC-ANC-BLK')
        ->assertJsonPath('data.variants.0.price.amount', 649900);

    expect($productDetail->json('data.image_url'))->toBeString()->toContain('images.unsplash.com');

    // 2. Add 2x ELEC-ANC-BLK (2 * 6,499.00 = 12,998.00 EGP) to guest cart & apply WELCOME10 (10% off)
    $guestHeaders = ['X-Cart-Token' => 'e2e-customer-session-001'];

    $this->withHeaders($guestHeaders)
        ->postJson('/api/v1/cart/items', [
            'sku' => 'ELEC-ANC-BLK',
            'quantity' => 2,
        ])
        ->assertOk()
        ->assertJsonPath('data.total_quantity', 2)
        ->assertJsonPath('data.subtotal.amount', 1299800);

    // Subtotal = 1,299,800; WELCOME10 (10%) = 129,980 -> Net = 1,169,820 (>= 100,000 free shipping!)
    // VAT 14% of 1,169,820 = 163,775 (163,774.8 rounded half-up); Shipping = 0 -> Total = 1,333,595
    $cartWithCoupon = $this->withHeaders($guestHeaders)
        ->postJson('/api/v1/cart/coupon', ['code' => 'WELCOME10'])
        ->assertOk()
        ->assertJsonPath('data.discount.amount', 129980)
        ->assertJsonPath('data.tax.amount', 163775)
        ->assertJsonPath('data.shipping_fee.amount', 0)
        ->assertJsonPath('data.total.amount', 1333595);

    $cartId = (string) $cartWithCoupon->json('data.cart_id');

    // 3. Checkout -> Pending order, stock reserved (40 -> 38 available, 2 reserved), cart cleared, OrderPlaced notification sent
    $checkoutResponse = $this->postJson('/api/v1/orders', [
        'cart_id' => $cartId,
        'customer_email' => 'yasmin.e2e@dukkanstack.com',
        'customer_phone' => '+201066778899',
        'shipping_address' => [
            'recipient_name' => 'Yasmin El-Sayed',
            'line1' => '25 Road 9, Maadi',
            'line2' => 'Apt 12',
            'city' => 'Cairo',
            'governorate' => 'Cairo',
            'postal_code' => '11728',
            'country' => 'EG',
        ],
    ]);

    $checkoutResponse->assertCreated()
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.total.amount', 1333595)
        ->assertJsonPath('data.coupon_code', 'WELCOME10');

    $orderId = (string) $checkoutResponse->json('data.id');

    $inventory = app(InventoryContract::class);
    expect($inventory->getStockStatus('ELEC-ANC-BLK')->availableQuantity)->toBe(38)
        ->and($inventory->getStockStatus('ELEC-ANC-BLK')->reservedQuantity)->toBe(2)
        ->and(Coupon::query()->where('code', 'WELCOME10')->value('used_count'))->toBe(1);

    $this->withHeaders($guestHeaders)
        ->getJson('/api/v1/cart')
        ->assertOk()
        ->assertJsonPath('data.total_quantity', 0);

    Notification::assertSentOnDemandTimes(OrderPlacedNotification::class, 1);

    // 4. Initiate Fawaterak payment & send signed webhook TWICE -> Paid order, stock deducted ONCE, receipt sent ONCE
    $paymentResponse = $this->postJson('/api/v1/payments/initiate', [
        'order_id' => $orderId,
        'gateway' => 'fawaterak',
        'idempotency_key' => 'e2e-pay-key-001',
    ])->assertCreated();

    $providerReference = (string) $paymentResponse->json('data.provider_reference');
    $webhookPayload = [
        'event_id' => 'evt_e2e_fawaterak_paid_001',
        'provider_reference' => $providerReference,
        'status' => 'paid',
    ];
    $signature = app(FawaterakGatewayStrategy::class)->signPayload($webhookPayload);

    $this->withHeader('X-Webhook-Signature', $signature)
        ->postJson('/api/v1/payments/webhooks/fawaterak', $webhookPayload)
        ->assertOk()
        ->assertJsonPath('duplicate', false);

    // Duplicate webhook replay
    $this->withHeader('X-Webhook-Signature', $signature)
        ->postJson('/api/v1/payments/webhooks/fawaterak', $webhookPayload)
        ->assertOk()
        ->assertJsonPath('duplicate', true);

    expect(app(OrderContract::class)->findOrderById($orderId)?->status)->toBe(OrderStatus::Paid)
        ->and($inventory->getStockStatus('ELEC-ANC-BLK')->availableQuantity)->toBe(38)
        ->and($inventory->getStockStatus('ELEC-ANC-BLK')->reservedQuantity)->toBe(0);

    Notification::assertSentOnDemandTimes(PaymentReceiptNotification::class, 1);

    // 5. Create Bosta shipment -> Shipped order, tracking generated, tracking notification sent
    $shipmentResponse = $this->postJson('/api/v1/shipments', [
        'order_id' => $orderId,
        'provider' => 'bosta',
    ]);

    $shipmentResponse->assertCreated()
        ->assertJsonPath('data.provider', 'bosta')
        ->assertJsonPath('data.status', 'label_created');

    $trackingNumber = (string) $shipmentResponse->json('data.tracking_number');
    expect($trackingNumber)->toStartWith('BOSTA-EG-');

    $finalOrder = app(OrderContract::class)->findOrderById($orderId);
    expect($finalOrder?->status)->toBe(OrderStatus::Shipped)
        ->and($finalOrder?->paidAt)->not->toBeNull()
        ->and($finalOrder?->shippedAt)->not->toBeNull();

    Notification::assertSentOnDemand(
        ShipmentDispatchedNotification::class,
        static fn (ShipmentDispatchedNotification $n, array $ch, AnonymousNotifiable $notifiable): bool => $n->shipment->trackingNumber === $trackingNumber
            && ($notifiable->routes['mail'] ?? null) === 'yasmin.e2e@dukkanstack.com',
    );
});
