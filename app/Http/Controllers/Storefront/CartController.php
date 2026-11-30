<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\StorefrontAddCartItemRequest;
use App\Http\Requests\Storefront\StorefrontApplyCouponRequest;
use App\Http\Requests\Storefront\StorefrontUpdateCartItemRequest;
use App\Support\StorefrontCartSession;
use DomainException;
use DukkanStack\Modules\Cart\Contracts\CartContract;
use DukkanStack\Modules\Cart\DTOs\AddCartItemDTO;
use DukkanStack\Modules\Cart\DTOs\ApplyCouponDTO;
use DukkanStack\Modules\Cart\DTOs\UpdateCartItemDTO;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function show(
        Request $request,
        StorefrontCartSession $cartSession,
        CartContract $cart,
    ): View {
        $summary = $cart->getCartForContext($cartSession->resolveContext($request));

        return view('storefront.cart.index', [
            'cart' => $summary,
        ]);
    }

    public function addItem(
        StorefrontAddCartItemRequest $request,
        StorefrontCartSession $cartSession,
        CartContract $cart,
    ): RedirectResponse {
        /** @var array{sku: string, quantity: int|numeric-string} $validated */
        $validated = $request->validated();

        try {
            $cart->addItem(new AddCartItemDTO(
                context: $cartSession->resolveContext($request),
                sku: trim($validated['sku']),
                quantity: (int) $validated['quantity'],
            ));
        } catch (DomainException $exception) {
            return back()->withInput()->with('toast_error', $exception->getMessage());
        }

        return back()->with('toast_success', __('storefront.cart.toast_added'));
    }

    public function updateItem(
        string $sku,
        StorefrontUpdateCartItemRequest $request,
        StorefrontCartSession $cartSession,
        CartContract $cart,
    ): RedirectResponse {
        /** @var array{quantity: int|numeric-string} $validated */
        $validated = $request->validated();

        try {
            $cart->updateItemQuantity(new UpdateCartItemDTO(
                context: $cartSession->resolveContext($request),
                sku: trim($sku),
                quantity: (int) $validated['quantity'],
            ));
        } catch (DomainException $exception) {
            return redirect()->route('storefront.cart.show')->with('toast_error', $exception->getMessage());
        }

        return redirect()->route('storefront.cart.show')->with('toast_success', __('storefront.cart.toast_updated'));
    }

    public function removeItem(
        string $sku,
        Request $request,
        StorefrontCartSession $cartSession,
        CartContract $cart,
    ): RedirectResponse {
        try {
            $cart->removeItem($cartSession->resolveContext($request), trim($sku));
        } catch (DomainException $exception) {
            return redirect()->route('storefront.cart.show')->with('toast_error', $exception->getMessage());
        }

        return redirect()->route('storefront.cart.show')->with('toast_success', __('storefront.cart.toast_removed'));
    }

    public function applyCoupon(
        StorefrontApplyCouponRequest $request,
        StorefrontCartSession $cartSession,
        CartContract $cart,
    ): RedirectResponse {
        /** @var array{code: string} $validated */
        $validated = $request->validated();

        try {
            $summary = $cart->applyCoupon(new ApplyCouponDTO(
                context: $cartSession->resolveContext($request),
                code: trim($validated['code']),
            ));
        } catch (DomainException $exception) {
            return redirect()->route('storefront.cart.show')->withInput()->with('toast_error', $exception->getMessage());
        }

        return redirect()
            ->route('storefront.cart.show')
            ->with('toast_success', __('storefront.cart.toast_coupon_applied', [
                'code' => $summary->appliedCoupon->code ?? '',
                'discount' => $summary->discount->formatLocalized(),
            ]));
    }
}
