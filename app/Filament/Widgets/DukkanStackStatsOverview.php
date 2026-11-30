<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use DukkanStack\Modules\Inventory\Models\StockItem;
use DukkanStack\Modules\Order\Enums\OrderStatus;
use DukkanStack\Modules\Order\Models\Order;
use DukkanStack\Shared\ValueObjects\Money;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class DukkanStackStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $revenueMinorUnits = (int) Order::query()
            ->whereIn('status', [
                OrderStatus::Paid->value,
                OrderStatus::Processing->value,
                OrderStatus::Shipped->value,
                OrderStatus::Delivered->value,
            ])
            ->sum('total_amount');

        $activeOrdersCount = Order::query()
            ->whereIn('status', [
                OrderStatus::Pending->value,
                OrderStatus::Paid->value,
                OrderStatus::Processing->value,
                OrderStatus::Shipped->value,
            ])
            ->count();

        $lowStockCount = StockItem::query()
            ->whereColumn('available_quantity', '<=', 'low_stock_threshold')
            ->count();

        $formattedRevenue = (new Money(max(0, $revenueMinorUnits), 'EGP'))->format();

        return [
            Stat::make('Total Revenue', $formattedRevenue)
                ->description('Confirmed & fulfilled orders')
                ->color('success'),

            Stat::make('Active Orders', (string) $activeOrdersCount)
                ->description('Pending, paid, processing, or in transit')
                ->color('primary'),

            Stat::make('Low-Stock SKUs', (string) $lowStockCount)
                ->description($lowStockCount > 0 ? 'Replenishment needed' : 'All SKUs healthy')
                ->color($lowStockCount > 0 ? 'danger' : 'success'),
        ];
    }
}
