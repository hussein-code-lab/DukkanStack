@props(['order'])
@php
    use DukkanStack\Modules\Order\Enums\OrderStatus;

    $steps = [
        ['status' => OrderStatus::Pending, 'label' => __('storefront.orders.step_pending'), 'time' => $order->createdAt?->format('M d, H:i')],
        ['status' => OrderStatus::Paid, 'label' => __('storefront.orders.step_paid'), 'time' => $order->paidAt?->format('M d, H:i')],
        ['status' => OrderStatus::Processing, 'label' => __('storefront.orders.step_processing'), 'time' => null],
        ['status' => OrderStatus::Shipped, 'label' => __('storefront.orders.step_shipped'), 'time' => $order->shippedAt?->format('M d, H:i')],
        ['status' => OrderStatus::Delivered, 'label' => __('storefront.orders.step_delivered'), 'time' => $order->deliveredAt?->format('M d, H:i')],
    ];

    $rankMap = [
        OrderStatus::Pending->value => 0,
        OrderStatus::Paid->value => 1,
        OrderStatus::Processing->value => 2,
        OrderStatus::Shipped->value => 3,
        OrderStatus::Delivered->value => 4,
    ];

    $currentRank = $rankMap[$order->status->value] ?? -1;
    $progressPercent = $currentRank >= 0 ? min(100, (int) round((($currentRank + 1) / 5) * 100)) : 0;
@endphp

@if ($order->status === OrderStatus::Cancelled)
    <div class="rounded-2xl border border-rose-200 bg-rose-50/90 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex flex-col gap-1.5">
            <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-rose-100 px-3 py-0.5 text-xs font-bold text-rose-800">
                <span class="h-1.5 w-1.5 rounded-full bg-rose-600"></span>
                {{ __('storefront.orders.cancelled_badge') }}
            </span>
            <p class="text-sm font-bold text-rose-950">{{ __('storefront.orders.cancelled_desc') }}</p>
            @if ($order->cancellationReason)
                <p class="text-xs text-rose-800">{{ __('storefront.orders.cancel_reason_prefix') }} {{ $order->cancellationReason }}</p>
            @endif
        </div>
        @if ($order->cancelledAt)
            <span class="text-xs font-mono font-semibold text-rose-700 shrink-0 tabular-nums" dir="ltr">{{ $order->cancelledAt->format('Y-m-d H:i') }}</span>
        @endif
    </div>
@else
    <div class="rounded-3xl border border-hairline bg-surface p-6 shadow-2xs">
        <div class="flex items-center justify-between gap-3">
            <h3 class="text-xs font-extrabold uppercase tracking-wider text-ink-muted">{{ __('storefront.orders.timeline_heading') }}</h3>
            <span class="font-mono text-xs font-bold text-brand tabular-nums" dir="ltr">{{ $progressPercent }}%</span>
        </div>

        <div class="mt-3 h-1.5 w-full overflow-hidden rounded-full bg-surface-subtle">
            <div class="h-full rounded-full bg-brand transition-all duration-500" style="width: {{ $progressPercent }}%"></div>
        </div>

        <ol class="mt-5 grid grid-cols-1 gap-3.5 sm:grid-cols-5">
            @foreach ($steps as $index => $step)
                @php
                    $isCompleted = $index < $currentRank || ($order->status === OrderStatus::Delivered && $index === $currentRank);
                    $isCurrent = $index === $currentRank && $order->status !== OrderStatus::Delivered;
                @endphp
                <li class="flex sm:flex-col items-center sm:items-start gap-3 rounded-2xl border p-3.5 transition {{ $isCurrent ? 'border-accent-warm bg-accent-tint/70 shadow-2xs' : ($isCompleted ? 'border-brand-border bg-brand-tint/50' : 'border-hairline bg-surface-subtle/60') }}">
                    <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-extrabold tabular-nums {{ $isCompleted ? 'bg-brand text-white' : ($isCurrent ? 'bg-accent-warm text-white' : 'bg-hairline text-ink-muted') }}">
                        @if ($isCompleted)
                            &#10003;
                        @else
                            {{ $index + 1 }}
                        @endif
                    </span>
                    <div class="flex flex-col gap-0.5">
                        <span class="text-xs font-bold {{ $isCurrent || $isCompleted ? 'text-ink' : 'text-ink-muted' }}">
                            {{ $step['label'] }}
                        </span>
                        @if ($step['time'])
                            <span class="text-[11px] font-mono text-ink-muted tabular-nums" dir="ltr">{{ $step['time'] }}</span>
                        @elseif ($isCurrent)
                            <span class="text-[11px] font-bold text-accent">{{ __('storefront.orders.current_state') }}</span>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>
    </div>
@endif
