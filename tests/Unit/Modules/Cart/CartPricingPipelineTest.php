<?php

declare(strict_types=1);

use DukkanStack\Modules\Cart\DTOs\CouponSnapshotDTO;
use DukkanStack\Modules\Cart\Enums\CouponType;
use DukkanStack\Modules\Cart\Pipelines\CartItemPricingInput;
use DukkanStack\Modules\Cart\Pipelines\CartPricingConfig;
use DukkanStack\Modules\Cart\Pipelines\CartPricingPayload;
use DukkanStack\Modules\Cart\Pipelines\Stages\AddShippingFee;
use DukkanStack\Modules\Cart\Pipelines\Stages\ApplyCouponDiscount;
use DukkanStack\Modules\Cart\Pipelines\Stages\CalculateBaseSubtotal;
use DukkanStack\Modules\Cart\Pipelines\Stages\CalculateVatTax;
use DukkanStack\Modules\Catalog\DTOs\ProductVariantDTO;
use DukkanStack\Modules\Inventory\DTOs\StockStatusDTO;
use DukkanStack\Shared\ValueObjects\Money;

function makeVariantInput(
    string $sku,
    int $unitPriceMinor,
    int $quantity,
    bool $isActive = true,
    string $currency = 'EGP',
): CartItemPricingInput {
    return new CartItemPricingInput(
        sku: $sku,
        quantity: $quantity,
        variant: new ProductVariantDTO(
            id: 1,
            productId: 10,
            sku: $sku,
            productName: 'Test Product',
            productSlug: 'test-product',
            variantName: 'Default',
            price: new Money($unitPriceMinor, $currency),
            isProductActive: $isActive,
        ),
        stock: new StockStatusDTO(
            sku: $sku,
            availableQuantity: 20,
            reservedQuantity: 0,
            lowStockThreshold: 5,
        ),
    );
}

function runStages(CartPricingPayload $payload, CartPricingConfig $config = new CartPricingConfig): CartPricingPayload
{
    $stages = [
        new CalculateBaseSubtotal,
        new ApplyCouponDiscount,
        new CalculateVatTax($config),
        new AddShippingFee($config),
    ];

    $runner = array_reduce(
        array_reverse($stages),
        static fn (Closure $next, object $stage): Closure => static fn (CartPricingPayload $p): CartPricingPayload => $stage->handle($p, $next),
        static fn (CartPricingPayload $p): CartPricingPayload => $p,
    );

    return $runner($payload);
}

test('calculates base subtotal for active items and skips inactive or currency-mismatched variants', function (): void {
    $payload = new CartPricingPayload(
        cartId: 'cart-uuid-1',
        userId: null,
        guestToken: 'guest-1',
        currency: 'EGP',
        inputs: [
            makeVariantInput('SKU-ACTIVE-1', 20000, 2), // 400.00 EGP
            makeVariantInput('SKU-INACTIVE', 99999, 1, isActive: false),
            makeVariantInput('SKU-USD', 10000, 1, isActive: true, currency: 'USD'),
        ],
    );

    $summary = runStages($payload)->toSummaryDTO();

    expect($summary->items)->toHaveCount(1)
        ->and($summary->totalQuantity)->toBe(2)
        ->and($summary->subtotal->amount)->toBe(40000)
        ->and($summary->discount->amount)->toBe(0)
        ->and($summary->tax->amount)->toBe(5600) // 14% of 40000
        ->and($summary->shippingFee->amount)->toBe(5000) // below 1000.00 EGP threshold
        ->and($summary->total->amount)->toBe(50600);
});

