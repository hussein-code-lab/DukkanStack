<?php

declare(strict_types=1);

use Database\Seeders\DukkanStackDemoSeeder;
use DukkanStack\Modules\Inventory\Contracts\InventoryContract;
use DukkanStack\Modules\Order\Contracts\OrderContract;
use DukkanStack\Modules\Order\Enums\OrderStatus;
use DukkanStack\Modules\Payment\Contracts\PaymentContract;
use DukkanStack\Modules\Payment\Enums\PaymentStatus;

test('renders Arabic RTL home page by default, switches dynamically between RTL/LTR locales, and filters catalog with imagery', function (): void {
    $this->seed(DukkanStackDemoSeeder::class);

    // Default Arabic RTL rendering with Cairo font, product imagery, and ج.م formatting
    $this->get('/')
        ->assertOk()
        ->assertSee('lang="ar" dir="rtl"', false)
        ->assertSee('DukkanStack')
        ->assertSee('Cairo Studio ANC Headphones')
        ->assertSee('images.unsplash.com', false)
        ->assertSee('WELCOME10')
        ->assertSee('ج.م');

    $this->get('/products')
        ->assertOk()
        ->assertSee('NilePhone 16 Pro Max');

    // Switch session locale to English (LTR) and verify immediate layout & currency flip
    $this->from('/')
        ->post('/locale/en')
        ->assertRedirect('/');

    $this->get('/')
        ->assertOk()
        ->assertSee('lang="en" dir="ltr"', false)
        ->assertSee('Everyday flagship essentials, delivered fast across Egypt.')
        ->assertSee('EGP');

    // Switch back to Arabic (RTL)
    $this->from('/products')
        ->post('/locale/ar')
        ->assertRedirect('/products');

    // Filter Electronics with max_price=10000 EGP: includes Cairo Studio ANC Headphones (6,499) & Earbuds (3,299), excludes NilePhone (42,999)
    $this->get('/products?category_slug=electronics&max_price=10000&in_stock=1')
        ->assertOk()
        ->assertSee('Cairo Studio ANC Headphones')
        ->assertDontSee('NilePhone 16 Pro Max');

    // Out-of-stock product displays localized Sold Out badge on detail page
    $this->get('/products/sinai-amoled-smartwatch')
        ->assertOk()
        ->assertSee('نفدت الكمية');

    // Product detail page renders Alpine variant switcher and formatted localized ج.م prices
    $this->get('/products/nilephone-pro-max')
        ->assertOk()
        ->assertSee('NilePhone 16 Pro Max')
        ->assertSee('ELEC-NP16-256-BLK')
        ->assertSee('42,999.00 ج.م')
        ->assertSee('48,999.00 ج.م');

    $this->get('/products/non-existent-slug')->assertNotFound();
});

test('manages guest session shopping bag in Arabic RTL: add item, handle insufficient stock flash, update quantity, apply coupon, and remove item', function (): void {
    $this->seed(DukkanStackDemoSeeder::class);

    // Attempt adding 10 units of low-stock variant (only 3 available) -> redirects back with toast_error
    $this->from('/products/nilephone-pro-max')
        ->post('/cart/items', [
            'sku' => 'ELEC-NP16-512-GLD',
            'quantity' => 10,
        ])
        ->assertRedirect('/products/nilephone-pro-max')
        ->assertSessionHas('toast_error');

    // Add 1 pair of sneakers (1,899.00 EGP = 189,900 piasters)
    $this->from('/products/delta-runner-knit-sneakers')
        ->post('/cart/items', [
            'sku' => 'FASH-SNK-42-NVY',
            'quantity' => 1,
        ])
        ->assertRedirect('/products/delta-runner-knit-sneakers')
        ->assertSessionHas('toast_success');

    // Update quantity to 2 (3,798.00 ج.م)
    $this->patch('/cart/items/FASH-SNK-42-NVY', ['quantity' => 2])
        ->assertRedirect('/cart')
        ->assertSessionHas('toast_success');

    // Apply WELCOME10 coupon (10% off 3,798.00 = -379.80 ج.م)
    $this->post('/cart/coupon', ['code' => 'WELCOME10'])
        ->assertRedirect('/cart')
        ->assertSessionHas('toast_success');

    $this->get('/cart')
        ->assertOk()
        ->assertSee('Delta Runner Knit Sneakers')
        ->assertSee('3,798.00 ج.م')
        ->assertSee('379.80 ج.م')
        ->assertSee('WELCOME10')
        ->assertSee('مجاني');

    // Remove item
    $this->delete('/cart/items/FASH-SNK-42-NVY')
        ->assertRedirect('/cart');

    $this->get('/cart')
        ->assertOk()
        ->assertSee('حقيبة التسوق فارغة');
});

