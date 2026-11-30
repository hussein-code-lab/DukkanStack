<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\Actions;

use DukkanStack\Modules\Cart\DTOs\AddCartItemDTO;
use DukkanStack\Modules\Cart\DTOs\CartSummaryDTO;
use DukkanStack\Modules\Cart\Exceptions\CartItemValidationException;
use DukkanStack\Modules\Cart\Exceptions\InsufficientCartStockException;
use DukkanStack\Modules\Cart\Models\Cart;
use DukkanStack\Modules\Cart\Pipelines\CartPricingPipeline;
use DukkanStack\Modules\Catalog\Contracts\CatalogReadContract;
use DukkanStack\Modules\Inventory\Contracts\InventoryContract;
use Illuminate\Support\Facades\DB;

final readonly class AddItemToCartAction
{
    public function __construct(
        private ResolveCartAction $resolveCart,
        private CatalogReadContract $catalog,
        private InventoryContract $inventory,
        private CartPricingPipeline $pricingPipeline,
    ) {}

    public function handle(AddCartItemDTO $dto): CartSummaryDTO
    {
        if ($dto->quantity <= 0) {
            throw new CartItemValidationException('Item quantity must be greater than zero.');
        }

        $variant = $this->catalog->findVariantBySku($dto->sku);

        if ($variant === null || ! $variant->isProductActive) {
            throw new CartItemValidationException(sprintf(
                'Product variant [%s] does not exist or is currently inactive.',
                $dto->sku,
            ));
        }

        $cart = DB::transaction(function () use ($dto, $variant): Cart {
            $cart = $this->resolveCart->resolveOrCreate($dto->context, lockForUpdate: true);

            if ($variant->price->currency !== $cart->currency) {
                throw new CartItemValidationException(sprintf(
                    'Variant currency [%s] does not match cart currency [%s].',
                    $variant->price->currency,
                    $cart->currency,
                ));
            }

            $existingItem = $cart->items()
                ->where('sku', $dto->sku)
                ->lockForUpdate()
                ->first();

            $desiredQuantity = ($existingItem->quantity ?? 0) + $dto->quantity;
            $stockStatus = $this->inventory->getStockStatus($dto->sku);

            if (! $stockStatus->inStock || $stockStatus->availableQuantity < $desiredQuantity) {
                throw new InsufficientCartStockException(
                    sku: $dto->sku,
                    requestedQuantity: $desiredQuantity,
                    availableQuantity: $stockStatus->availableQuantity,
                );
            }

            if ($existingItem !== null) {
                $existingItem->quantity = $desiredQuantity;
                $existingItem->save();
            } else {
                $cart->items()->create([
                    'sku' => $dto->sku,
                    'quantity' => $desiredQuantity,
                ]);
            }

            return $cart->load('items');
        });

        return $this->pricingPipeline->calculate($cart);
    }
}
