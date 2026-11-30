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
@endphp

@if ($order->status === OrderStatus::Cancelled)
    <div class="rounded-2xl border border-rose-200 bg-rose-50 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex flex-col gap-1">
            <span class="inline-flex w-fit items-center rounded-full bg-rose-100 px-2.5 py-0.5 text-xs font-semibold text-rose-800">
                {{ __('storefront.orders.cancelled_badge') }}
            </span>
            <p class="text-sm font-semibold text-rose-950">{{ __('storefront.orders.cancelled_desc') }}</p>
            @if ($order->cancellationReason)
                <p class="text-xs text-rose-700">{{ __('storefront.orders.cancel_reason_prefix') }} {{ $order->cancellationReason }}</p>
            @endif
        </div>
        @if ($order->cancelledAt)
            <span class="text-xs font-mono text-rose-700 shrink-0" dir="ltr">{{ $order->cancelledAt->format('Y-m-d H:i') }}</span>
        @endif
    </div>
@else
    <div class="rounded-2xl border border-stone-200 bg-white p-6 shadow-2xs">
        <h3 class="text-xs font-semibold uppercase tracking-wider text-stone-500">{{ __('storefront.orders.timeline_heading') }}</h3>
        <ol class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-5">
            @foreach ($steps as $index => $step)
                @php
                    $isCompleted = $index < $currentRank || ($order->status === OrderStatus::Delivered && $index === $currentRank);
                    $isCurrent = $index === $currentRank && $order->status !== OrderStatus::Delivered;
                @endphp
                <li class="flex sm:flex-col items-center sm:items-start gap-3 rounded-xl border p-3.5 {{ $isCurrent ? 'border-amber-400 bg-amber-50/50' : ($isCompleted ? 'border-emerald-200 bg-emerald-50/30' : 'border-stone-100 bg-stone-50/60') }}">
                    <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-semibold {{ $isCompleted ? 'bg-emerald-600 text-white' : ($isCurrent ? 'bg-amber-500 text-stone-950' : 'bg-stone-200 text-stone-600') }}">
                        @if ($isCompleted)
                            &#10003;
                        @else
                            {{ $index + 1 }}
                        @endif
                    </span>
                    <div class="flex flex-col">
                        <span class="text-xs font-semibold {{ $isCurrent || $isCompleted ? 'text-stone-900' : 'text-stone-500' }}">
                            {{ $step['label'] }}
                        </span>
                        @if ($step['time'])
                            <span class="text-[11px] text-stone-500" dir="ltr">{{ $step['time'] }}</span>
                        @elseif ($isCurrent)
                            <span class="text-[11px] font-medium text-amber-700">{{ __('storefront.orders.current_state') }}</span>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>
    </div>
@endif
