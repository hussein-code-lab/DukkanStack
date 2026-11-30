# DukkanStack — High-Scale Modular Monolith E-Commerce Backend

# DukkanStack

[![DukkanStack CI](https://github.com/hussein-code-lab/DukkanStack/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/hussein-code-lab/DukkanStack/actions/workflows/ci.yml)
![PHP 8.4](https://img.shields.io/badge/PHP-8.4-777BB4?style=flat&logo=php&logoColor=white)
![Laravel 13](https://img.shields.io/badge/Laravel-13-FF2D20?style=flat&logo=laravel&logoColor=white)
![PHPStan Level 8](https://img.shields.io/badge/PHPStan-Level%208-2B3137?style=flat)
![Tests 157 Passing](https://img.shields.io/badge/Pest%20Tests-157%20Passing-10B981?style=flat)

**DukkanStack** is a production-grade, modular monolith e-commerce backend built on **PHP 8.4**, **Laravel 13**, **MySQL 8.4**, and **Redis**. It is engineered around strict module boundaries, SOLID principles, concurrency-safe row locking, integer minor-unit financial arithmetic, idempotent payment webhooks, and automated architecture tests.

---

## Tech Stack & Quality Gates

| Layer | Technology |
| :--- | :--- |
| **Runtime & Framework** | PHP 8.4 (`declare(strict_types=1);`), Laravel 13 |
| **Primary Data & Caching** | MySQL 8.4 (InnoDB row-level `FOR UPDATE` locking), Redis (Tag-based cache & queues) |
| **Static Analysis & Style** | Larastan / PHPStan **Level 8** (`0` errors), Laravel Pint (`declare_strict_types`) |
| **Testing & Architecture** | Pest 5 (Unit, Feature, E2E, Livewire, and automated `arch()` boundary suites) |
| **Web Storefront UI** | Blade + Tailwind CSS v4 + Alpine.js (`/` — Arabic-first RTL/LTR toggle, Cairo & Instrument Sans, DTO-driven) |
| **Admin Operations UI** | FilamentPHP v5 (`/admin` — localized `ar`/`en` Contract-driven operations console) |
| **API Specification** | Scramble OpenAPI 3.1 (`/docs/api` & `/docs/api.json`) |

---

## Modular Monolith Architecture

All domain logic lives under `src/Modules/<ModuleName>/` and `src/Shared/`, completely decoupled from framework delivery boilerplate.

### Strict Architectural Rules (Enforced Automatically by `ArchTest.php`)
1. **Zero Cross-Module Model Imports:** No module may ever import or query an Eloquent `Model` belonging to another module, and no cross-module foreign keys exist at the database level.
2. **Inter-Module Communication Only via Contracts & Events:**
   - **Synchronous reads/commands:** Public `Contracts/` interfaces returning immutable `readonly` **DTOs** (never Eloquent models).
   - **Asynchronous side effects:** `ShouldDispatchAfterCommit` **Domain Events** consumed by decoupled `ShouldQueue` listeners.
3. **Ultra-Thin Controllers:** Controllers only validate input via `FormRequest`, map to a `readonly` DTO, invoke a single `Action` or `Query`, and return a typed `JsonResource` (zero Eloquent/DB imports allowed in controllers).

```mermaid
flowchart TD
    Shared["Shared Kernel<br/>(Money Value Object)"]

    subgraph Modules["Domain Modules (src/Modules/*)"]
        Catalog["Catalog Module<br/>Categories, Products, Variants<br/>Redis Tag Cache + Query Objects"]
        Inventory["Inventory Module<br/>Stock Items & Audit Movements<br/>Pessimistic Locking (FOR UPDATE)"]
        Cart["Cart Module<br/>Guest & User Carts, Coupons<br/>4-Stage Pricing Pipeline"]
        Order["Order Module<br/>Checkout Orchestration<br/>OrderState Lifecycle Machine"]
        Payment["Payment Module<br/>COD & Fawaterak Strategies<br/>HMAC + Event-ID Idempotency"]
        Shipping["Shipping Module<br/>Bosta & Aramex Strategies<br/>Tracking & Fulfillment"]
    end

    Cart -->|"CatalogReadContract"| Catalog
    Cart -->|"InventoryContract"| Inventory
    Catalog -->|"InventoryContract"| Inventory
    Inventory -.->|"StockDepleted Event"| Catalog
    Order -->|"CartContract"| Cart
    Order -->|"InventoryContract"| Inventory
    Payment -->|"OrderContract"| Order
    Shipping -->|"OrderContract"| Order

    Catalog --> Shared
    Cart --> Shared
    Order --> Shared
    Payment --> Shared
```

### Directory Layout

```text
src/
├── Shared/
│   └── ValueObjects/
│       └── Money.php                   # Immutable minor-unit (piasters) financial VO
└── Modules/
    ├── Catalog/                        # Categories, Products, Variants, FilterProductsQuery, Redis cache
    ├── Inventory/                      # StockItem, StockMovement, Reserve/Release/Deduct/Restock Actions
    ├── Cart/                           # Carts, Coupons, 4-stage CartPricingPipeline
    ├── Order/                          # PlaceOrderAction, OrderState Pattern, Price Snapshots
    ├── Payment/                        # Gateway Strategies (COD, Fawaterak), Idempotent Webhooks
    ├── Shipping/                       # Carrier Strategies (Bosta, Aramex), CreateShipmentAction
    └── Identity/                       # Reserved identity boundary
```

---

## Applied Design Patterns

| Pattern | Purpose in DukkanStack | Implementation Path |
| :--- | :--- | :--- |
| **Value Object** | Eliminates IEEE-754 floating-point drift by storing minor units (`int` piasters + ISO-4217 currency) with overflow/underflow guards and half-up rounding. | `src/Shared/ValueObjects/Money.php` |
| **Pipeline Pattern** | Composable, single-responsibility cart calculation stages: `CalculateBaseSubtotal -> ApplyCouponDiscount -> CalculateVatTax -> AddShippingFee`. | `src/Modules/Cart/Pipelines/CartPricingPipeline.php` |
| **State Pattern** | Models `Pending`, `Paid`, `Processing`, `Shipped`, `Delivered`, and `Cancelled` transitions explicitly; blocks illegal transitions with `InvalidOrderStateTransitionException`. | `src/Modules/Order/States/OrderState.php` |
| **Strategy + Factory** | Pluggable payment gateways (`cod`, `fawaterak`) and shipping providers (`bosta`, `aramex`) resolved dynamically from container configuration. | `src/Modules/Payment/Strategies/*`<br/>`src/Modules/Shipping/Strategies/*` |
| **Query Object** | Encapsulates multi-criteria catalog filtering (`category_slug`, `min_price`, `max_price`, `search`, cross-module `in_stock`), eager loading, and Redis tag caching. | `src/Modules/Catalog/Queries/FilterProductsQuery.php` |
| **Observer & Queued Events** | Invalidates catalog cache on model mutations / `StockDepleted`, and dispatches `ShouldQueue` + `ShouldHandleEventsAfterCommit` notifications for orders, receipts, shipments, and low-stock alerts. | `src/Modules/*/Events/*`<br/>`src/Modules/*/Listeners/*` |

---

## Concurrency, Financial Safety & Idempotency Guarantees

```mermaid
sequenceDiagram
    participant Client
    participant Order as Order Module
    participant Cart as CartContract
    participant Inv as InventoryContract (DB Lock)
    participant Pay as Payment Webhook
    participant Ship as Shipping Module

    Client->>Order: POST /api/v1/orders (cart_id)
    Order->>Cart: getCartSummaryForCheckout() [FOR UPDATE]
    Order->>Inv: reserveStock(sku, qty) [Sorted by SKU, FOR UPDATE]
    Order->>Cart: consumeCoupon() + clearCart()
    Order-->>Client: 201 Created (Pending Order + Price Snapshots)

    Client->>Pay: POST /api/v1/payments/webhooks/fawaterak (X-Webhook-Signature)
    Pay->>Pay: Verify constant-time HMAC-SHA256 + Lock event_id
    Pay->>Order: markOrderAsPaid()
    Order->>Inv: deductStock(fromReservation: true) [FOR UPDATE]
    Pay-->>Client: 200 OK (Duplicate replays -> safe no-op)

    Client->>Ship: POST /api/v1/shipments (provider: bosta)
    Ship->>Order: transitionStatus(Processing -> Shipped)
    Ship-->>Client: 201 Created (BOSTA-EG-XXXX Tracking)
```

- **Race-Condition-Free Stock & Coupons:** Every stock mutation (`ReserveStockAction`, `ReleaseStockAction`, `DeductStockAction`, `RestockAction`) and coupon redemption (`ConsumeCouponAction`) runs inside `DB::transaction()` with pessimistic `lockForUpdate()` row locks.
- **Deadlock Prevention:** Multi-item checkouts and status transitions sort line items deterministically by `sku` before acquiring row locks, guaranteeing a consistent global lock order.
- **Dual-Layer Payment Idempotency:**
  - Client payment initiation supports `idempotency_key` (`Idempotency-Key` header or body field) to prevent duplicate payment sessions on network retries.
  - Incoming webhooks verify `X-Webhook-Signature` via constant-time `hash_equals()` HMAC-SHA256 and persist unique `event_id` records inside `payment_webhook_logs` under `lockForUpdate()`, guaranteeing duplicate webhook deliveries never double-deduct stock or re-fire domain events.
- **Transactional Event Consistency:** All domain events (`OrderPlaced`, `OrderPaid`, `OrderCancelled`, `PaymentSucceeded`, `PaymentFailed`, `ShipmentDispatched`, `LowStockReached`, `StockDepleted`) implement `ShouldDispatchAfterCommit`, ensuring rolled-back transactions never leak side effects.
- **Zero N+1 Guarantee:** `Model::preventLazyLoading(! app()->isProduction())` is enabled globally, and cross-module reads (`getVariantsBySkus()`, `getStockStatuses()`) operate in bounded batch queries.

---

## Customer Web Storefront (`/`)

DukkanStack ships a responsive, minimalist **Blade + Tailwind CSS v4 + Alpine.js** storefront in `app/Http/Controllers/Storefront/` and `resources/views/storefront/`:
- **Zero Model Leakage:** Enforced by `ArchTest.php` (`App\Http\Controllers\Storefront` never imports Eloquent `Models`, `DB`, or internal module `Actions`—consuming exclusively `FilterProductsQuery`, `GetProductBySlugQuery`, and Public Contracts).
- **Arabic-First RTL & Bilingual Switcher (`POST /locale/{locale}`):** Defaults to `'ar'` (`dir="rtl"`, Google Font **Cairo**, `ج.م` via `Money::formatLocalized()`) with instant session-persisted switching to `'en'` (`dir="ltr"`, **Instrument Sans**, `EGP`) synchronized across both `/` and `/admin`.
- **Interactive Features:**
  - `/` & `/products`: Editorial home showcase + sidebar filtering by department, EGP price bounds, keyword/SKU search, product imagery with graceful Alpine fallback, and live `in_stock` toggle.
  - `/products/{slug}`: Instant **Alpine.js** variant switcher dynamically updating SKU, formatted `Money` price, attribute pills, and stock count without page reloads.
  - `/cart` & Slide-Over Bag Drawer: RTL/LTR-aware session-persisted guest/user cart with free-shipping progress bar, coupon redemption (`WELCOME10`, `SAVE50`), and full 4-stage Pricing Pipeline breakdown.
  - `/checkout` & `/orders/{id}`: Validated Egyptian address checkout (`cod` or `fawaterak`), visual **Order State Machine** timeline, 1-click **"Complete Demo Payment"** button executing a real HMAC-SHA256 signed Fawaterak webhook, and state-validated order cancellation.
  - `/login`, `/register`, `/account`, & `/account/orders`: Zero-model-leakage Customer Authentication (`IdentityContract`) with atomic guest-to-customer cart merging, profile + default Egyptian address pre-fill, and paginated **My Orders** history.
- **Demo Storefront Customer Login (after `php artisan db:seed`):** `customer@dukkanstack.test` / `password`

---

## Admin Operations Panel (`/admin`)

DukkanStack includes a **FilamentPHP v5** Admin Operations Panel mounted at `/admin` inside `app/Filament/`, strictly decoupled from domain internals:
- **Zero Direct State/Stock Mutations:** Enforced by `ArchTest.php` (`App\Filament` is forbidden from importing internal module `Actions` namespaces). All stock replenishments, order transitions, cancellations, and shipment dispatches execute exclusively through `InventoryContract`, `OrderContract`, and `ShippingContract`.
- **Navigation Groups:**
  - **Catalog:** `CategoryResource` and `ProductResource` (+ `VariantsRelationManager` converting decimal EGP inputs cleanly to/from integer piasters while preserving Redis `CatalogCacheObserver` invalidation).
  - **Inventory:** `StockItemResource` (+ read-only `StockMovementsRelationManager` audit log and transactional **"Restock Inventory"** modal action).
  - **Sales & Fulfillment:** `OrderResource` (+ read-only `OrderItemsRelationManager` and state-machine-gated **"Mark Processing"**, **"Dispatch Shipment"** via Bosta/Aramex, **"Mark Delivered"**, and **"Cancel Order"** actions).
- **Executive Dashboard Widgets (`app/Filament/Widgets/`):**
  - `DukkanStackStatsOverview`: 6-card (3x2) KPI grid powered by `AdminDashboardAnalytics` (`Confirmed Revenue` + AOV, `Active & Total Orders`, `Low/Out-of-Stock SKUs`, `Active Catalog Size`, `Active Shipments` across Bosta/Aramex, and `Registered Customers`).
  - `RevenueOrdersChartWidget` & `OrdersByStatusChartWidget`: Interactive 7/14/30-day revenue & volume trend chart (`#0F3D3E` / `#C2410C`) and 6-state `OrderState` distribution doughnut chart.
  - `LatestOrdersWidget` & `LowStockAlertsWidget`: Latest 5 orders with batch-resolved payment gateways (`PaymentContract::getLatestByOrderIds()`) and a 1-click warehouse restock modal (`InventoryContract::restockStock()`).
- **Demo Admin Login (after `php artisan db:seed`):** `admin@dukkanstack.test` / `password`

---

## API v1 Reference

Interactive OpenAPI 3.1 documentation is available automatically once the app is running:
- **Interactive UI:** `GET /docs/api`
- **OpenAPI 3.1 JSON Spec:** `GET /docs/api.json`

| Method | Endpoint | Module | Description |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/v1/products` | `Catalog` | Filter paginated products (`category_slug`, `min_price`, `max_price`, `search`, `in_stock`) |
| `GET` | `/api/v1/products/{slug}` | `Catalog` | Fetch single active product with variants, formatted `Money` prices, and stock |
| `GET` | `/api/v1/cart` | `Cart` | Retrieve calculated cart summary (`X-Cart-Token` or authenticated user) |
| `POST` | `/api/v1/cart/items` | `Cart` | Add/increment SKU in cart (validates catalog active state & available stock) |
| `PATCH` | `/api/v1/cart/items/{sku}` | `Cart` | Update cart item quantity |
| `DELETE` | `/api/v1/cart/items/{sku}` | `Cart` | Remove SKU from cart |
| `POST` | `/api/v1/cart/coupon` | `Cart` | Validate and apply percentage or fixed coupon (`WELCOME10`, `SAVE50`) |
| `POST` | `/api/v1/orders` | `Order` | Atomic checkout: reserve stock, snapshot prices, consume coupon, clear cart |
| `GET` | `/api/v1/orders/{id}` | `Order` | Inspect order status, line-item price snapshots, and timestamps |
| `POST` | `/api/v1/orders/{id}/cancel` | `Order` | Cancel eligible order and release/restock inventory automatically |
| `POST` | `/api/v1/payments/initiate` | `Payment` | Initiate `cod` or `fawaterak` payment with optional `idempotency_key` |
| `POST` | `/api/v1/payments/webhooks/{gateway}` | `Payment` | Process HMAC-signed gateway webhook idempotently (`X-Webhook-Signature`) |
| `POST` | `/api/v1/shipments` | `Shipping` | Generate `bosta` or `aramex` shipment tracking and transition order to `Shipped` |

---

## Local Setup & Verification Commands

```bash
# 1. Install dependencies, configure environment, and run modular migrations
composer install
cp -n .env.example .env
php artisan key:generate
php artisan migrate

# 2. Seed realistic demo categories, multi-variant products, stock levels, and coupons (idempotent)
php artisan db:seed

# 3. Start local server & visit http://localhost:8000/docs/api
php artisan serve
```

### Quality & Verification Suite

```bash
# Run Laravel Pint code style & strict_types check
composer lint

# Run Larastan / PHPStan Level 8 static analysis
composer analyse

# Run full Pest test suite (Unit, Feature, Architecture & E2E)
php artisan test --compact
```
