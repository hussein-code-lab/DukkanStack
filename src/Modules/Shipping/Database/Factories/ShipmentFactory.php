<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Shipping\Database\Factories;

use DukkanStack\Modules\Shipping\Enums\ShipmentStatus;
use DukkanStack\Modules\Shipping\Models\Shipment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @extends Factory<Shipment>
 */
class ShipmentFactory extends Factory
{
    protected $model = Shipment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => (string) Str::uuid7(),
            'order_number' => 'ORD-'.Carbon::now()->format('Y').'-'.strtoupper(Str::random(8)),
            'provider' => 'bosta',
            'tracking_number' => 'BOSTA-EG-'.strtoupper(Str::random(10)),
            'status' => ShipmentStatus::LabelCreated,
            'recipient_address' => [
                'recipient_name' => $this->faker->name(),
                'line1' => $this->faker->streetAddress(),
                'line2' => null,
                'city' => 'Cairo',
                'governorate' => 'Cairo',
                'postal_code' => '11511',
                'country' => 'EG',
            ],
            'shipped_at' => Carbon::now(),
        ];
    }
}
