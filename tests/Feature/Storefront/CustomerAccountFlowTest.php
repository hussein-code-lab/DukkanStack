<?php

declare(strict_types=1);

use App\Models\User;
use Database\Seeders\DukkanStackDemoSeeder;
use DukkanStack\Modules\Order\Contracts\OrderContract;

test('redirects unauthenticated guests from /account and /account/orders to /login', function (): void {
    $this->get('/account')->assertRedirect('/login');
    $this->get('/account/orders')->assertRedirect('/login');
});

test('registers new customer with is_admin=false, merges guest cart items and coupon into user cart, and logs in', function (): void {
    $this->seed(DukkanStackDemoSeeder::class);

    // Build guest shopping bag with 2x sneakers + WELCOME10 coupon before registering
    $this->post('/cart/items', [
        'sku' => 'FASH-SNK-42-NVY',
        'quantity' => 2,
    ])->assertRedirect();

    $this->post('/cart/coupon', [
        'code' => 'WELCOME10',
    ])->assertRedirect('/cart');

    $this->get('/register')
        ->assertOk()
        ->assertSee('إنشاء حساب عميل جديد');

    $this->post('/register', [
        'name' => 'نور الدين سامي',
        'email' => 'nour.customer@dukkanstack.test',
        'phone' => '+201055667788',
        'password' => 'SecretPass123!',
        'password_confirmation' => 'SecretPass123!',
    ])
        ->assertRedirect('/account/orders')
        ->assertSessionHas('toast_success');

    $user = User::query()->where('email', 'nour.customer@dukkanstack.test')->sole();
    expect($user->is_admin)->toBeFalse()
        ->and($user->getAttribute('phone'))->toBe('+201055667788');

    $this->assertAuthenticatedAs($user);

    // Verify guest cart items + coupon were seamlessly merged into the authenticated customer's cart
    $this->get('/cart')
        ->assertOk()
        ->assertSee('Delta Runner Knit Sneakers')
        ->assertSee('3,798.00 ج.م')
        ->assertSee('WELCOME10');
});

test('authenticates seeded demo customer, lists historical orders on /account/orders, updates profile, pre-fills checkout, and logs out', function (): void {
    $this->seed(DukkanStackDemoSeeder::class);

    // Invalid password fails cleanly with localized validation error
    $this->from('/login')
        ->post('/login', [
            'email' => 'customer@dukkanstack.test',
            'password' => 'wrong-password',
        ])
        ->assertRedirect('/login')
        ->assertSessionHasErrors('email');

    $this->assertGuest();

    // Valid login redirects to /account/orders
    $this->post('/login', [
        'email' => 'customer@dukkanstack.test',
        'password' => 'password',
    ])
        ->assertRedirect('/account/orders')
        ->assertSessionHas('toast_success');

    // My Orders page renders all 3 seeded demo orders + "عرض التفاصيل وتتبع الشحنة" CTA
    $this->get('/account/orders')
        ->assertOk()
        ->assertSee('ORD-2026-DEMO0001')
        ->assertSee('ORD-2026-DEMO0002')
        ->assertSee('ORD-2026-DEMO0003')
        ->assertSee('عرض التفاصيل وتتبع الشحنة');

    // Account profile page displays KPIs and updates customer profile + default shipping address
    $this->get('/account')
        ->assertOk()
        ->assertSee('أحمد محمود')
        ->assertSee('8,946.72 ج.م');

    $this->patch('/account', [
        'name' => 'أحمد محمود المحدث',
        'email' => 'customer@dukkanstack.test',
        'phone' => '+201099001122',
        'line1' => '22 شارع الثورة، مصر الجديدة',
        'line2' => 'الدور الرابع',
        'city' => 'مصر الجديدة',
        'governorate' => 'القاهرة',
        'postal_code' => '11757',
    ])
        ->assertRedirect('/account')
        ->assertSessionHas('toast_success');

    // Add item & verify /checkout automatically pre-populates updated phone & default Egyptian shipping address
    $this->post('/cart/items', [
        'sku' => 'ELEC-ANC-BLK',
        'quantity' => 1,
    ])->assertRedirect();

    $this->get('/checkout')
        ->assertOk()
        ->assertSee('+201099001122')
        ->assertSee('22 شارع الثورة، مصر الجديدة')
        ->assertSee('مصر الجديدة');

    // Logout invalidates session and returns home
    $this->post('/logout')
        ->assertRedirect('/');

    $this->assertGuest();
});

test('enforces strict order authorization isolation across guests and other authenticated customers', function (): void {
    $this->seed(DukkanStackDemoSeeder::class);

    $privateOrder = app(OrderContract::class)->findOrderByReference('ORD-2026-DEMO0003');
    expect($privateOrder)->not->toBeNull();
    $orderId = (string) $privateOrder?->id;

    // 1. Unauthenticated guest attempting to view customer-owned order is redirected to /login (preserving intended URL)
    $this->get("/orders/{$orderId}")
        ->assertRedirect('/login');

    // 2. Different authenticated customer receives 403 Forbidden when viewing, paying, or cancelling another user's order
    $otherCustomer = User::factory()->create([
        'email' => 'other.customer@dukkanstack.test',
        'is_admin' => false,
    ]);

    $this->actingAs($otherCustomer)
        ->get("/orders/{$orderId}")
        ->assertForbidden();

    $this->actingAs($otherCustomer)
        ->post("/orders/{$orderId}/demo-pay")
        ->assertForbidden();

    $this->actingAs($otherCustomer)
        ->post("/orders/{$orderId}/cancel", ['reason' => 'Unauthorized attempt'])
        ->assertForbidden();

    // 3. Actual owner can view their order and tracking details cleanly
    $owner = User::query()->where('email', 'customer@dukkanstack.test')->sole();
    $this->actingAs($owner)
        ->get("/orders/{$orderId}")
        ->assertOk()
        ->assertSee('ORD-2026-DEMO0003')
        ->assertSee('BOSTA-EG-DEMO0003');
});
