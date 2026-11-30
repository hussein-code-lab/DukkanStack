<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Order\Actions;

use DukkanStack\Modules\Cart\Contracts\CartContract;
use DukkanStack\Modules\Cart\DTOs\CartItemDTO;
use DukkanStack\Modules\Inventory\Contracts\InventoryContract;
use DukkanStack\Modules\Order\DTOs\CheckoutDTO;
use DukkanStack\Modules\Order\DTOs\OrderDTO;
use DukkanStack\Modules\Order\Enums\OrderStatus;
use DukkanStack\Modules\Order\Events\OrderPlaced;
use DukkanStack\Modules\Order\Exceptions\EmptyCartCheckoutException;
use DukkanStack\Modules\Order\Exceptions\OrderAccessDeniedException;
use DukkanStack\Modules\Order\Models\Order;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class PlaceOrderAction
{
    public function __construct(
        private CartContract $cart,
        private InventoryContract $inventory,
    ) {}

    public function handle(CheckoutDTO $dto): OrderDTO
    {
        return DB::transaction(function () use ($dto): OrderDTO {
            $cartSummary = $this->cart->getCartSummaryForCheckout($dto->cartId);

            if ($cartSummary->userId !== null && $cartSummary->userId !== $dto->userId) {
                throw new OrderAccessDeniedException;
            }

            if ($cartSummary->items === []) {
                throw new EmptyCartCheckoutException($dto->cartId);
            }

            $orderNumber = $this->generateUniqueOrderNumber();

            $itemsSortedBySku = $cartSummary->items;
            usort(
                $itemsSortedBySku,
                static fn (CartItemDTO $a, CartItemDTO $b): int => $a->sku <=> $b->sku,
            );

            foreach ($itemsSortedBySku as $item) {
                $this->inventory->reserveStock(
                    sku: $item->sku,
                    quantity: $item->quantity,
                    referenceId: $orderNumber,
                    referenceType: 'order',
                    notes: 'Order checkout reservation',
                );
            }

            if ($cartSummary->appliedCoupon !== null) {
                $this->cart->consumeCoupon($cartSummary->appliedCoupon->code);
            }

            $order = Order::query()->create([
                'order_number' => $orderNumber,
                'user_id' => $dto->userId ?? $cartSummary->userId,
                'customer_email' => strtolower(trim($dto->customerEmail)),
                'customer_phone' => trim($dto->customerPhone),
                'shipping_address' => $dto->shippingAddress->toArray(),
                'status' => OrderStatus::Pending,
                'subtotal_amount' => $cartSummary->subtotal->amount,
                'discount_amount' => $cartSummary->discount->amount,
                'tax_amount' => $cartSummary->tax->amount,
                'shipping_fee_amount' => $cartSummary->shippingFee->amount,
                'total_amount' => $cartSummary->total->amount,
                'currency' => $cartSummary->total->currency,
                'coupon_code' => $cartSummary->appliedCoupon?->code,
            ]);

            foreach ($cartSummary->items as $item) {
                $order->items()->create([
                    'sku' => $item->sku,
                    'product_name' => $item->productName,
                    'variant_name' => $item->variantName,
                    'unit_price_amount' => $item->unitPrice->amount,
                    'quantity' => $item->quantity,
                    'total_price_amount' => $item->lineTotal->amount,
                    'currency' => $item->unitPrice->currency,
                ]);
            }

            $this->cart->clearCart($dto->cartId);

            $orderDTO = OrderDTO::fromModel($order->load('items'));
            OrderPlaced::dispatch($orderDTO);

            return $orderDTO;
        });
    }

    private function generateUniqueOrderNumber(): string
    {
        $year = Carbon::now()->format('Y');

        do {
            $candidate = sprintf('ORD-%s-%s', $year, strtoupper(Str::random(8)));
        } while (Order::query()->where('order_number', $candidate)->exists());

        return $candidate;
    }
}
