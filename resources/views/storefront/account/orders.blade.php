@php
    use DukkanStack\Modules\Order\Enums\OrderStatus;
@endphp

<x-storefront.layout :title="__('storefront.account.orders_meta_title')">
    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8 flex flex-col gap-8">
        {{-- Shared Account Header & Navigation Tabs --}}
        <div class="border-b border-hairline pb-6 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <p class="text-xs font-extrabold uppercase tracking-wider text-brand">{{ __('storefront.account.eyebrow') }}</p>
                <h1 class="text-3xl font-extrabold tracking-tight text-ink mt-1">{{ __('storefront.account.orders_heading') }}</h1>
                <p class="text-sm text-ink-muted mt-1">{{ __('storefront.account.orders_subtitle') }}</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('storefront.account.index') }}"
                    class="rounded-xl border border-hairline bg-surface px-4 py-2 text-xs font-bold text-ink hover:border-brand hover:text-brand transition"
                >
                    {{ __('storefront.account.nav_profile') }}
                </a>
                <a
                    href="{{ route('storefront.account.orders') }}"
                    class="rounded-xl bg-brand px-4 py-2 text-xs font-bold text-white shadow-2xs tabular-nums"
                >
                    {{ __('storefront.account.nav_orders') }} ({{ $stats->totalOrders }})
                </a>
                <form action="{{ route('storefront.auth.logout') }}" method="POST">
                    @csrf
                    <button
                        type="submit"
                        class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2 text-xs font-bold text-rose-800 hover:bg-rose-100 transition cursor-pointer"
                    >
                        {{ __('storefront.account.nav_logout') }}
                    </button>
                </form>
            </div>
        </div>

        @if ($orders->count() === 0)
            <x-storefront.empty-state
                :title="__('storefront.account.empty_orders_title')"
                :description="__('storefront.account.empty_orders_desc')"
                :actionLabel="__('storefront.drawer.browse_catalog')"
                :actionUrl="route('storefront.products.index')"
            />
        @else
            <div class="flex flex-col gap-4">
                @foreach ($orders as $order)
                    @php
                        $badgeClasses = match ($order->status) {
                            OrderStatus::Pending => 'bg-accent-tint text-accent border-accent-border',
                            OrderStatus::Paid, OrderStatus::Processing => 'bg-brand-tint text-brand border-brand-border',
                            OrderStatus::Shipped, OrderStatus::Delivered => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                            OrderStatus::Cancelled => 'bg-rose-50 text-rose-800 border-rose-200',
                        };
                        $totalQuantity = 0;
                        foreach ($order->items as $it) {
                            $totalQuantity += $it->quantity;
                        }
                    @endphp
                    <article class="rounded-3xl border border-hairline bg-surface p-6 shadow-2xs hover:border-brand/40 transition flex flex-col md:flex-row md:items-center justify-between gap-5">
                        <div class="flex flex-col gap-2 min-w-0">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <span class="font-mono text-base font-extrabold text-ink tabular-nums" dir="ltr">{{ $order->orderNumber }}</span>
                                <span class="rounded-full border px-3 py-0.5 text-xs font-bold {{ $badgeClasses }}">
                                    {{ __('admin.enums.order_status.' . $order->status->value) }}
                                </span>
                                @if ($order->createdAt)
                                    <span class="text-xs text-ink-muted tabular-nums">
                                        {{ __('storefront.account.placed_on', ['date' => $order->createdAt->format('Y-m-d H:i')]) }}
                                    </span>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-2 text-xs text-ink-muted tabular-nums">
                                <span class="font-bold text-ink">{{ __('storefront.account.items_count', ['count' => $totalQuantity]) }}</span>
                                @if (isset($order->items[0]))
                                    <span>&bull;</span>
                                    <span class="truncate max-w-md">{{ $order->items[0]->productName }}</span>
                                    @if (count($order->items) > 1)
                                        <span class="rounded bg-surface-subtle px-1.5 py-0.5 font-mono text-[11px]" dir="ltr">+{{ count($order->items) - 1 }}</span>
                                    @endif
                                @endif
                            </div>
                        </div>

                        <div class="flex items-center justify-between md:justify-end gap-5 border-t md:border-t-0 border-hairline pt-3.5 md:pt-0 shrink-0">
                            <div class="text-start md:text-end">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-ink-muted">{{ __('storefront.cart.grand_total') }}</p>
                                <p class="text-lg font-extrabold text-brand tabular-nums">{{ $order->total->formatLocalized() }}</p>
                            </div>

                            <a
                                href="{{ route('storefront.orders.show', ['id' => $order->id]) }}"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-brand px-4 py-2.5 text-xs font-bold text-white hover:bg-brand-hover transition"
                            >
                                <span>{{ __('storefront.account.view_and_track') }}</span>
                                <span class="rtl:rotate-180">&rarr;</span>
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>

            <div>
                {{ $orders->links() }}
            </div>
        @endif
    </div>
</x-storefront.layout>
