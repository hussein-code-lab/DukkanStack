<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\Pipelines;

use DukkanStack\Modules\Cart\DTOs\CartSummaryDTO;
use DukkanStack\Modules\Cart\DTOs\CouponSnapshotDTO;
use DukkanStack\Modules\Cart\Models\Cart;
use DukkanStack\Modules\Cart\Models\Coupon;
use DukkanStack\Modules\Cart\Pipelines\Stages\AddShippingFee;
use DukkanStack\Modules\Cart\Pipelines\Stages\ApplyCouponDiscount;
use DukkanStack\Modules\Cart\Pipelines\Stages\CalculateBaseSubtotal;
use DukkanStack\Modules\Cart\Pipelines\Stages\CalculateVatTax;
use DukkanStack\Modules\Catalog\Contracts\CatalogReadContract;
use DukkanStack\Modules\Inventory\Contracts\InventoryContract;
use DukkanStack\Modules\Inventory\DTOs\StockStatusDTO;
use Illuminate\Pipeline\Pipeline;

final readonly class CartPricingPipeline
{
    public function __construct(
        private Pipeline $pipeline,
        private CatalogReadContract $catalog,
        private InventoryContract $inventory,
    ) {}

    public function calculate(Cart $cart): CartSummaryDTO
    {
        $cart->loadMissing('items');

        $skus = [];
        foreach ($cart->items as $item) {
            $skus[] = $item->sku;
        }

        $variantsBySku = $this->catalog->getVariantsBySkus($skus);
        $stockBySku = $this->inventory->getStockStatuses($skus);

        $inputs = [];
        foreach ($cart->items as $item) {
            $variant = $variantsBySku[$item->sku] ?? null;

            if ($variant === null) {
                continue;
            }

            $inputs[] = new CartItemPricingInput(
                sku: $item->sku,
                quantity: $item->quantity,
                variant: $variant,
                stock: $stockBySku[$item->sku] ?? StockStatusDTO::untracked($item->sku),
            );
        }

        $couponModel = $cart->coupon_code !== null && $cart->coupon_code !== ''
            ? Coupon::query()->where('code', $cart->coupon_code)->first()
            : null;

        $payload = new CartPricingPayload(
            cartId: $cart->id,
            userId: $cart->user_id,
            guestToken: $cart->guest_token,
            currency: $cart->currency,
            inputs: $inputs,
            coupon: $couponModel !== null ? CouponSnapshotDTO::fromModel($couponModel) : null,
        );

        return $this->runPayload($payload);
    }

    public function runPayload(CartPricingPayload $payload): CartSummaryDTO
    {
        /** @var CartPricingPayload $processed */
        $processed = $this->pipeline
            ->send($payload)
            ->through([
                CalculateBaseSubtotal::class,
                ApplyCouponDiscount::class,
                CalculateVatTax::class,
                AddShippingFee::class,
            ])
            ->thenReturn();

        return $processed->toSummaryDTO();
    }
}
