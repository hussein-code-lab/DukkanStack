<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\Http\Controllers;

use App\Http\Controllers\Controller;
use DukkanStack\Modules\Cart\Actions\AddItemToCartAction;
use DukkanStack\Modules\Cart\Actions\ApplyCouponToCartAction;
use DukkanStack\Modules\Cart\Actions\GetCartAction;
use DukkanStack\Modules\Cart\Actions\RemoveItemFromCartAction;
use DukkanStack\Modules\Cart\Actions\UpdateCartItemQuantityAction;
use DukkanStack\Modules\Cart\Http\Requests\AddCartItemRequest;
use DukkanStack\Modules\Cart\Http\Requests\ApplyCouponRequest;
use DukkanStack\Modules\Cart\Http\Requests\CartContextRequest;
use DukkanStack\Modules\Cart\Http\Requests\UpdateCartItemRequest;
use DukkanStack\Modules\Cart\Http\Resources\CartSummaryResource;

class CartController extends Controller
{
    public function show(CartContextRequest $request, GetCartAction $action): CartSummaryResource
    {
        return new CartSummaryResource($action->handle($request->cartContext()));
    }

    public function addItem(AddCartItemRequest $request, AddItemToCartAction $action): CartSummaryResource
    {
        return new CartSummaryResource($action->handle($request->toDTO()));
    }

    public function updateItem(string $sku, UpdateCartItemRequest $request, UpdateCartItemQuantityAction $action): CartSummaryResource
    {
        return new CartSummaryResource($action->handle($request->toDTO($sku)));
    }

    public function removeItem(string $sku, CartContextRequest $request, RemoveItemFromCartAction $action): CartSummaryResource
    {
        return new CartSummaryResource($action->handle($request->cartContext(), $sku));
    }

    public function applyCoupon(ApplyCouponRequest $request, ApplyCouponToCartAction $action): CartSummaryResource
    {
        return new CartSummaryResource($action->handle($request->toDTO()));
    }
}
