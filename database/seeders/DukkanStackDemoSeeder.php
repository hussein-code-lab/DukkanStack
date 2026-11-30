<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use DukkanStack\Modules\Cart\Enums\CouponType;
use DukkanStack\Modules\Cart\Models\Coupon;
use DukkanStack\Modules\Catalog\Models\Category;
use DukkanStack\Modules\Catalog\Models\Product;
use DukkanStack\Modules\Catalog\Models\ProductVariant;
use DukkanStack\Modules\Catalog\Support\CatalogCacheManager;
use DukkanStack\Modules\Inventory\Enums\StockMovementType;
use DukkanStack\Modules\Inventory\Models\StockItem;
use DukkanStack\Modules\Order\Enums\OrderStatus;
use DukkanStack\Modules\Order\Models\Order;
use DukkanStack\Modules\Order\Models\OrderItem;
use DukkanStack\Modules\Payment\Enums\PaymentStatus;
use DukkanStack\Modules\Payment\Models\Payment;
use DukkanStack\Modules\Shipping\Enums\ShipmentStatus;
use DukkanStack\Modules\Shipping\Models\Shipment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class DukkanStackDemoSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@dukkanstack.test'],
            [
                'name' => 'مدير عمليات دكان ستاك (Admin)',
                'password' => Hash::make('password'),
                'is_admin' => true,
            ],
        );

        $demoCustomer = User::query()->updateOrCreate(
            ['email' => 'customer@dukkanstack.test'],
            [
                'name' => 'أحمد محمود — Demo Customer',
                'phone' => '+201012345001',
                'password' => Hash::make('password'),
                'is_admin' => false,
                'default_shipping_address' => [
                    'line1' => '90 شارع التسعين الشمالي، التجمع الخامس',
                    'line2' => 'فيلا 12',
                    'city' => 'القاهرة الجديدة',
                    'governorate' => 'القاهرة',
                    'postal_code' => '11835',
                    'country' => 'EG',
                ],
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'demo@dukkanstack.com'],
            [
                'name' => 'عميل تجريبي ثانوي',
                'password' => Hash::make('password'),
                'is_admin' => false,
            ],
        );

        // 1. Categories (Arabic-First Bilingual Hierarchy)
        $electronics = Category::query()->updateOrCreate(
            ['slug' => 'electronics'],
            ['name' => 'الإلكترونيات', 'parent_id' => null],
        );
        $smartphones = Category::query()->updateOrCreate(
            ['slug' => 'smartphones'],
            ['name' => 'هواتف ذكية', 'parent_id' => $electronics->id],
        );
        $audio = Category::query()->updateOrCreate(
            ['slug' => 'audio'],
            ['name' => 'صوتيات وسماعات', 'parent_id' => $electronics->id],
        );

        $fashion = Category::query()->updateOrCreate(
            ['slug' => 'fashion'],
            ['name' => 'الأزياء والإكسسوارات', 'parent_id' => null],
        );
        $footwear = Category::query()->updateOrCreate(
            ['slug' => 'footwear'],
            ['name' => 'أحذية رياضية', 'parent_id' => $fashion->id],
        );
        $watches = Category::query()->updateOrCreate(
            ['slug' => 'watches'],
            ['name' => 'ساعات ذكية وكلاسيكية', 'parent_id' => $fashion->id],
        );

        $home = Category::query()->updateOrCreate(
            ['slug' => 'home'],
            ['name' => 'المنزل الذكي', 'parent_id' => null],
        );
        $kitchen = Category::query()->updateOrCreate(
            ['slug' => 'kitchen-appliances'],
            ['name' => 'أجهزة المطبخ', 'parent_id' => $home->id],
        );

        // 2. 10 Rich Products with Unsplash Imagery, Multi-Variants & Varied Stock (In-Stock, Low-Stock & Out-of-Stock)
        $catalogData = [
            [
                'category_id' => $smartphones->id,
                'slug' => 'nilephone-pro-max',
                'name' => 'هاتف نايل فون 16 برو ماكس — NilePhone 16 Pro Max',
                'description' => 'هاتف رائد بشبكة الجيل الخامس 5G وشاشة OLED بتردد 120Hz ونظام كاميرات احترافي ثلاثي العدسات مع بطارية تدوم طوال اليوم.',
                'image_url' => 'https://images.unsplash.com/photo-1695048133142-1a20484d2569?auto=format&fit=crop&w=900&q=80',
                'variants' => [
                    [
                        'sku' => 'ELEC-NP16-256-BLK',
                        'name' => '256 جيجابايت — أسود أوبسيديان',
                        'price_amount' => 4299900, // 42,999.00 EGP
                        'attributes' => ['السعة' => '256GB', 'اللون' => 'أسود أوبسيديان'],
                        'available_quantity' => 25,
                        'low_stock_threshold' => 5,
                    ],
                    [
                        'sku' => 'ELEC-NP16-512-GLD',
                        'name' => '512 جيجابايت — ذهبي صحراوي',
                        'price_amount' => 4899900, // 48,999.00 EGP
                        'attributes' => ['السعة' => '512GB', 'اللون' => 'ذهبي صحراوي'],
                        'available_quantity' => 3, // Low-stock item (<= threshold 5)
                        'low_stock_threshold' => 5,
                    ],
                ],
            ],
            [
                'category_id' => $smartphones->id,
                'slug' => 'luxor-fold-5g',
                'name' => 'هاتف الأقصر فولد القابل للطي — Luxor Fold 5G',
                'description' => 'شاشة داخلية فائقة النحافة مقاس 7.9 بوصة للإنتاجية المتعددة وتصميم مفصلي مقاوم للغبار والماء.',
                'image_url' => 'https://images.unsplash.com/photo-1610945415295-d9bbf067e59c?auto=format&fit=crop&w=900&q=80',
                'variants' => [
                    [
                        'sku' => 'ELEC-LXF-512-SLV',
                        'name' => '512 جيجابايت — فضي تيتانيوم',
                        'price_amount' => 5649900, // 56,499.00 EGP
                        'attributes' => ['السعة' => '512GB', 'اللون' => 'فضي تيتانيوم'],
                        'available_quantity' => 9,
                        'low_stock_threshold' => 3,
                    ],
                    [
                        'sku' => 'ELEC-LXF-1TB-EMR',
                        'name' => '1 تيرابايت — أخضر زمردي',
                        'price_amount' => 6299900, // 62,999.00 EGP
                        'attributes' => ['السعة' => '1TB', 'اللون' => 'أخضر زمردي'],
                        'available_quantity' => 0, // Out-of-stock variant
                        'low_stock_threshold' => 3,
                    ],
                ],
            ],
            [
                'category_id' => $audio->id,
                'slug' => 'cairo-anc-wireless-headphones',
                'name' => 'سماعات كايرو ستوديو العازلة للضوضاء — Cairo Studio ANC Headphones',
                'description' => 'سماعات بلوتوث محيطية فوق الأذن مع عزل ذكي للضوضاء النشطة وبطارية تدوم حتى 40 ساعة متواصلة.',
                'image_url' => 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?auto=format&fit=crop&w=900&q=80',
                'variants' => [
                    [
                        'sku' => 'ELEC-ANC-BLK',
                        'name' => 'أسود مطفي — Matte Black',
                        'price_amount' => 649900, // 6,499.00 EGP
                        'attributes' => ['اللون' => 'أسود مطفي'],
                        'available_quantity' => 40,
                        'low_stock_threshold' => 5,
                    ],
                    [
                        'sku' => 'ELEC-ANC-SND',
                        'name' => 'رملي صحراوي — Sahara Sand',
                        'price_amount' => 649900,
                        'attributes' => ['اللون' => 'رملي صحراوي'],
                        'available_quantity' => 18,
                        'low_stock_threshold' => 5,
                    ],
                ],
            ],
            [
                'category_id' => $audio->id,
                'slug' => 'alexandria-hi-fi-earbuds',
                'name' => 'سماعات الإسكندرية اللاسلكية برو — Alexandria Hi-Fi Earbuds',
                'description' => 'سماعات أذن لاسلكية بصوت نقي عالي الدقة ومقاومة للتعرق بمعيار IPX5 مع علبة شحن لاسلكي سريع.',
                'image_url' => 'https://images.unsplash.com/photo-1590658268037-6bf12165a8df?auto=format&fit=crop&w=900&q=80',
                'variants' => [
                    [
                        'sku' => 'ELEC-EAR-WHT',
                        'name' => 'أبيض لؤلؤي',
                        'price_amount' => 329900, // 3,299.00 EGP
                        'attributes' => ['اللون' => 'أبيض لؤلؤي'],
                        'available_quantity' => 35,
                        'low_stock_threshold' => 5,
                    ],
                    [
                        'sku' => 'ELEC-EAR-GRPH',
                        'name' => 'رمادي جرافيت',
                        'price_amount' => 329900,
                        'attributes' => ['اللون' => 'رمادي جرافيت'],
                        'available_quantity' => 4, // Low-stock variant
                        'low_stock_threshold' => 5,
                    ],
                ],
            ],
            [
                'category_id' => $footwear->id,
                'slug' => 'delta-runner-knit-sneakers',
                'name' => 'حذاء دلتا رانر الرياضي — Delta Runner Knit Sneakers',
                'description' => 'حذاء جري يومي بنسيج مسامي خفيف الوزن ونعل مبطن يمتص الصدمات لراحة فائقة طوال اليوم.',
                'image_url' => 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?auto=format&fit=crop&w=900&q=80',
                'variants' => [
                    [
                        'sku' => 'FASH-SNK-42-NVY',
                        'name' => 'مقاس 42 — كحلي',
                        'price_amount' => 189900, // 1,899.00 EGP
                        'attributes' => ['المقاس' => '42', 'اللون' => 'كحلي'],
                        'available_quantity' => 30,
                        'low_stock_threshold' => 5,
                    ],
                    [
                        'sku' => 'FASH-SNK-44-NVY',
                        'name' => 'مقاس 44 — كحلي',
                        'price_amount' => 189900,
                        'attributes' => ['المقاس' => '44', 'اللون' => 'كحلي'],
                        'available_quantity' => 22,
                        'low_stock_threshold' => 5,
                    ],
                    [
                        'sku' => 'FASH-SNK-43-CRM',
                        'name' => 'مقاس 43 — كريمي صحراوي',
                        'price_amount' => 194900,
                        'attributes' => ['المقاس' => '43', 'اللون' => 'كريمي'],
                        'available_quantity' => 0, // Out-of-stock size
                        'low_stock_threshold' => 5,
                    ],
                ],
            ],
            [
                'category_id' => $footwear->id,
                'slug' => 'zamalek-suede-court-trainers',
                'name' => 'حذاء الزمالك الكلاسيكي شامواه — Zamalek Suede Trainers',
                'description' => 'تصميم عصري مستوحى من ملاعب التنس الكلاسيكية بجلد شامواه فاخر ونعل مطاطي متين.',
                'image_url' => 'https://images.unsplash.com/photo-1525966222134-fcfa99b8ae77?auto=format&fit=crop&w=900&q=80',
                'variants' => [
                    [
                        'sku' => 'FASH-ZMK-41-OLV',
                        'name' => 'مقاس 41 — زيتوني',
                        'price_amount' => 239900, // 2,399.00 EGP
                        'attributes' => ['المقاس' => '41', 'اللون' => 'زيتوني'],
                        'available_quantity' => 14,
                        'low_stock_threshold' => 4,
                    ],
                    [
                        'sku' => 'FASH-ZMK-43-TAN',
                        'name' => 'مقاس 43 — جملي',
                        'price_amount' => 239900,
                        'attributes' => ['المقاس' => '43', 'اللون' => 'جملي'],
                        'available_quantity' => 8,
                        'low_stock_threshold' => 4,
                    ],
                ],
            ],
            [
                'category_id' => $watches->id,
                'slug' => 'heliopolis-chrono-titanium-watch',
                'name' => 'ساعة هليوبوليس كرونوغراف تيتانيوم — Heliopolis Chrono Watch',
                'description' => 'ساعة عقارب كرونوغراف بزجاج ياقوتي مقاوم للخدش وهيكل تيتانيوم خفيف مقاوم للماء حتى 100 متر.',
                'image_url' => 'https://images.unsplash.com/photo-1523275335684-37898b6baf30?auto=format&fit=crop&w=900&q=80',
                'variants' => [
                    [
                        'sku' => 'FASH-WTC-42-SLV',
                        'name' => '42 مم — سوار معدن فضي',
                        'price_amount' => 549900, // 5,499.00 EGP
                        'attributes' => ['القطر' => '42mm', 'السوار' => 'تيتانيوم فضي'],
                        'available_quantity' => 11,
                        'low_stock_threshold' => 3,
                    ],
                    [
                        'sku' => 'FASH-WTC-42-BRN',
                        'name' => '42 مم — جلد طبيعي بني',
                        'price_amount' => 519900, // 5,199.00 EGP
                        'attributes' => ['القطر' => '42mm', 'السوار' => 'جلد بني'],
                        'available_quantity' => 2, // Low-stock variant
                        'low_stock_threshold' => 3,
                    ],
                ],
            ],
            [
                'category_id' => $watches->id,
                'slug' => 'sinai-amoled-smartwatch',
                'name' => 'ساعة سيناء الذكية الرياضية GPS — Sinai AMOLED Smartwatch',
                'description' => 'ساعة رياضية بشاشة AMOLED ساطعة ونظام تحديد مواقع مزدوج التردد ومتابعة مستمرة لمعدل نبض القلب.',
                'image_url' => 'https://images.unsplash.com/photo-1579586337278-3befd40fd17a?auto=format&fit=crop&w=900&q=80',
                'variants' => [
                    [
                        'sku' => 'FASH-SMT-46-BLK',
                        'name' => '46 مم — أسود بركاني',
                        'price_amount' => 419900, // 4,199.00 EGP
                        'attributes' => ['القطر' => '46mm', 'اللون' => 'أسود بركاني'],
                        'available_quantity' => 0, // Sold-out product to showcase Sold Out badge
                        'low_stock_threshold' => 5,
                    ],
                ],
            ],
            [
                'category_id' => $kitchen->id,
                'slug' => 'barista-espresso-station',
                'name' => 'ماكينة إسبريسو باريستا برو 15 بار — Barista Pro 15-Bar Espresso Station',
                'description' => 'ماكينة قهوة وإسبريسو احترافية من الستانلس ستيل مع مطحنة حبوب مخروطية مدمجة وعصا تبخير الحليب.',
                'image_url' => 'https://images.unsplash.com/photo-1517668808822-9ebb02f2a0e6?auto=format&fit=crop&w=900&q=80',
                'variants' => [
                    [
                        'sku' => 'HOME-ESP-SS',
                        'name' => 'ستانلس ستيل مصقول',
                        'price_amount' => 1249900, // 12,499.00 EGP
                        'attributes' => ['الخامة' => 'ستانلس ستيل', 'الجهد' => '220V'],
                        'available_quantity' => 12,
                        'low_stock_threshold' => 4,
                    ],
                ],
            ],
            [
                'category_id' => $kitchen->id,
                'slug' => 'maadi-smart-air-fryer-xxl',
                'name' => 'قلاية المعادي الهوائية الذكية XXL — Maadi Smart Air Fryer 7L',
                'description' => 'قلاية هوائية رقمية بسعة عائلية 7 لتر مع 10 برامج طهي مسبقة وتوزيع حراري ثلاثي الأبعاد بدون زيت.',
                'image_url' => 'https://images.unsplash.com/photo-1585515320310-259814833e62?auto=format&fit=crop&w=900&q=80',
                'variants' => [
                    [
                        'sku' => 'HOME-AFR-7L-BLK',
                        'name' => 'سعة 7 لتر — أسود ديجيتال',
                        'price_amount' => 479900, // 4,799.00 EGP
                        'attributes' => ['السعة' => '7 لتر', 'اللون' => 'أسود'],
                        'available_quantity' => 19,
                        'low_stock_threshold' => 4,
                    ],
                ],
            ],
        ];

        foreach ($catalogData as $productSpec) {
            $product = Product::query()->updateOrCreate(
                ['slug' => $productSpec['slug']],
                [
                    'category_id' => $productSpec['category_id'],
                    'name' => $productSpec['name'],
                    'description' => $productSpec['description'],
                    'image_url' => $productSpec['image_url'],
                    'is_active' => true,
                ],
            );

            foreach ($productSpec['variants'] as $variantSpec) {
                ProductVariant::query()->updateOrCreate(
                    ['sku' => $variantSpec['sku']],
                    [
                        'product_id' => $product->id,
                        'name' => $variantSpec['name'],
                        'price_amount' => $variantSpec['price_amount'],
                        'currency' => 'EGP',
                        'attributes' => $variantSpec['attributes'],
                    ],
                );

                $stockItem = StockItem::query()->updateOrCreate(
                    ['sku' => $variantSpec['sku']],
                    [
                        'available_quantity' => $variantSpec['available_quantity'],
                        'reserved_quantity' => 0,
                        'low_stock_threshold' => $variantSpec['low_stock_threshold'],
                    ],
                );

                if ($variantSpec['available_quantity'] > 0 && ! $stockItem->movements()->exists()) {
                    $stockItem->movements()->create([
                        'type' => StockMovementType::Restock,
                        'quantity' => $variantSpec['available_quantity'],
                        'reference_type' => 'seeder',
                        'reference_id' => 'DEMO-INIT',
                        'notes' => 'الرصيد الافتتاحي للمستودع التجريبي',
                    ]);
                }
            }
        }

        // 3. Active Promotional Coupons
        Coupon::query()->updateOrCreate(
            ['code' => 'WELCOME10'],
            [
                'type' => CouponType::Percentage,
                'value' => 1000, // 10.00%
                'min_order_amount' => 20000, // 200.00 EGP
                'max_uses' => 1000,
                'used_count' => 0,
                'expires_at' => Carbon::now()->addYear(),
                'is_active' => true,
            ],
        );

        Coupon::query()->updateOrCreate(
            ['code' => 'SAVE50'],
            [
                'type' => CouponType::Fixed,
                'value' => 5000, // 50.00 EGP
                'min_order_amount' => 30000, // 300.00 EGP
                'max_uses' => 500,
                'used_count' => 0,
                'expires_at' => Carbon::now()->addYear(),
                'is_active' => true,
            ],
        );

        // 4. Sample Historical Orders (Pending, Paid, Shipped) for Live Admin KPIs & Customer Account Demo
        $this->seedHistoricalOrders($demoCustomer->id);

        app(CatalogCacheManager::class)->flush();
    }

    private function seedHistoricalOrders(int $demoCustomerId): void
    {
        $now = Carbon::now();

        // Sample 1: Pending Order awaiting Fawaterak online payment (owned by customer@dukkanstack.test)
        $pendingOrder = Order::query()->updateOrCreate(
            ['order_number' => 'ORD-2026-DEMO0001'],
            [
                'user_id' => $demoCustomerId,
                'customer_email' => 'customer@dukkanstack.test',
                'customer_phone' => '+201012345001',
                'shipping_address' => [
                    'recipient_name' => 'أحمد محمود',
                    'line1' => '14 شارع مصدق، الدقي',
                    'line2' => 'الدور الثالث، شقة 6',
                    'city' => 'الدقي',
                    'governorate' => 'الجيزة',
                    'postal_code' => '12611',
                    'country' => 'EG',
                ],
                'status' => OrderStatus::Pending,
                'subtotal_amount' => 479900,
                'discount_amount' => 0,
                'tax_amount' => 67186,
                'shipping_fee_amount' => 0,
                'total_amount' => 547086,
                'currency' => 'EGP',
            ],
        );

        OrderItem::query()->updateOrCreate(
            ['order_id' => $pendingOrder->id, 'sku' => 'HOME-AFR-7L-BLK'],
            [
                'product_name' => 'قلاية المعادي الهوائية الذكية XXL — Maadi Smart Air Fryer 7L',
                'variant_name' => 'سعة 7 لتر — أسود ديجيتال',
                'unit_price_amount' => 479900,
                'quantity' => 1,
                'total_price_amount' => 479900,
                'currency' => 'EGP',
            ],
        );

        Payment::query()->updateOrCreate(
            ['idempotency_key' => 'seed-pay-demo-0001'],
            [
                'order_id' => $pendingOrder->id,
                'order_number' => $pendingOrder->order_number,
                'gateway' => 'fawaterak',
                'status' => PaymentStatus::Pending,
                'amount' => $pendingOrder->total_amount,
                'currency' => 'EGP',
                'provider_reference' => 'FAW-DEMO-0001',
                'metadata' => ['checkout_mode' => 'demo_seed'],
            ],
        );

        // Sample 2: Paid Order ready for fulfillment (owned by customer@dukkanstack.test)
        $paidOrder = Order::query()->updateOrCreate(
            ['order_number' => 'ORD-2026-DEMO0002'],
            [
                'user_id' => $demoCustomerId,
                'customer_email' => 'customer@dukkanstack.test',
                'customer_phone' => '+201122334455',
                'shipping_address' => [
                    'recipient_name' => 'سلمى حسن',
                    'line1' => '28 شارع فؤاد، محطة الرمل',
                    'line2' => 'شقة 10',
                    'city' => 'محطة الرمل',
                    'governorate' => 'الإسكندرية',
                    'postal_code' => '21519',
                    'country' => 'EG',
                ],
                'status' => OrderStatus::Paid,
                'subtotal_amount' => 239900,
                'discount_amount' => 5000,
                'tax_amount' => 32886,
                'shipping_fee_amount' => 0,
                'total_amount' => 267786,
                'currency' => 'EGP',
                'coupon_code' => 'SAVE50',
                'payment_reference' => 'FAW-DEMO-0002',
                'paid_at' => $now->copy()->subHours(6),
            ],
        );

        OrderItem::query()->updateOrCreate(
            ['order_id' => $paidOrder->id, 'sku' => 'FASH-ZMK-41-OLV'],
            [
                'product_name' => 'حذاء الزمالك الكلاسيكي شامواه — Zamalek Suede Trainers',
                'variant_name' => 'مقاس 41 — زيتوني',
                'unit_price_amount' => 239900,
                'quantity' => 1,
                'total_price_amount' => 239900,
                'currency' => 'EGP',
            ],
        );

        Payment::query()->updateOrCreate(
            ['idempotency_key' => 'seed-pay-demo-0002'],
            [
                'order_id' => $paidOrder->id,
                'order_number' => $paidOrder->order_number,
                'gateway' => 'fawaterak',
                'status' => PaymentStatus::Paid,
                'amount' => $paidOrder->total_amount,
                'currency' => 'EGP',
                'provider_reference' => 'FAW-DEMO-0002',
                'metadata' => ['checkout_mode' => 'demo_seed'],
                'paid_at' => $now->copy()->subHours(6),
            ],
        );

        // Sample 3: Shipped Order with Bosta Tracking Number (owned by customer@dukkanstack.test)
        $shippedOrder = Order::query()->updateOrCreate(
            ['order_number' => 'ORD-2026-DEMO0003'],
            [
                'user_id' => $demoCustomerId,
                'customer_email' => 'customer@dukkanstack.test',
                'customer_phone' => '+201012345001',
                'shipping_address' => [
                    'recipient_name' => 'أحمد محمود',
                    'line1' => '90 شارع التسعين الشمالي، التجمع الخامس',
                    'line2' => 'فيلا 12',
                    'city' => 'القاهرة الجديدة',
                    'governorate' => 'القاهرة',
                    'postal_code' => '11835',
                    'country' => 'EG',
                ],
                'status' => OrderStatus::Shipped,
                'subtotal_amount' => 549900,
                'discount_amount' => 0,
                'tax_amount' => 76986,
                'shipping_fee_amount' => 0,
                'total_amount' => 626886,
                'currency' => 'EGP',
                'payment_reference' => 'FAW-DEMO-0003',
                'paid_at' => $now->copy()->subDays(2),
                'shipped_at' => $now->copy()->subDay(),
            ],
        );

        OrderItem::query()->updateOrCreate(
            ['order_id' => $shippedOrder->id, 'sku' => 'FASH-WTC-42-SLV'],
            [
                'product_name' => 'ساعة هليوبوليس كرونوغراف تيتانيوم — Heliopolis Chrono Watch',
                'variant_name' => '42 مم — سوار معدن فضي',
                'unit_price_amount' => 549900,
                'quantity' => 1,
                'total_price_amount' => 549900,
                'currency' => 'EGP',
            ],
        );

        Payment::query()->updateOrCreate(
            ['idempotency_key' => 'seed-pay-demo-0003'],
            [
                'order_id' => $shippedOrder->id,
                'order_number' => $shippedOrder->order_number,
                'gateway' => 'fawaterak',
                'status' => PaymentStatus::Paid,
                'amount' => $shippedOrder->total_amount,
                'currency' => 'EGP',
                'provider_reference' => 'FAW-DEMO-0003',
                'metadata' => ['checkout_mode' => 'demo_seed'],
                'paid_at' => $now->copy()->subDays(2),
            ],
        );

        Shipment::query()->updateOrCreate(
            ['order_id' => $shippedOrder->id],
            [
                'order_number' => $shippedOrder->order_number,
                'provider' => 'bosta',
                'tracking_number' => 'BOSTA-EG-DEMO0003',
                'status' => ShipmentStatus::InTransit,
                'recipient_address' => $shippedOrder->shippingAddressData(),
                'shipped_at' => $now->copy()->subDay(),
            ],
        );

        // Sample 4: Guest Shipped Order for unauthenticated 1-click Quick Order Lookup demo
        $guestOrder = Order::query()->updateOrCreate(
            ['order_number' => 'ORD-2026-GUEST0001'],
            [
                'user_id' => null,
                'customer_email' => 'guest.showcase@dukkanstack.com',
                'customer_phone' => '+201223344556',
                'shipping_address' => [
                    'recipient_name' => 'سلمى حسن',
                    'line1' => '28 شارع فؤاد، محطة الرمل',
                    'line2' => 'شقة 10',
                    'city' => 'محطة الرمل',
                    'governorate' => 'الإسكندرية',
                    'postal_code' => '21519',
                    'country' => 'EG',
                ],
                'status' => OrderStatus::Shipped,
                'subtotal_amount' => 329900,
                'discount_amount' => 0,
                'tax_amount' => 46186,
                'shipping_fee_amount' => 0,
                'total_amount' => 376086,
                'currency' => 'EGP',
                'payment_reference' => 'COD-GUEST-0001',
                'shipped_at' => $now->copy()->subHours(12),
            ],
        );

        OrderItem::query()->updateOrCreate(
            ['order_id' => $guestOrder->id, 'sku' => 'ELEC-EAR-WHT'],
            [
                'product_name' => 'سماعات الإسكندرية اللاسلكية برو — Alexandria Hi-Fi Earbuds',
                'variant_name' => 'أبيض لؤلؤي',
                'unit_price_amount' => 329900,
                'quantity' => 1,
                'total_price_amount' => 329900,
                'currency' => 'EGP',
            ],
        );

        Shipment::query()->updateOrCreate(
            ['order_id' => $guestOrder->id],
            [
                'order_number' => $guestOrder->order_number,
                'provider' => 'aramex',
                'tracking_number' => 'ARAMEX-EG-GUEST0001',
                'status' => ShipmentStatus::InTransit,
                'recipient_address' => $guestOrder->shippingAddressData(),
                'shipped_at' => $now->copy()->subHours(12),
            ],
        );
    }
}
