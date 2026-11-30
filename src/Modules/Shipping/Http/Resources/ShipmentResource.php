<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Shipping\Http\Resources;

use DukkanStack\Modules\Shipping\DTOs\ShipmentDTO;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read ShipmentDTO $resource
 */
class ShipmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'order_id' => $this->resource->orderId,
            'order_number' => $this->resource->orderNumber,
            'provider' => $this->resource->provider,
            'tracking_number' => $this->resource->trackingNumber,
            'status' => $this->resource->status->value,
            'recipient_address' => $this->resource->recipientAddress,
            'shipped_at' => $this->resource->shippedAt?->format(DATE_ATOM),
        ];
    }
}
