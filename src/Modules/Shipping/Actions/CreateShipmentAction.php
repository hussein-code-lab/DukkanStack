<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Shipping\Actions;

use DukkanStack\Modules\Order\Contracts\OrderContract;
use DukkanStack\Modules\Order\Enums\OrderStatus;
use DukkanStack\Modules\Order\Exceptions\OrderNotFoundException;
use DukkanStack\Modules\Shipping\DTOs\CreateShipmentDTO;
use DukkanStack\Modules\Shipping\DTOs\ShipmentDTO;
use DukkanStack\Modules\Shipping\DTOs\ShipmentRequestDTO;
use DukkanStack\Modules\Shipping\Events\ShipmentDispatched;
use DukkanStack\Modules\Shipping\Exceptions\DuplicateShipmentException;
use DukkanStack\Modules\Shipping\Exceptions\OrderNotShippableException;
use DukkanStack\Modules\Shipping\Factories\ShippingProviderFactory;
use DukkanStack\Modules\Shipping\Models\Shipment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class CreateShipmentAction
{
    public function __construct(
        private OrderContract $orders,
        private ShippingProviderFactory $providerFactory,
    ) {}

    public function handle(CreateShipmentDTO $dto): ShipmentDTO
    {
        $strategy = $this->providerFactory->make($dto->provider);

        return DB::transaction(function () use ($dto, $strategy): ShipmentDTO {
            $existingShipment = Shipment::query()
                ->where('order_id', $dto->orderId)
                ->lockForUpdate()
                ->first();

            if ($existingShipment !== null) {
                throw new DuplicateShipmentException($dto->orderId);
            }

            $order = $this->orders->findOrderById($dto->orderId);

            if ($order === null) {
                throw new OrderNotFoundException($dto->orderId);
            }

            if ($order->status !== OrderStatus::Paid && $order->status !== OrderStatus::Processing) {
                throw new OrderNotShippableException(sprintf(
                    'Order [%s] in [%s] status cannot be shipped. Expected [paid] or [processing].',
                    $order->orderNumber,
                    $order->status->value,
                ));
            }

            $generatedDto = $strategy->createShipment(new ShipmentRequestDTO(
                shipmentId: (string) Str::uuid7(),
                orderId: $order->id,
                orderNumber: $order->orderNumber,
                customerEmail: $order->customerEmail,
                customerPhone: $order->customerPhone,
                recipientAddress: $order->shippingAddress->toArray(),
            ));

            $shipment = Shipment::query()->create([
                'id' => $generatedDto->id,
                'order_id' => $generatedDto->orderId,
                'order_number' => $generatedDto->orderNumber,
                'provider' => $generatedDto->provider,
                'tracking_number' => $generatedDto->trackingNumber,
                'status' => $generatedDto->status,
                'recipient_address' => $generatedDto->recipientAddress,
                'shipped_at' => $generatedDto->shippedAt !== null
                    ? Carbon::instance($generatedDto->shippedAt)
                    : Carbon::now(),
            ]);

            if ($order->status === OrderStatus::Paid) {
                $this->orders->transitionStatus($order->id, OrderStatus::Processing);
            }

            $this->orders->transitionStatus($order->id, OrderStatus::Shipped);

            $persistedDto = ShipmentDTO::fromModel($shipment);
            ShipmentDispatched::dispatch($persistedDto);

            return $persistedDto;
        });
    }
}
