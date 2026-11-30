<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\Actions;

use DukkanStack\Modules\Cart\DTOs\CartSummaryDTO;
use DukkanStack\Modules\Cart\DTOs\UpdateCartItemDTO;
use DukkanStack\Modules\Cart\Exceptions\CartItemNotFoundException;
use DukkanStack\Modules\Cart\Exceptions\CartItemValidationException;
use DukkanStack\Modules\Cart\Exceptions\InsufficientCartStockException;
use DukkanStack\Modules\Cart\Models\Cart;
use DukkanStack\Modules\Cart\Pipelines\CartPricingPipeline;
use DukkanStack\Modules\Catalog\Contracts\CatalogReadContract;
use DukkanStack\Modules\Inventory\Contracts\InventoryContract;
use Illuminate\Support\Facades\DB;

final readonly class UpdateCartItemQuantityAction
{
    public function __construct(
        private ResolveCartAction $resolveCart,
        private CatalogReadContract $catalog,
        private InventoryContract $inventory,
        private CartPricingPipeline $pricingPipeline,
    ) {}

    public function handle(UpdateCartItemDTO $dto): CartSummaryDTO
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

        $cart = DB::transaction(function () use ($dto): Cart {
            $cart = $this->resolveCart->resolveExisting($dto->context, lockForUpdate: true);

            if ($cart === null) {
                throw new CartItemNotFoundException($dto->sku);
            }

            $cartItem = $cart->items()
                ->where('sku', $dto->sku)
                ->lockForUpdate()
                ->first();

            if ($cartItem === null) {
                throw new CartItemNotFoundException($dto->sku);
            }

            $stockStatus = $this->inventory->getStockStatus($dto->sku);

            if (! $stockStatus->inStock || $stockStatus->availableQuantity < $dto->quantity) {
                throw new InsufficientCartStockException(
                    sku: $dto->sku,
                    requestedQuantity: $dto->quantity,
                    availableQuantity: $stockStatus->availableQuantity,
                );
            }

            $cartItem->quantity = $dto->quantity;
            $cartItem->save();

            return $cart->load('items');
        });

        return $this->pricingPipeline->calculate($cart);
    }
}
