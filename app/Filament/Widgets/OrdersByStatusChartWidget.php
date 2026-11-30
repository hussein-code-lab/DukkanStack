<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Support\AdminDashboardAnalytics;
use DukkanStack\Modules\Order\Enums\OrderStatus;
use Filament\Widgets\ChartWidget;

class OrdersByStatusChartWidget extends ChartWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 1;

    protected ?string $maxHeight = '300px';

    public function getHeading(): string
    {
        return __('admin.widgets.status_chart.heading');
    }

    public function getDescription(): string
    {
        return __('admin.widgets.status_chart.description');
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        $breakdown = app(AdminDashboardAnalytics::class)->snapshot()->orders->statusBreakdown;

        $orderedStatuses = [
            OrderStatus::Pending,
            OrderStatus::Paid,
            OrderStatus::Processing,
            OrderStatus::Shipped,
            OrderStatus::Delivered,
            OrderStatus::Cancelled,
        ];

        $labels = [];
        $values = [];

        foreach ($orderedStatuses as $status) {
            $labels[] = __('admin.enums.order_status.'.$status->value);
            $values[] = $breakdown[$status->value] ?? 0;
        }

        return [
            'datasets' => [
                [
                    'label' => __('admin.widgets.status_chart.orders_label'),
                    'data' => $values,
                    'backgroundColor' => [
                        '#D97706', // Pending (Warm Amber)
                        '#0F3D3E', // Paid (Deep Forest Teal)
                        '#165355', // Processing (Soft Teal)
                        '#0284C7', // Shipped (Sky)
                        '#059669', // Delivered (Emerald)
                        '#E11D48', // Cancelled (Rose)
                    ],
                    'borderWidth' => 1,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
