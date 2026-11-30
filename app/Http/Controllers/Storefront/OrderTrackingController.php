<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\StorefrontCancelOrderRequest;
use DomainException;
use DukkanStack\Modules\Order\Contracts\OrderContract;
use DukkanStack\Modules\Order\Enums\OrderStatus;
use DukkanStack\Modules\Payment\Contracts\PaymentContract;
use DukkanStack\Modules\Shipping\Contracts\ShippingContract;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class OrderTrackingController extends Controller
{
    public function show(
        string $id,
        Request $request,
        OrderContract $orders,
        PaymentContract $payments,
        ShippingContract $shipping,
    ): View {
        $order = $orders->findOrderById($id);

        if ($order === null) {
            throw new NotFoundHttpException('Order not found.');
        }

        $this->authorizeOrderViewer($order->userId, $request);

        return view('storefront.orders.show', [
            'order' => $order,
            'payment' => $payments->findLatestByOrderId($order->id),
            'shipment' => $shipping->findByOrderId($order->id),
            'canCancel' => $orders->canTransition($order->status, OrderStatus::Cancelled),
        ]);
    }

    public function simulateDemoPayment(
        string $id,
        Request $request,
        OrderContract $orders,
        PaymentContract $payments,
    ): RedirectResponse {
        $order = $orders->findOrderById($id);

        if ($order === null) {
            throw new NotFoundHttpException('Order not found.');
        }

        $this->authorizeOrderViewer($order->userId, $request);

        try {
            $payments->simulateFawaterakWebhookPayment($order->id);
        } catch (DomainException $exception) {
            return redirect()
                ->route('storefront.orders.show', ['id' => $order->id])
                ->with('toast_error', $exception->getMessage());
        }

        return redirect()
            ->route('storefront.orders.show', ['id' => $order->id])
            ->with('toast_success', __('storefront.orders.toast_demo_paid'));
    }

    public function cancel(
        string $id,
        StorefrontCancelOrderRequest $request,
        OrderContract $orders,
    ): RedirectResponse {
        $order = $orders->findOrderById($id);

        if ($order === null) {
            throw new NotFoundHttpException('Order not found.');
        }

        $this->authorizeOrderViewer($order->userId, $request);

        /** @var array{reason: string} $validated */
        $validated = $request->validated();

        try {
            $orders->cancelOrder($order->id, trim($validated['reason']));
        } catch (DomainException $exception) {
            return redirect()
                ->route('storefront.orders.show', ['id' => $order->id])
                ->with('toast_error', $exception->getMessage());
        }

        return redirect()
            ->route('storefront.orders.show', ['id' => $order->id])
            ->with('toast_success', __('storefront.orders.toast_cancelled'));
    }

    private function authorizeOrderViewer(?int $orderUserId, Request $request): void
    {
        if ($orderUserId === null) {
            return;
        }

        $authId = $request->user()?->getAuthIdentifier();
        $actorUserId = is_numeric($authId) ? (int) $authId : null;

        if ($actorUserId !== $orderUserId) {
            throw new AccessDeniedHttpException('You are not authorized to access this order.');
        }
    }
}