test('completes Cash on Delivery storefront checkout in English LTR and transitions order directly to Processing', function (): void {
    $this->seed(DukkanStackDemoSeeder::class);
    $this->post('/locale/en')->assertRedirect();

    // Redirects empty cart away from /checkout
    $this->get('/checkout')->assertRedirect('/cart');

    $this->post('/cart/items', [
        'sku' => 'HOME-ESP-SS',
        'quantity' => 1,
    ])->assertRedirect();

    $this->get('/checkout')
        ->assertOk()
        ->assertSee('lang="en" dir="ltr"', false)
        ->assertSee('Barista Pro 15-Bar Espresso Station');

    $checkoutResponse = $this->post('/checkout', [
        'customer_email' => 'cod.buyer@dukkanstack.com',
        'customer_phone' => '+201011223344',
        'recipient_name' => 'Tarek Mansour',
        'line1' => '18 Gezira Street, Zamalek',
        'line2' => 'Apt 4',
        'city' => 'Cairo',
        'governorate' => 'Cairo',
        'postal_code' => '11211',
        'gateway' => 'cod',
    ]);

    $location = (string) $checkoutResponse->headers->get('Location');
    expect($location)->toContain('/orders/');
    $orderId = basename($location);

    $this->get("/orders/{$orderId}")
        ->assertOk()
        ->assertSee('Preparing Order')
        ->assertSee('Barista Pro 15-Bar Espresso Station')
        ->assertDontSee('Complete Demo Payment');

    expect(app(OrderContract::class)->findOrderById($orderId)?->status)->toBe(OrderStatus::Processing)
        ->and(app(InventoryContract::class)->getStockStatus('HOME-ESP-SS')->availableQuantity)->toBe(11)
        ->and(app(InventoryContract::class)->getStockStatus('HOME-ESP-SS')->reservedQuantity)->toBe(0);
});

test('completes Fawaterak storefront checkout in Arabic RTL, simulates signed HMAC demo payment, and cancels paid order restoring inventory', function (): void {
    $this->seed(DukkanStackDemoSeeder::class);

    $this->post('/cart/items', [
        'sku' => 'ELEC-ANC-SND',
        'quantity' => 2,
    ])->assertRedirect();

    $checkoutResponse = $this->post('/checkout', [
        'customer_email' => 'fawaterak.buyer@dukkanstack.com',
        'customer_phone' => '+201099887766',
        'recipient_name' => 'مريم فاروق',
        'line1' => 'شارع التسعين، التجمع الخامس',
        'city' => 'القاهرة الجديدة',
        'governorate' => 'القاهرة',
        'gateway' => 'fawaterak',
    ]);

    $orderId = basename((string) $checkoutResponse->headers->get('Location'));

    // Order starts Pending with Arabic "إتمام الدفع التجريبي الآن" card visible; stock reserved (18 -> 16 available, 2 reserved)
    $this->get("/orders/{$orderId}")
        ->assertOk()
        ->assertSee('إتمام الدفع التجريبي الآن')
        ->assertSee('FAW-');

    expect(app(InventoryContract::class)->getStockStatus('ELEC-ANC-SND')->availableQuantity)->toBe(16)
        ->and(app(InventoryContract::class)->getStockStatus('ELEC-ANC-SND')->reservedQuantity)->toBe(2);

    // Click "Complete Demo Payment" -> runs real HMAC-SHA256 signed Fawaterak webhook!
    $this->post("/orders/{$orderId}/demo-pay")
        ->assertRedirect("/orders/{$orderId}")
        ->assertSessionHas('toast_success');

    expect(app(OrderContract::class)->findOrderById($orderId)?->status)->toBe(OrderStatus::Paid)
        ->and(app(PaymentContract::class)->findLatestByOrderId($orderId)?->status)->toBe(PaymentStatus::Paid)
        ->and(app(InventoryContract::class)->getStockStatus('ELEC-ANC-SND')->reservedQuantity)->toBe(0);

    // Cancel Paid order via Storefront form -> transitions to Cancelled and restocks 2 units back to 18!
    $this->post("/orders/{$orderId}/cancel", [
        'reason' => 'تم اختيار اللون بالخطأ',
    ])->assertRedirect("/orders/{$orderId}")
        ->assertSessionHas('toast_success');

    $this->get("/orders/{$orderId}")
        ->assertOk()
        ->assertSee('ملغي')
        ->assertSee('تم اختيار اللون بالخطأ');

    expect(app(OrderContract::class)->findOrderById($orderId)?->status)->toBe(OrderStatus::Cancelled)
        ->and(app(InventoryContract::class)->getStockStatus('ELEC-ANC-SND')->availableQuantity)->toBe(18);
});

test('resolves Quick Order Lookup by Order Number or UUID and flashes localized error for unknown references', function (): void {
    $this->seed(DukkanStackDemoSeeder::class);

    // 1. Lookup public Guest Shipped demo order by Order Number -> redirects directly to UUID tracking page
    $guestLookup = $this->get('/orders/lookup?reference=ord-2026-guest0001');
    $guestLookup->assertRedirect();

    $guestTargetUrl = (string) $guestLookup->headers->get('Location');
    expect($guestTargetUrl)->toContain('/orders/');
    $guestOrderUuid = basename($guestTargetUrl);

    $this->get("/orders/{$guestOrderUuid}")
        ->assertOk()
        ->assertSee('ORD-2026-GUEST0001')
        ->assertSee('ARAMEX-EG-GUEST0001');

    // 2. Lookup directly by Order UUID also resolves cleanly
    $this->get("/orders/lookup?reference={$guestOrderUuid}")
        ->assertRedirect("/orders/{$guestOrderUuid}");

    // 3. Unknown reference redirects back with localized toast_error
    $this->from('/')
        ->get('/orders/lookup?reference=ORD-NOT-FOUND-999')
        ->assertRedirect('/')
        ->assertSessionHas('toast_error');
});
