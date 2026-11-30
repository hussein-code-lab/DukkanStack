@php
    use DukkanStack\Modules\Order\Enums\OrderStatus;
    use DukkanStack\Modules\Payment\Enums\PaymentStatus;
@endphp

<x-storefront.layout :title="__('storefront.meta.order_title', ['number' => $order->orderNumber])">
    <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8 flex flex-col gap-6">
        {{-- Order Receipt Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-hairline pb-6">
            <div>
                <p class="text-xs font-extrabold uppercase tracking-wider text-brand">{{ __('storefront.orders.eyebrow') }}</p>
                <div class="flex flex-wrap items-center gap-3 mt-1">
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-ink font-mono tabular-nums" dir="ltr">
                        {{ $order->orderNumber }}
                    </h1>
                    <span class="rounded-full bg-brand-tint border border-brand-border px-3 py-0.5 text-xs font-bold text-brand">
                        {{ __('admin.enums.order_status.' . $order->status->value) }}
                    </span>
                </div>
                <p class="text-xs text-ink-muted mt-1.5">
                    {{ __('storefront.orders.confirmation_sent') }} <span class="font-bold text-ink" dir="ltr">{{ $order->customerEmail }}</span>
                </p>
            </div>

            <a
                href="{{ route('storefront.products.index') }}"
                class="inline-flex w-fit items-center justify-center gap-1.5 rounded-xl border border-hairline-strong bg-surface px-4 py-2.5 text-xs font-bold text-ink hover:border-brand hover:text-brand transition"
            >
                <span>{{ __('storefront.orders.continue_shopping') }}</span>
                <span class="inline-block rtl:rotate-180">&rarr;</span>
            </a>
        </div>

        {{-- State Machine Timeline --}}
        <x-storefront.order-timeline :order="$order" />

        {{-- Fawaterak HMAC Webhook Demo Banner --}}
        @if ($order->status === OrderStatus::Pending && $payment !== null && $payment->gateway === 'fawaterak' && $payment->status === PaymentStatus::Pending)
            <div class="rounded-3xl border border-accent-border bg-accent-tint p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-5 shadow-2xs">
                <div class="flex flex-col gap-1.5">
                    <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-accent/10 px-2.5 py-0.5 text-[11px] font-extrabold uppercase tracking-wider text-accent">
                        <span class="h-1.5 w-1.5 rounded-full bg-accent"></span>
                        {{ __('storefront.orders.fawaterak_sandbox_badge') }}
                    </span>
                    <p class="text-base font-extrabold text-ink tabular-nums">
                        {{ __('storefront.orders.awaiting_payment', ['amount' => $payment->amount->formatLocalized()]) }}
                    </p>
                    <p class="text-xs text-ink-muted leading-relaxed">
                        {{ __('storefront.orders.webhook_hint', ['ref' => (string) $payment->providerReference]) }}
                    </p>
                </div>

                <form action="{{ route('storefront.orders.demo-pay', ['id' => $order->id]) }}" method="POST" class="shrink-0">
                    @csrf
                    <button
                        type="submit"
                        class="rounded-xl bg-brand px-5 py-3 text-xs font-bold text-white shadow-sm hover:bg-brand-hover transition cursor-pointer inline-flex items-center gap-1.5"
                    >
                        <span>{{ __('storefront.orders.complete_demo_payment') }}</span>
                        <span class="inline-block rtl:rotate-180">&rarr;</span>
                    </button>
                </form>
            </div>
        @endif

        {{-- Carrier Tracking Card --}}
        @if ($shipment !== null)
            <div
                x-data="{
                    copiedTrack: false,
                    copyTrack(num) {
                        if (navigator.clipboard && navigator.clipboard.writeText) {
                            navigator.clipboard.writeText(num);
                        }
                        this.copiedTrack = true;
                        setTimeout(() => this.copiedTrack = false, 2000);
                    }
                }"
                class="rounded-3xl border border-brand-border bg-brand-tint/70 p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4"
            >
                <div class="flex items-start gap-3.5">
                    <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-brand text-white">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 17h8M8 17a2 2 0 11-4 0 2 2 0 014 0zm8 0a2 2 0 104 0 2 2 0 00-4 0zM3 9h11v8H4a1 1 0 01-1-1V9zm11 2h4l3 3v3h-7v-6z" />
                        </svg>
                    </span>
                    <div>
                        <p class="text-xs font-extrabold uppercase tracking-wider text-brand">{{ __('storefront.orders.shipment_heading') }}</p>
                        <div class="flex flex-wrap items-center gap-2 mt-1">
                            <span class="text-sm font-bold text-ink">{{ __('storefront.orders.carrier_tracking', ['carrier' => strtoupper($shipment->provider)]) }}</span>
                            <button
                                type="button"
                                x-on:click="copyTrack('{{ $shipment->trackingNumber }}')"
                                class="inline-flex items-center gap-1.5 rounded-lg border border-brand-border bg-surface px-2.5 py-0.5 font-mono text-xs font-bold text-brand hover:border-brand cursor-pointer tabular-nums"
                                dir="ltr"
                            >
                                <span>{{ $shipment->trackingNumber }}</span>
                                <span x-cloak x-show="copiedTrack" class="font-sans text-[10px] text-emerald-700">{{ __('storefront.topbar.copied') }}</span>
                            </button>
                        </div>
                    </div>
                </div>

                <span class="rounded-full bg-brand px-3.5 py-1 text-xs font-bold text-white w-fit shrink-0">
                    {{ __('admin.enums.shipment_status.' . $shipment->status->value) }}
                </span>
            </div>
        @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            {{-- Snapshotted Line Items --}}
            <div class="lg:col-span-7 rounded-3xl border border-hairline bg-surface p-6 sm:p-7 shadow-2xs flex flex-col gap-4">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-ink-muted">{{ __('storefront.orders.items_heading') }}</h2>

                <div class="divide-y divide-hairline">
                    @foreach ($order->items as $item)
                        <div class="py-4 flex items-start justify-between gap-4 text-sm">
                            <div class="flex flex-col gap-1">
                                <p class="font-extrabold text-ink">{{ $item->productName }}</p>
                                <div class="flex flex-wrap items-center gap-2 text-xs text-ink-muted">
                                    <span>{{ $item->variantName }}</span>
                                    <span class="rounded border border-hairline bg-surface-subtle px-1.5 py-0.2 font-mono text-[11px] tabular-nums" dir="ltr">{{ $item->sku }}</span>
                                </div>
                                <p class="text-xs text-ink-muted mt-0.5 tabular-nums">{{ $item->quantity }} &times; {{ $item->unitPrice->formatLocalized() }}</p>
                            </div>
                            <p class="font-extrabold text-ink shrink-0 tabular-nums">{{ $item->totalPrice->formatLocalized() }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Financial Summary & Cancellation --}}
            <div class="lg:col-span-5 flex flex-col gap-6">
                <div class="rounded-3xl border border-hairline bg-surface p-6 sm:p-7 shadow-2xs flex flex-col gap-4">
                    <h2 class="text-xs font-extrabold uppercase tracking-wider text-ink-muted">{{ __('storefront.orders.financial_heading') }}</h2>

                    <dl class="flex flex-col gap-2.5 text-sm tabular-nums">
                        <div class="flex justify-between text-ink-muted">
                            <dt>{{ __('storefront.checkout.subtotal') }}</dt>
                            <dd class="font-bold text-ink">{{ $order->subtotal->formatLocalized() }}</dd>
                        </div>
                        <div class="flex justify-between text-ink-muted">
                            <dt>{{ __('storefront.checkout.discount') }} {{ $order->couponCode ? "({$order->couponCode})" : '' }}</dt>
                            <dd class="font-bold text-emerald-700">-{{ $order->discount->formatLocalized() }}</dd>
                        </div>
                        <div class="flex justify-between text-ink-muted">
                            <dt>{{ __('storefront.checkout.vat') }}</dt>
                            <dd class="font-bold text-ink">{{ $order->tax->formatLocalized() }}</dd>
                        </div>
                        <div class="flex justify-between text-ink-muted">
                            <dt>{{ __('storefront.checkout.shipping') }}</dt>
                            <dd class="font-bold {{ $order->shippingFee->isZero() ? 'text-brand' : 'text-ink' }}">{{ $order->shippingFee->isZero() ? __('storefront.cart.free') : $order->shippingFee->formatLocalized() }}</dd>
                        </div>
                        <div class="border-t border-dashed border-hairline-strong pt-3 mt-1 flex justify-between text-base font-extrabold text-ink">
                            <dt>{{ __('storefront.cart.grand_total') }}</dt>
                            <dd class="text-xl text-brand">{{ $order->total->formatLocalized() }}</dd>
                        </div>
                    </dl>

                    <div class="border-t border-hairline pt-4 mt-1 text-xs text-ink-muted flex flex-col gap-1">
                        <p class="font-extrabold text-ink">{{ __('storefront.orders.shipping_to', ['name' => $order->shippingAddress->recipientName]) }}</p>
                        <p>{{ $order->shippingAddress->line1 }}{{ $order->shippingAddress->line2 ? '، ' . $order->shippingAddress->line2 : '' }}</p>
                        <p>{{ $order->shippingAddress->city }}، {{ $order->shippingAddress->governorate }}، {{ $order->shippingAddress->country }}</p>
                    </div>
                </div>

                @if ($canCancel)
                    <form
                        action="{{ route('storefront.orders.cancel', ['id' => $order->id]) }}"
                        method="POST"
                        class="rounded-3xl border border-rose-200 bg-surface p-5 sm:p-6 flex flex-col gap-3"
                    >
                        @csrf
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-rose-700">{{ __('storefront.orders.cancel_heading') }}</h3>
                        <input
                            type="text"
                            name="reason"
                            required
                            placeholder="{{ __('storefront.orders.cancel_placeholder') }}"
                            class="w-full rounded-xl border border-hairline bg-surface-subtle px-3.5 py-2.5 text-xs text-ink focus:border-rose-600 focus:bg-surface focus:outline-none"
                        />
                        <button
                            type="submit"
                            class="w-full rounded-xl border border-rose-300 bg-rose-50 px-4 py-2.5 text-xs font-bold text-rose-800 hover:bg-rose-100 transition cursor-pointer"
                        >
                            {{ __('storefront.orders.cancel_btn') }}
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</x-storefront.layout>
