<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Inventory\Enums;

enum StockMovementType: string
{
    case Restock = 'restock';
    case Reserve = 'reserve';
    case Release = 'release';
    case Deduct = 'deduct';
}
