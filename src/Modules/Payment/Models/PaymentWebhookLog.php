<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Payment\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['gateway', 'event_id', 'payload', 'processed_at'])]
class PaymentWebhookLog extends Model
{
    /**
     * @return array{payload: 'array', processed_at: 'datetime'}
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'processed_at' => 'datetime',
        ];
    }
}
