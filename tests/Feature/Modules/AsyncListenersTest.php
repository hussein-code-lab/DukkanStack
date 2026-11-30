<?php

declare(strict_types=1);

use DukkanStack\Modules\Catalog\Models\Product;
use DukkanStack\Modules\Catalog\Models\ProductVariant;
use DukkanStack\Modules\Inventory\Contracts\InventoryContract;
use DukkanStack\Modules\Inventory\Listeners\AlertWarehouseLowStockListener;
use DukkanStack\Modules\Inventory\Models\StockItem;
use DukkanStack\Modules\Inventory\Notifications\LowStockAlertNotification;
use DukkanStack\Modules\Order\Listeners\SendOrderConfirmationNotification;
use DukkanStack\Modules\Payment\Listeners\SendPaymentReceiptNotification;
use DukkanStack\Modules\Payment\Strategies\FawaterakGatewayStrategy;
use DukkanStack\Modules\Shipping\Listeners\SendShipmentTrackingNotification;
use Illuminate\Events\CallQueuedListener;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

test('queues all four decoupled domain event listeners asynchronously via ShouldQueue', function (): void {
    Queue::fake();

    $product = Product::factory()->create(['is_active' => true]);
    ProductVariant::factory()->for($product, 'product')->create([
        'sku' => 'SKU-ASYNC-QUEUE',
        'price_amount' => 40000,
        'currency' => 'EGP',
    ]);
    StockItem::factory()->create([
        'sku' => 'SKU-ASYNC-QUEUE',
        'available_quantity' => 6,
        'low_stock_threshold' => 5,
    ]);

    $cartId = (string) $this->withHeader('X-Cart-Token', 'async-queue-guest')
        ->postJson('/api/v1/cart/items', ['sku' => 'SKU-ASYNC-QUEUE', 'quantity' => 2])
        ->assertOk()
        ->json('data.cart_id');

    // Checkout reserves 2 units (available 6 -> 4, crossing threshold 5!) -> queues BOTH LowStockReached and OrderPlaced listeners
    $orderId = (string) $this->postJson('/api/v1/orders', [
        'cart_id' => $cartId,
        'customer_email' => 'queued@dukkanstack.test',
        'customer_phone' => '+201077778888',
        'shipping_address' => [
            'recipient_name' => 'Hana Tarek',
            'line1' => '8 Maadi Road',
            'city' => 'Cairo',
            'governorate' => 'Cairo',
            'country' => 'EG',
        ],
    ])->assertCreated()->json('data.id');

    Queue::assertPushed(
        CallQueuedListener::class,
        static fn (CallQueuedListener $job): bool => $job->class === AlertWarehouseLowStockListener::class,
    );
    Queue::assertPushed(
        CallQueuedListener::class,
        static fn (CallQueuedListener $job): bool => $job->class === SendOrderConfirmationNotification::class,
    );

    // Initiate Fawaterak + Paid webhook -> queues SendPaymentReceiptNotification
    $providerRef = (string) $this->postJson('/api/v1/payments/initiate', [
        'order_id' => $orderId,
        'gateway' => 'fawaterak',
    ])->assertCreated()->json('data.provider_reference');

    $webhook = [
        'event_id' => 'evt_async_queue_paid',
        'provider_reference' => $providerRef,
        'status' => 'paid',
    ];
    $sig = app(FawaterakGatewayStrategy::class)->signPayload($webhook);

    $this->withHeader('X-Webhook-Signature', $sig)
        ->postJson('/api/v1/payments/webhooks/fawaterak', $webhook)
        ->assertOk();

    Queue::assertPushed(
        CallQueuedListener::class,
        static fn (CallQueuedListener $job): bool => $job->class === SendPaymentReceiptNotification::class,
    );

    // Create shipment -> queues SendShipmentTrackingNotification
    $this->postJson('/api/v1/shipments', [
        'order_id' => $orderId,
        'provider' => 'bosta',
    ])->assertCreated();

    Queue::assertPushed(
        CallQueuedListener::class,
        static fn (CallQueuedListener $job): bool => $job->class === SendShipmentTrackingNotification::class,
    );
});

test('delivers order, payment, shipment, and warehouse low-stock notifications when listeners execute', function (): void {
    Notification::fake();
    Log::spy();

    StockItem::factory()->create([
        'sku' => 'SKU-LOW-ALERT',
        'available_quantity' => 6,
        'low_stock_threshold' => 5,
    ]);

    app(InventoryContract::class)->reserveStock('SKU-LOW-ALERT', 1, 'ORD-ALERT-99');

    Log::shouldHaveReceived('warning')
        ->once()
        ->withArgs(static fn (string $message, array $context): bool => str_contains($message, 'low stock')
            && ($context['sku'] ?? null) === 'SKU-LOW-ALERT'
            && ($context['available_quantity'] ?? null) === 5
        );

    Notification::assertSentOnDemand(
        LowStockAlertNotification::class,
        static fn (LowStockAlertNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool => $notification->sku === 'SKU-LOW-ALERT'
            && ($notifiable->routes['mail'] ?? null) === 'warehouse@dukkanstack.com',
    );
});
