<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Support\AdminDashboardAnalytics;
use DukkanStack\Modules\Order\DTOs\DailyOrderTrendPointDTO;
use Filament\Widgets\ChartWidget;

class RevenueOrdersChartWidget extends ChartWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 1;

    public ?string $filter = '7';

    protected ?string $maxHeight = '300px';

    public function getHeading(): string
    {
        return __('admin.widgets.revenue_chart.heading');
    }

    public function getDescription(): string
    {
        return __('admin.widgets.revenue_chart.description');
    }

    /**
     * @return array<int, string>
     */
    protected function getFilters(): array
    {
        return [
            7 => self::translateLabel('admin.widgets.revenue_chart.filter_7'),
            14 => self::translateLabel('admin.widgets.revenue_chart.filter_14'),
            30 => self::translateLabel('admin.widgets.revenue_chart.filter_30'),
        ];
    }

    private static function translateLabel(string $key): string
    {
        $translated = __($key);

        return is_string($translated) ? $translated : $key;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $days = is_numeric($this->filter) ? max(7, min(30, (int) $this->filter)) : 7;
        $trend = app(AdminDashboardAnalytics::class)->snapshot(trendDays: $days)->orders->dailyTrend;

        $labels = array_map(
            static fn (DailyOrderTrendPointDTO $point): string => $point->label,
            $trend,
        );

        $revenues = array_map(
            static fn (DailyOrderTrendPointDTO $point): float => $point->revenueMajor,
            $trend,
        );

        $orders = array_map(
            static fn (DailyOrderTrendPointDTO $point): int => $point->ordersCount,
            $trend,
        );

        return [
            'datasets' => [
                [
                    'label' => __('admin.widgets.revenue_chart.revenue_series'),
                    'data' => $revenues,
                    'borderColor' => '#0F3D3E',
                    'backgroundColor' => 'rgba(15, 61, 62, 0.14)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
                [
                    'label' => __('admin.widgets.revenue_chart.orders_series'),
                    'data' => $orders,
                    'borderColor' => '#C2410C',
                    'backgroundColor' => 'rgba(194, 65, 12, 0.12)',
                    'fill' => false,
                    'tension' => 0.35,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
