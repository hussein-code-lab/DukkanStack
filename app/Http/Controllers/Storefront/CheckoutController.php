<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\StorefrontCheckoutRequest;
use App\Support\StorefrontCartSession;
use DomainException;
use DukkanStack\Modules\Cart\Contracts\CartContract;
use DukkanStack\Modules\Identity\Contracts\IdentityContract;
use DukkanStack\Modules\Order\Contracts\OrderContract;
use DukkanStack\Modules\Order\DTOs\CheckoutDTO;
use DukkanStack\Modules\Payment\Contracts\PaymentContract;
use DukkanStack\Modules\Payment\DTOs\InitiatePaymentDTO;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    public function index(
        Request $request,
        StorefrontCartSession $cartSession,
        CartContract $cart,
        IdentityContract $identity,
    ): View|RedirectResponse {
        $context = $cartSession->resolveContext($request);
        $summary = $cart->getCartForContext($context);

        if ($summary->items === []) {
            return redirect()
                ->route('storefront.cart.show')
                ->with('toast_error', __('storefront.cart.toast_empty_checkout'));
        }

        $customerProfile = $context->userId !== null
            ? $identity->findCustomerById($context->userId)
            : null;

        return view('storefront.checkout.index', [
            'cart' => $summary,
            'customerProfile' => $customerProfile,
            'authUserEmail' => $customerProfile?->email,
            'authUserName' => $customerProfile?->name,
        ]);
    }

    public function store(
        StorefrontCheckoutRequest $request,
        StorefrontCartSession $cartSession,
        CartContract $cart,
        OrderContract $orders,
        PaymentContract $payments,
    ): RedirectResponse {
        /** @var array{customer_email: string, customer_phone: string, gateway: string} $validated */
        $validated = $request->validated();

        $context = $cartSession->resolveContext($request);
        $cartSummary = $cart->getCartForContext($context);

        try {
            $order = $orders->placeOrder(new CheckoutDTO(
                cartId: $cartSummary->cartId,
                userId: $context->userId,
                customerEmail: trim($validated['customer_email']),
                customerPhone: trim($validated['customer_phone']),
                shippingAddress: $request->shippingAddressDTO(),
            ));

            $payments->initiatePayment(new InitiatePaymentDTO(
                orderId: $order->id,
                gateway: strtolower(trim($validated['gateway'])),
                idempotencyKey: 'web-checkout-'.$order->id.'-'.Str::random(6),
                actorUserId: $context->userId,
                enforceOwnership: true,
            ));
        } catch (DomainException $exception) {
            return back()->withInput()->with('toast_error', $exception->getMessage());
        }

        return redirect()
            ->route('storefront.orders.show', ['id' => $order->id])
            ->with('toast_success', __('storefront.checkout.toast_order_placed', ['number' => $order->orderNumber]));
    }
}
