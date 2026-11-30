<?php

declare(strict_types=1);

use DukkanStack\Modules\Payment\Strategies\CashOnDeliveryStrategy;
use DukkanStack\Modules\Payment\Strategies\FawaterakGatewayStrategy;

return [
    'default_gateway' => 'fawaterak',
    'gateways' => [
        'cod' => CashOnDeliveryStrategy::class,
        'fawaterak' => FawaterakGatewayStrategy::class,
    ],
];
