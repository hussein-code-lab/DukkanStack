<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Shipping\Enums;

enum ShipmentStatus: string
{
    case LabelCreated = 'label_created';
    case InTransit = 'in_transit';
    case Delivered = 'delivered';
}
