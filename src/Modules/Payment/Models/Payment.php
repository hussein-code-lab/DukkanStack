<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Payment\Models;

use DukkanStack\Modules\Payment\Database\Factories\PaymentFactory;
use DukkanStack\Modules\Payment\Enums\PaymentStatus;
use DukkanStack\Shared\ValueObjects\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'order_id',
    'order_number',
    'gateway',
    'status',
    'amount',
    'currency',
    'provider_reference',
    'idempotency_key',
    'metadata',
    'paid_at',
])]
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory, HasUuids;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
        'currency' => 'EGP',
    ];

    protected static function newFactory(): PaymentFactory
    {
        return PaymentFactory::new();
    }

    /**
     * @return array{
     *     status: 'DukkanStack\Modules\Payment\Enums\PaymentStatus',
     *     amount: 'integer',
     *     metadata: 'array',
     *     paid_at: 'datetime'
     * }
     */
    protected function casts(): array
    {
        return [
            'status' => PaymentStatus::class,
            'amount' => 'integer',
            'metadata' => 'array',
            'paid_at' => 'datetime',
        ];
    }

    public function money(): Money
    {
        return new Money($this->amount, $this->currency);
    }

    /**
     * @return array<string, mixed>
     */
    public function metadataPayload(): array
    {
        $raw = $this->getAttribute('metadata');

        if (! is_array($raw)) {
            return [];
        }

        /** @var array<string, mixed> $raw */
        return $raw;
    }
}
