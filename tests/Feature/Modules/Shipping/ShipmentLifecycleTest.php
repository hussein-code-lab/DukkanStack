<?php

declare(strict_types=1);

use DukkanStack\Modules\Catalog\Models\Product;
use DukkanStack\Modules\Catalog\Models\ProductVariant;
use DukkanStack\Modules\Inventory\Models\StockItem;
use DukkanStack\Modules\Order\Contracts\OrderContract;
use DukkanStack\Modules\Order\Enums\OrderStatus;
use DukkanStack\Modules\Payment\Strategies\FawaterakGatewayStrategy;
use DukkanStack\Modules\Shipping\Contracts\ShippingContract;
use DukkanStack\Modules\Shipping\Events\ShipmentDispatched;
use Illuminate\Support\Facades\Event;

function seedShippableOrder(string $sku): string
{
    $product = Product::factory()->create(['is_active' => true]);
    ProductVariant::factory()->for($product, 'product')->create([
        'sku' => $sku,
        'price_amount' => 45000,
        'currency' => 'EGP',
    ]);
    StockItem::factory()->create([
        'sku' => $sku,
        'available_quantity' => 10,
    ]);

    $cartId = (string) test()->withHeader('X-Cart-Token', 'ship-guest-'.uniqid('', true))
        ->postJson('/api/v1/cart/items', ['sku' => $sku, 'quantity' => 1])
        ->assertOk()
        ->json('data.cart_id');

    return (string) test()->postJson('/api/v1/orders', [
        'cart_id' => $cartId,
        'customer_email' => 'shipping@dukkanstack.test',
        'customer_phone' => '+201055556666',
        'shipping_address' => [
            'recipient_name' => 'Karim Nabil',
            'line1' => '44 Corniche El Nil',
            'city' => 'Alexandria',
            'governorate' => 'Alexandria',
            'country' => 'EG',
        ],
    ])->assertCreated()->json('data.id');
}

test('creates Bosta shipment for a Paid online order, transitions Order to Shipped, and dispatches ShipmentDispatched', function (): void {
    Event::fake([ShipmentDispatched::class]);

    $orderId = seedShippableOrder('SKU-SHIP-PAID');

    $providerRef = (string) $this->postJson('/api/v1/payments/initiate', [
        'order_id' => $orderId,
        'gateway' => 'fawaterak',
    ])->assertCreated()->json('data.provider_reference');

    $webhook = [
        'event_id' => 'evt_ship_paid_1',
        'provider_reference' => $providerRef,
        'status' => 'paid',
    ];
    $sig = app(FawaterakGatewayStrategy::class)->signPayload($webhook);
    $this->withHeader('X-Webhook-Signature', $sig)
        ->postJson('/api/v1/payments/webhooks/fawaterak', $webhook)
        ->assertOk();

    expect(app(OrderContract::class)->findOrderById($orderId)?->status)->toBe(OrderStatus::Paid);

    $shipmentRes = $this->postJson('/api/v1/shipments', [
        'order_id' => $orderId,
        'provider' => 'bosta',
    ]);

    $shipmentRes->assertCreated()
        ->assertJsonPath('data.provider', 'bosta')
        ->assertJsonPath('data.status', 'label_created');

    expect((string) $shipmentRes->json('data.tracking_number'))->toStartWith('BOSTA-EG-');

    $updatedOrder = app(OrderContract::class)->findOrderById($orderId);
    expect($updatedOrder?->status)->toBe(OrderStatus::Shipped)
        ->and($updatedOrder?->shippedAt)->not->toBeNull()
        ->and(app(ShippingContract::class)->findByOrderId($orderId)?->provider)->toBe('bosta');

    Event::assertDispatchedTimes(ShipmentDispatched::class, 1);

    // Duplicate shipment for the same order is rejected with 422
    $this->postJson('/api/v1/shipments', [
        'order_id' => $orderId,
        'provider' => 'aramex',
    ])->assertUnprocessable();
});

test('creates Aramex shipment for a Processing COD order and rejects unpaid Pending orders', function (): void {
    $codOrderId = seedShippableOrder('SKU-SHIP-COD');
    $unpaidOrderId = seedShippableOrder('SKU-SHIP-UNPAID');

    // Unpaid Pending order cannot be shipped -> 422
    $this->postJson('/api/v1/shipments', [
        'order_id' => $unpaidOrderId,
        'provider' => 'aramex',
    ])->assertUnprocessable();

    // Initiate COD -> Order transitions Pending -> Processing
    $this->postJson('/api/v1/payments/initiate', [
        'order_id' => $codOrderId,
        'gateway' => 'cod',
    ])->assertCreated();

    $shipmentRes = $this->postJson('/api/v1/shipments', [
        'order_id' => $codOrderId,
        'provider' => 'aramex',
    ]);

    $shipmentRes->assertCreated()
        ->assertJsonPath('data.provider', 'aramex');

    expect((string) $shipmentRes->json('data.tracking_number'))->toStartWith('ARAMEX-EG-')
        ->and(app(OrderContract::class)->findOrderById($codOrderId)?->status)->toBe(OrderStatus::Shipped);
});
