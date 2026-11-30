<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Order\DTOs;

use DateTimeImmutable;
use DateTimeInterface;
use DukkanStack\Modules\Order\Enums\OrderStatus;
use DukkanStack\Modules\Order\Models\Order;
use DukkanStack\Modules\Order\Models\OrderItem;
use DukkanStack\Shared\ValueObjects\Money;

final readonly class OrderDTO
{
    /**
     * @param  list<OrderItemDTO>  $items
     */
    public function __construct(
        public string $id,
        public string $orderNumber,
        public ?int $userId,
        public string $customerEmail,
        public string $customerPhone,
        public ShippingAddressDTO $shippingAddress,
        public OrderStatus $status,
        public Money $subtotal,
        public Money $discount,
        public Money $tax,
        public Money $shippingFee,
        public Money $total,
        public ?string $couponCode,
        public ?string $paymentReference,
        public ?string $cancellationReason,
        public array $items,
        public ?DateTimeImmutable $paidAt,
        public ?DateTimeImmutable $shippedAt,
        public ?DateTimeImmutable $deliveredAt,
        public ?DateTimeImmutable $cancelledAt,
        public ?DateTimeImmutable $createdAt,
    ) {}

    public static function fromModel(Order $order): self
    {
        $order->loadMissing('items');

        $items = [];
        /** @var OrderItem $item */
        foreach ($order->items as $item) {
            $items[] = OrderItemDTO::fromModel($item);
        }

        return new self(
            id: $order->id,
            orderNumber: $order->order_number,
            userId: $order->user_id,
            customerEmail: $order->customer_email,
            customerPhone: $order->customer_phone,
            shippingAddress: ShippingAddressDTO::fromArray($order->shippingAddressData()),
            status: $order->status,
            subtotal: $order->subtotal(),
            discount: $order->discount(),
            tax: $order->tax(),
            shippingFee: $order->shippingFee(),
            total: $order->total(),
            couponCode: $order->coupon_code,
            paymentReference: $order->payment_reference,
            cancellationReason: $order->cancellation_reason,
            items: $items,
            paidAt: self::toImmutable($order->paid_at),
            shippedAt: self::toImmutable($order->shipped_at),
            deliveredAt: self::toImmutable($order->delivered_at),
            cancelledAt: self::toImmutable($order->cancelled_at),
            createdAt: self::toImmutable($order->created_at),
        );
    }

    private static function toImmutable(?DateTimeInterface $dateTime): ?DateTimeImmutable
    {
        if ($dateTime === null) {
            return null;
        }

        return DateTimeImmutable::createFromInterface($dateTime);
    }
}
