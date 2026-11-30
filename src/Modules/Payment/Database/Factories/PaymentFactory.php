<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Payment\Database\Factories;

use DukkanStack\Modules\Payment\Enums\PaymentStatus;
use DukkanStack\Modules\Payment\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => (string) Str::uuid7(),
            'order_number' => 'ORD-'.Carbon::now()->format('Y').'-'.strtoupper(Str::random(8)),
            'gateway' => 'fawaterak',
            'status' => PaymentStatus::Pending,
            'amount' => 50000,
            'currency' => 'EGP',
            'provider_reference' => 'FAW-'.strtoupper(Str::random(12)),
            'idempotency_key' => 'idem-'.Str::uuid()->toString(),
            'metadata' => ['checkout_url' => 'https://app.fawaterk.com/pay/sample'],
            'paid_at' => null,
        ];
    }
}