test('applies percentage coupon in basis points and taxes post-discount subtotal', function (): void {
    $coupon = new CouponSnapshotDTO(
        code: 'WELCOME15',
        type: CouponType::Percentage,
        value: 1500, // 15.00%
        minOrderAmount: 30000,
        maxUses: 100,
        usedCount: 10,
        expiresAt: new DateTimeImmutable('+1 day'),
        isActive: true,
    );

    $payload = new CartPricingPayload(
        cartId: 'cart-uuid-2',
        userId: 42,
        guestToken: null,
        currency: 'EGP',
        inputs: [makeVariantInput('SKU-1', 50000, 1)], // 500.00 EGP
        coupon: $coupon,
    );

    $summary = runStages($payload)->toSummaryDTO();

    // Subtotal = 50,000, 15% discount = 7,500 -> net = 42,500
    // VAT 14% of 42,500 = 5,950; Shipping = 5,000 -> Total = 53,450
    expect($summary->subtotal->amount)->toBe(50000)
        ->and($summary->discount->amount)->toBe(7500)
        ->and($summary->appliedCoupon?->code)->toBe('WELCOME15')
        ->and($summary->tax->amount)->toBe(5950)
        ->and($summary->shippingFee->amount)->toBe(5000)
        ->and($summary->total->amount)->toBe(53450);
});

test('clamps fixed coupon discount at subtotal so Money::subtract never underflows', function (): void {
    $hugeFixedCoupon = new CouponSnapshotDTO(
        code: 'GIFT500',
        type: CouponType::Fixed,
        value: 50000, // 500.00 EGP fixed discount
    );

    $payload = new CartPricingPayload(
        cartId: 'cart-uuid-3',
        userId: null,
        guestToken: 'guest-3',
        currency: 'EGP',
        inputs: [makeVariantInput('SKU-SMALL', 12000, 1)], // 120.00 EGP
        coupon: $hugeFixedCoupon,
    );

    $summary = runStages($payload)->toSummaryDTO();

    expect($summary->subtotal->amount)->toBe(12000)
        ->and($summary->discount->amount)->toBe(12000)
        ->and($summary->tax->amount)->toBe(0)
        ->and($summary->shippingFee->amount)->toBe(5000)
        ->and($summary->total->amount)->toBe(5000);
});

test('skips ineligible coupons inside pipeline without failing calculation', function (CouponSnapshotDTO $coupon): void {
    $payload = new CartPricingPayload(
        cartId: 'cart-uuid-4',
        userId: null,
        guestToken: 'guest-4',
        currency: 'EGP',
        inputs: [makeVariantInput('SKU-ITEM', 20000, 1)],
        coupon: $coupon,
    );

    $summary = runStages($payload)->toSummaryDTO();

    expect($summary->discount->amount)->toBe(0)
        ->and($summary->appliedCoupon)->toBeNull();
})->with([
    'inactive' => [new CouponSnapshotDTO('INACTIVE', CouponType::Fixed, 5000, isActive: false)],
    'expired' => [new CouponSnapshotDTO('EXPIRED', CouponType::Fixed, 5000, expiresAt: new DateTimeImmutable('-1 minute'))],
    'exhausted uses' => [new CouponSnapshotDTO('MAXED', CouponType::Fixed, 5000, maxUses: 5, usedCount: 5)],
    'below min order' => [new CouponSnapshotDTO('MIN250', CouponType::Fixed, 5000, minOrderAmount: 25000)],
]);

test('grants free shipping when post-discount subtotal meets threshold and zero shipping on empty cart', function (): void {
    $config = new CartPricingConfig(
        defaultCurrency: 'EGP',
        vatRate: 0.14,
        flatShippingFeeAmount: 5000,
        freeShippingThresholdAmount: 100000,
    );

    $qualifyingPayload = new CartPricingPayload(
        cartId: 'cart-free-ship',
        userId: null,
        guestToken: 'guest-free',
        currency: 'EGP',
        inputs: [makeVariantInput('SKU-TV', 100000, 1)], // Exactly 1,000.00 EGP
    );

    $emptyPayload = new CartPricingPayload(
        cartId: 'cart-empty',
        userId: null,
        guestToken: 'guest-empty',
        currency: 'EGP',
        inputs: [],
    );

    $qualifyingSummary = runStages($qualifyingPayload, $config)->toSummaryDTO();
    $emptySummary = runStages($emptyPayload, $config)->toSummaryDTO();

    expect($qualifyingSummary->shippingFee->amount)->toBe(0)
        ->and($qualifyingSummary->total->amount)->toBe(114000)
        ->and($emptySummary->shippingFee->amount)->toBe(0)
        ->and($emptySummary->total->amount)->toBe(0);
});
