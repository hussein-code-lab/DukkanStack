<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\Services;

use DukkanStack\Modules\Cart\Actions\AddItemToCartAction;
use DukkanStack\Modules\Cart\Actions\ApplyCouponToCartAction;
use DukkanStack\Modules\Cart\Actions\ClearCartAction;
use DukkanStack\Modules\Cart\Actions\ConsumeCouponAction;
use DukkanStack\Modules\Cart\Actions\GetCartAction;
use DukkanStack\Modules\Cart\Actions\MergeGuestCartAction;
use DukkanStack\Modules\Cart\Actions\RemoveItemFromCartAction;
use DukkanStack\Modules\Cart\Actions\UpdateCartItemQuantityAction;
use DukkanStack\Modules\Cart\Contracts\CartContract;
use DukkanStack\Modules\Cart\DTOs\AddCartItemDTO;
use DukkanStack\Modules\Cart\DTOs\ApplyCouponDTO;
use DukkanStack\Modules\Cart\DTOs\CartContextDTO;
use DukkanStack\Modules\Cart\DTOs\CartSummaryDTO;
use DukkanStack\Modules\Cart\DTOs\UpdateCartItemDTO;
use DukkanStack\Modules\Cart\Exceptions\CartNotFoundException;
use DukkanStack\Modules\Cart\Models\Cart;
use DukkanStack\Modules\Cart\Pipelines\CartPricingPipeline;

final readonly class CartService implements CartContract
{
    public function __construct(
        private CartPricingPipeline $pricingPipeline,
        private GetCartAction $getCartAction,
        private AddItemToCartAction $addItemAction,
        private UpdateCartItemQuantityAction $updateItemQuantityAction,
        private RemoveItemFromCartAction $removeItemAction,
        private ApplyCouponToCartAction $applyCouponAction,
        private ClearCartAction $clearCartAction,
        private ConsumeCouponAction $consumeCouponAction,
        private MergeGuestCartAction $mergeGuestCartAction,
    ) {}

    public function getCartSummary(string $cartId): CartSummaryDTO
    {
        $cart = Cart::query()
            ->with('items')
            ->whereKey($cartId)
            ->first();

        if ($cart === null) {
            throw new CartNotFoundException($cartId);
        }

        return $this->pricingPipeline->calculate($cart);
    }

    public function getCartForContext(CartContextDTO $context): CartSummaryDTO
    {
        return $this->getCartAction->handle($context);
    }

    public function addItem(AddCartItemDTO $dto): CartSummaryDTO
    {
        return $this->addItemAction->handle($dto);
    }

    public function updateItemQuantity(UpdateCartItemDTO $dto): CartSummaryDTO
    {
        return $this->updateItemQuantityAction->handle($dto);
    }

    public function removeItem(CartContextDTO $context, string $sku): CartSummaryDTO
    {
        return $this->removeItemAction->handle($context, $sku);
    }

    public function applyCoupon(ApplyCouponDTO $dto): CartSummaryDTO
    {
        return $this->applyCouponAction->handle($dto);
    }

    public function getCartSummaryForCheckout(string $cartId): CartSummaryDTO
    {
        $cart = Cart::query()
            ->whereKey($cartId)
            ->lockForUpdate()
            ->first();

        if ($cart === null) {
            throw new CartNotFoundException($cartId);
        }

        $cart->load('items');

        return $this->pricingPipeline->calculate($cart);
    }

    public function consumeCoupon(string $code): void
    {
        $this->consumeCouponAction->handle($code);
    }

    public function clearCart(string $cartId): void
    {
        $this->clearCartAction->handle($cartId);
    }

    public function mergeGuestCartIntoUser(?string $guestToken, int $userId): CartSummaryDTO
    {
        return $this->mergeGuestCartAction->handle($guestToken, $userId);
    }
}
