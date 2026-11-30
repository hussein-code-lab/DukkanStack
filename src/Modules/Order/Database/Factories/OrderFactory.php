<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Order\Database\Factories;

use DukkanStack\Modules\Order\Enums\OrderStatus;
use DukkanStack\Modules\Order\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $subtotal = 50000;
        $tax = 7000;
        $shipping = 5000;

        return [
            'order_number' => 'ORD-'.Carbon::now()->format('Y').'-'.strtoupper(Str::random(8)),
            'user_id' => null,
            'customer_email' => $this->faker->safeEmail(),
            'customer_phone' => '+2010'.$this->faker->numerify('########'),
            'shipping_address' => [
                'recipient_name' => $this->faker->name(),
                'line1' => $this->faker->streetAddress(),
                'line2' => null,
                'city' => 'Cairo',
                'governorate' => 'Cairo',
                'postal_code' => '11511',
                'country' => 'EG',
            ],
            'status' => OrderStatus::Pending,
            'subtotal_amount' => $subtotal,
            'discount_amount' => 0,
            'tax_amount' => $tax,
            'shipping_fee_amount' => $shipping,
            'total_amount' => $subtotal + $tax + $shipping,
            'currency' => 'EGP',
            'coupon_code' => null,
            'payment_reference' => null,
            'cancellation_reason' => null,
            'paid_at' => null,
            'shipped_at' => null,
            'delivered_at' => null,
            'cancelled_at' => null,
        ];
    }
}
