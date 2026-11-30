<?php

declare(strict_types=1);

use DukkanStack\Modules\Shipping\Strategies\AramexShippingStrategy;
use DukkanStack\Modules\Shipping\Strategies\BostaShippingStrategy;

return [
    'default_provider' => 'bosta',
    'providers' => [
        'bosta' => BostaShippingStrategy::class,
        'aramex' => AramexShippingStrategy::class,
    ],
];
