<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\Enums;

enum CouponType: string
{
    case Percentage = 'percentage';
    case Fixed = 'fixed';
}
