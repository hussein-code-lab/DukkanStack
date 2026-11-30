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

        $formattedRevenue = (new Money(max(0, $revenueMinorUnits), 'EGP'))->formatLocalized();

        return [
            Stat::make(__('admin.stats.total_revenue'), $formattedRevenue)
                ->description(__('admin.stats.total_revenue_desc'))
                ->color('success'),

            Stat::make(__('admin.stats.active_orders'), (string) $activeOrdersCount)
                ->description(__('admin.stats.active_orders_desc'))
                ->color('primary'),

            Stat::make(__('admin.stats.low_stock_skus'), (string) $lowStockCount)
                ->description($lowStockCount > 0 ? __('admin.stats.low_stock_alert') : __('admin.stats.low_stock_healthy'))
                ->color($lowStockCount > 0 ? 'danger' : 'success'),
        ];
    }
}
