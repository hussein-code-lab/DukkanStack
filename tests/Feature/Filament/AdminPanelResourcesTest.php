<?php

declare(strict_types=1);

use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\RelationManagers\VariantsRelationManager;
use App\Filament\Resources\StockItems\Pages\ListStockItems;
use App\Filament\Resources\StockItems\RelationManagers\StockMovementsRelationManager;
use App\Filament\Widgets\DukkanStackStatsOverview;
use App\Filament\Widgets\LatestOrdersWidget;
use App\Filament\Widgets\LowStockAlertsWidget;
use App\Filament\Widgets\OrdersByStatusChartWidget;
use App\Filament\Widgets\RevenueOrdersChartWidget;
use App\Models\User;
use Database\Seeders\DukkanStackDemoSeeder;
use DukkanStack\Modules\Catalog\Models\Category;
use DukkanStack\Modules\Catalog\Models\Product;
use DukkanStack\Modules\Catalog\Models\ProductVariant;
use DukkanStack\Modules\Inventory\Contracts\InventoryContract;
use DukkanStack\Modules\Inventory\Enums\StockMovementType;
use DukkanStack\Modules\Inventory\Models\StockItem;
use DukkanStack\Modules\Inventory\Models\StockMovement;
use DukkanStack\Modules\Order\Contracts\OrderContract;
use DukkanStack\Modules\Order\Enums\OrderStatus;
use DukkanStack\Modules\Order\Models\Order;
use DukkanStack\Modules\Order\Models\OrderItem;
use DukkanStack\Modules\Shipping\Contracts\ShippingContract;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function (): void {
    Filament::setCurrentPanel('admin');
});

test('denies non-admin storefront customers with 403 and grants admin users access to /admin', function (): void {
    $customer = User::factory()->create(['is_admin' => false]);
    $admin = User::factory()->admin()->create();

    $this->actingAs($customer)
        ->get('/admin')
        ->assertForbidden();

    $this->actingAs($admin)
        ->get('/admin')
        ->assertOk();
});

