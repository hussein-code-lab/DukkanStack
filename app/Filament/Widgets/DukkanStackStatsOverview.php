<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\StockItems\StockItemResource;
use App\Support\AdminDashboardAnalytics;
use DukkanStack\Modules\Order\DTOs\DailyOrderTrendPointDTO;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class DukkanStackStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected function getStats(): array
    {
        $metrics = app(AdminDashboardAnalytics::class)->snapshot(trendDays: 7);

        $revenueSparkline = array_map(
            static fn (DailyOrderTrendPointDTO $point): float => $point->revenueMajor,
            $metrics->orders->dailyTrend,
        );

        $ordersSparkline = array_map(
            static fn (DailyOrderTrendPointDTO $point): float => (float) $point->ordersCount,
            $metrics->orders->dailyTrend,
        );

        $lowStockCount = $metrics->inventory->lowStockCount;

        return [
            Stat::make(
                __('admin.stats.total_revenue'),
                $metrics->orders->confirmedRevenue->formatLocalized(),
            )
                ->description(__('admin.stats.total_revenue_desc', [
                    'aov' => $metrics->orders->averageOrderValue->formatLocalized(),
                ]))
                ->descriptionIcon(Heroicon::OutlinedBanknotes)
                ->chart($revenueSparkline)
                ->color('success'),

            Stat::make(
                __('admin.stats.active_orders', ['total' => $metrics->orders->totalOrders]),
                (string) $metrics->orders->activeOrders,
            )
                ->description(__('admin.stats.active_orders_desc', [
                    'pending' => $metrics->orders->pendingOrders,
                    'processing' => $metrics->orders->processingOrders,
                ]))
                ->descriptionIcon(Heroicon::OutlinedClipboardDocumentList)
                ->chart($ordersSparkline)
                ->url(OrderResource::getUrl('index'))
                ->color('primary'),

            Stat::make(
                __('admin.stats.low_stock_skus'),
                (string) $lowStockCount,
            )
                ->description(
                    $lowStockCount > 0
                        ? __('admin.stats.low_stock_alert', ['out' => $metrics->inventory->outOfStockCount])
                        : __('admin.stats.low_stock_healthy')
                )
                ->descriptionIcon(Heroicon::OutlinedExclamationTriangle)
                ->url(StockItemResource::getUrl('index', [
                    'filters' => [
                        'low_stock' => ['isActive' => true],
                    ],
                ]))
                ->color($lowStockCount > 0 ? 'danger' : 'success'),

            Stat::make(
                __('admin.stats.catalog_size'),
                (string) $metrics->catalog->activeProductsCount,
            )
                ->description(__('admin.stats.catalog_size_desc', [
                    'variants' => $metrics->catalog->variantsCount,
                    'categories' => $metrics->catalog->categoriesCount,
                ]))
                ->descriptionIcon(Heroicon::OutlinedShoppingBag)
                ->url(ProductResource::getUrl('index'))
                ->color('info'),

            Stat::make(
                __('admin.stats.active_shipments'),
                (string) $metrics->shipments->inTransitCount,
            )
                ->description(__('admin.stats.active_shipments_desc', [
                    'bosta' => $metrics->shipments->bostaActiveCount,
                    'aramex' => $metrics->shipments->aramexActiveCount,
                ]))
                ->descriptionIcon(Heroicon::OutlinedTruck)
                ->color('primary'),

            Stat::make(
                __('admin.stats.registered_customers'),
                (string) $metrics->registeredCustomersCount,
            )
                ->description(__('admin.stats.registered_customers_desc'))
                ->descriptionIcon(Heroicon::OutlinedUsers)
                ->color('success'),
        ];
    }
}
