<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Shipping\Models;

use DukkanStack\Modules\Shipping\Database\Factories\ShipmentFactory;
use DukkanStack\Modules\Shipping\Enums\ShipmentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'id',
    'order_id',
    'order_number',
    'provider',
    'tracking_number',
    'status',
    'recipient_address',
    'shipped_at',
])]
class Shipment extends Model
{
    /** @use HasFactory<ShipmentFactory> */
    use HasFactory, HasUuids;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'label_created',
    ];

    protected static function newFactory(): ShipmentFactory
    {
        return ShipmentFactory::new();
    }

    /**
     * @return array{
     *     status: 'DukkanStack\Modules\Shipping\Enums\ShipmentStatus',
     *     recipient_address: 'array',
     *     shipped_at: 'datetime'
     * }
     */
    protected function casts(): array
    {
        return [
            'status' => ShipmentStatus::class,
            'recipient_address' => 'array',
            'shipped_at' => 'datetime',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function recipientAddressData(): array
    {
        $raw = $this->getAttribute('recipient_address');

        if (! is_array($raw)) {
            return [];
        }

        /** @var array<string, mixed> $raw */
        return $raw;
    }
}