test('creates Category, Product, and ProductVariant via Filament converting EGP decimal input into integer piasters', function (): void {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    Livewire::test(CreateCategory::class)
        ->fillForm([
            'name' => 'Smart Home',
            'slug' => 'smart-home',
            'parent_id' => null,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $category = Category::query()->where('slug', 'smart-home')->sole();

    Livewire::test(CreateProduct::class)
        ->fillForm([
            'category_id' => $category->id,
            'name' => 'Alexandria Smart Thermostat',
            'slug' => 'alexandria-smart-thermostat',
            'image_url' => 'https://images.unsplash.com/photo-1558002038-1055907df827?auto=format&fit=crop&w=900&q=80',
            'description' => 'Wi-Fi 6 climate controller.',
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $product = Product::query()->where('slug', 'alexandria-smart-thermostat')->sole();
    expect($product->image_url)->toContain('images.unsplash.com');

    Livewire::test(VariantsRelationManager::class, [
        'ownerRecord' => $product,
        'pageClass' => EditProduct::class,
    ])
        ->callAction(TestAction::make('create')->table(), data: [
            'sku' => 'SMART-THERM-WHT',
            'name' => 'Matte White',
            'price_amount' => '249.50',
            'currency' => 'EGP',
            'attributes' => ['finish' => 'Matte White'],
        ])
        ->assertHasNoActionErrors();

    $variant = ProductVariant::query()->where('sku', 'SMART-THERM-WHT')->sole();

    expect($variant->price_amount)->toBe(24950)
        ->and($variant->price()->format())->toBe('249.50 EGP');
});

test('executes Restock Inventory table action via InventoryContract and renders read-only StockMovementsRelationManager', function (): void {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    $stockItem = StockItem::factory()->create([
        'sku' => 'SKU-ADMIN-RESTOCK-01',
        'available_quantity' => 3,
        'reserved_quantity' => 0,
        'low_stock_threshold' => 5,
    ]);

    Livewire::test(ListStockItems::class)
        ->callAction(TestAction::make('restock')->table($stockItem), data: [
            'quantity' => 12,
            'reference_id' => 'PO-2026-77',
            'notes' => 'Monthly warehouse replenishment',
        ])
        ->assertHasNoActionErrors();

    expect($stockItem->fresh()?->available_quantity)->toBe(15);

    $movement = StockMovement::query()
        ->where('stock_item_id', $stockItem->id)
        ->sole();

    expect($movement->type)->toBe(StockMovementType::Restock)
        ->and($movement->quantity)->toBe(12)
        ->and($movement->reference_type)->toBe('admin_restock')
        ->and($movement->reference_id)->toBe('PO-2026-77');

    Livewire::test(StockMovementsRelationManager::class, [
        'ownerRecord' => $stockItem->fresh(),
        'pageClass' => ListStockItems::class,
    ])
        ->assertCanSeeTableRecords([$movement]);
});

test('enforces state-machine action visibility on ViewOrder and delegates Processing, Shipment, Delivery, and Cancellation to Contracts', function (): void {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    StockItem::factory()->create([
        'sku' => 'SKU-ORDER-ADMIN',
        'available_quantity' => 10,
        'reserved_quantity' => 0,
    ]);

    // 1. Create a Pending order with reserved inventory
    $order = Order::factory()->create([
        'order_number' => 'ORD-2026-ADMIN01',
        'status' => OrderStatus::Pending,
    ]);
    OrderItem::factory()->for($order, 'order')->create([
        'sku' => 'SKU-ORDER-ADMIN',
        'quantity' => 2,
    ]);
    app(InventoryContract::class)->reserveStock('SKU-ORDER-ADMIN', 2, $order->order_number);

    // While Pending: cancelOrder is visible, markProcessing & dispatchShipment & markDelivered are hidden
    Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
        ->assertActionVisible('cancelOrder')
        ->assertActionHidden('markProcessing')
        ->assertActionHidden('dispatchShipment')
        ->assertActionHidden('markDelivered');

    // Mark Paid via OrderContract (as Payment webhook would) -> available=8, reserved=0
    app(OrderContract::class)->markOrderAsPaid($order->id, 'FAW-ADMIN-900');

    // 2. While Paid: markProcessing, dispatchShipment, and cancelOrder are visible; trigger markProcessing
    Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
        ->assertActionVisible('markProcessing')
        ->assertActionVisible('dispatchShipment')
        ->assertActionVisible('cancelOrder')
        ->callAction('markProcessing')
        ->assertHasNoActionErrors();

    expect($order->fresh()?->status)->toBe(OrderStatus::Processing);

    // 3. While Processing: trigger dispatchShipment via Bosta -> transitions to Shipped & generates tracking
    Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
        ->assertActionHidden('markProcessing')
        ->assertActionHidden('cancelOrder')
        ->assertActionVisible('dispatchShipment')
        ->callAction('dispatchShipment', data: ['provider' => 'bosta'])
        ->assertHasNoActionErrors();

    expect($order->fresh()?->status)->toBe(OrderStatus::Shipped)
        ->and(app(ShippingContract::class)->findByOrderId($order->id)?->trackingNumber)->toStartWith('BOSTA-EG-');

    // 4. While Shipped: markDelivered is visible, dispatchShipment is hidden -> trigger markDelivered
    Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
        ->assertActionHidden('dispatchShipment')
        ->assertActionVisible('markDelivered')
        ->callAction('markDelivered')
        ->assertHasNoActionErrors();

    expect($order->fresh()?->status)->toBe(OrderStatus::Delivered);

    // 5. Separate Pending order cancelled from Admin UI -> releases reserved stock back to available
    $cancelTarget = Order::factory()->create([
        'order_number' => 'ORD-2026-ADMIN02',
        'status' => OrderStatus::Pending,
    ]);
    OrderItem::factory()->for($cancelTarget, 'order')->create([
        'sku' => 'SKU-ORDER-ADMIN',
        'quantity' => 3,
    ]);
    app(InventoryContract::class)->reserveStock('SKU-ORDER-ADMIN', 3, $cancelTarget->order_number);
    expect(app(InventoryContract::class)->getStockStatus('SKU-ORDER-ADMIN')->availableQuantity)->toBe(5);

    Livewire::test(ViewOrder::class, ['record' => $cancelTarget->getRouteKey()])
        ->callAction('cancelOrder', data: ['reason' => 'Customer requested cancellation via support'])
        ->assertHasNoActionErrors();

    expect($cancelTarget->fresh()?->status)->toBe(OrderStatus::Cancelled)
        ->and(app(InventoryContract::class)->getStockStatus('SKU-ORDER-ADMIN')->availableQuantity)->toBe(8);
});

test('renders 6-card DukkanStackStatsOverview widget localized in Arabic by default and switches cleanly to English', function (): void {
    $admin = User::factory()->admin()->create();
    User::factory()->count(2)->create(['is_admin' => false]);
    $this->actingAs($admin);

    Order::factory()->create(['status' => OrderStatus::Paid, 'total_amount' => 150000]); // 1,500.00 EGP
    Order::factory()->create(['status' => OrderStatus::Delivered, 'total_amount' => 50000]); // 500.00 EGP
    Order::factory()->create(['status' => OrderStatus::Pending, 'total_amount' => 99000]); // Unpaid -> excluded from revenue, included in active
    Order::factory()->create(['status' => OrderStatus::Cancelled, 'total_amount' => 40000]); // Excluded from both

    StockItem::factory()->create(['sku' => 'SKU-OUT-0', 'available_quantity' => 0, 'low_stock_threshold' => 5]);
    StockItem::factory()->create(['sku' => 'SKU-LOW-1', 'available_quantity' => 2, 'low_stock_threshold' => 5]);
    StockItem::factory()->create(['sku' => 'SKU-OK-1', 'available_quantity' => 30, 'low_stock_threshold' => 5]);

    Livewire::test(DukkanStackStatsOverview::class)
        ->assertSee('إجمالي الإيرادات المؤكدة')
        ->assertSee('2,000.00 ج.م')
        ->assertSee('1,000.00 ج.م') // Average Order Value across 2 confirmed orders
        ->assertSee('الطلبات النشطة')
        ->assertSee('أصناف منخفضة المخزون')
        ->assertSee('المنتجات المفعلة بالمتجر')
        ->assertSee('الشحنات الجارية')
        ->assertSee('العملاء المسجلون');

    $this->post('/locale/en')->assertRedirect();
    $this->get('/admin')
        ->assertOk()
        ->assertSee('Sales & Fulfillment');

    Livewire::test(DukkanStackStatsOverview::class)
        ->assertSee('Total Revenue')
        ->assertSee('2,000.00 EGP')
        ->assertSee('1,000.00 EGP')
        ->assertSee('Active Orders')
        ->assertSee('Low-Stock SKUs')
        ->assertSee('Active Catalog Products')
        ->assertSee('Active Shipments')
        ->assertSee('Registered Customers');
});

test('renders executive charts, LatestOrdersWidget with batch payment gateways, and LowStockAlertsWidget with 1-click restock', function (): void {
    $this->seed(DukkanStackDemoSeeder::class);

    $admin = User::query()->where('email', 'admin@dukkanstack.test')->sole();
    $this->actingAs($admin);

    // 1. Full /admin dashboard renders cleanly in Arabic (default) without N+1 lazy loading violations
    $this->get('/admin')->assertOk();

    // 2. Revenue & Orders trend chart supports timeframe filter switching (7 -> 30 days)
    Livewire::test(RevenueOrdersChartWidget::class)
        ->assertSee('اتجاه الإيرادات وحجم الطلبات اليومي')
        ->set('filter', '30')
        ->assertOk();

    // 3. Order lifecycle breakdown doughnut chart renders localized status distribution
    Livewire::test(OrdersByStatusChartWidget::class)
        ->assertSee('توزيع دورة حياة الطلبات')
        ->assertOk();

    // 4. LatestOrdersWidget renders latest seeded orders + batch-resolved FAWATERAK gateway badges
    $demoOrder = Order::query()->where('order_number', 'ORD-2026-DEMO0003')->sole();

    Livewire::test(LatestOrdersWidget::class)
        ->assertSee('أحدث الطلبات الواردة')
        ->assertCanSeeTableRecords([$demoOrder])
        ->assertSee('FAWATERAK');

    // 5. LowStockAlertsWidget lists out-of-stock & low-stock SKUs, excludes healthy SKUs, and restocks via InventoryContract
    $depletedStock = StockItem::query()->where('sku', 'FASH-SMT-46-BLK')->sole();
    $healthyStock = StockItem::query()->where('sku', 'ELEC-ANC-BLK')->sole();

    Livewire::test(LowStockAlertsWidget::class)
        ->assertSee('تنبيهات الأصناف المنخفضة والنافدة')
        ->assertCanSeeTableRecords([$depletedStock])
        ->assertCanNotSeeTableRecords([$healthyStock])
        ->callAction(TestAction::make('restock')->table($depletedStock), data: [
            'quantity' => 15,
            'reference_id' => 'DASH-PO-2026',
            'notes' => 'Replenished directly from executive dashboard',
        ])
        ->assertHasNoActionErrors();

    expect($depletedStock->fresh()?->available_quantity)->toBe(15);

    // 6. Switch to English and verify dashboard widgets render cleanly in English too
    $this->post('/locale/en')->assertRedirect();

    Livewire::test(RevenueOrdersChartWidget::class)
        ->assertSee('Revenue & Order Volume Trend');

    Livewire::test(OrdersByStatusChartWidget::class)
        ->assertSee('Order Lifecycle Breakdown');

    Livewire::test(LatestOrdersWidget::class)
        ->assertSee('Latest Incoming Orders');

    Livewire::test(LowStockAlertsWidget::class)
        ->assertSee('Low & Out-of-Stock Alerts');
});
