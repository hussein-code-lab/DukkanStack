@php
    use DukkanStack\Modules\Order\Enums\OrderStatus;
    use DukkanStack\Modules\Payment\Enums\PaymentStatus;
@endphp

<x-storefront.layout :title="__('storefront.meta.order_title', ['number' => $order->orderNumber])">
    <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8 flex flex-col gap-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-stone-200 pb-6">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-amber-700">{{ __('storefront.orders.eyebrow') }}</p>
                <h1 class="text-2xl sm:text-3xl font-semibold tracking-tight text-stone-900 mt-1 font-mono" dir="ltr">
                    {{ $order->orderNumber }}
                </h1>
                <p class="text-xs text-stone-500 mt-1">
                    {{ __('storefront.orders.confirmation_sent') }} <span class="font-medium text-stone-700" dir="ltr">{{ $order->customerEmail }}</span>
                </p>
            </div>

            <a
                href="{{ route('storefront.products.index') }}"
                class="inline-flex w-fit items-center justify-center gap-1 rounded-xl border border-stone-300 bg-white px-4 py-2 text-xs font-semibold text-stone-900 hover:bg-stone-50 transition"
            >
                <span>{{ __('storefront.orders.continue_shopping') }}</span>
                <span class="inline-block rtl:rotate-180">&rarr;</span>
            </a>
        </div>

        <x-storefront.order-timeline :order="$order" />

        @if ($order->status === OrderStatus::Pending && $payment !== null && $payment->gateway === 'fawaterak' && $payment->status === PaymentStatus::Pending)
            <div class="rounded-2xl border border-amber-300 bg-amber-50/80 p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-5">
                <div class="flex flex-col gap-1">
                    <span class="text-xs font-semibold uppercase tracking-wider text-amber-900">{{ __('storefront.orders.fawaterak_sandbox_badge') }}</span>
                    <p class="text-sm font-semibold text-stone-900">
                        {{ __('storefront.orders.awaiting_payment', ['amount' => $payment->amount->formatLocalized()]) }}
                    </p>
                    <p class="text-xs text-stone-700">
                        {{ __('storefront.orders.webhook_hint', ['ref' => (string) $payment->providerReference]) }}
                    </p>
                </div>

                <form action="{{ route('storefront.orders.demo-pay', ['id' => $order->id]) }}" method="POST" class="shrink-0">
                    @csrf
                    <button
                        type="submit"
                        class="rounded-xl bg-stone-900 px-5 py-3 text-xs font-semibold text-amber-400 shadow-xs hover:bg-stone-800 transition cursor-pointer inline-flex items-center gap-1.5"
                    >
                        <span>{{ __('storefront.orders.complete_demo_payment') }}</span>
                        <span class="inline-block rtl:rotate-180">&rarr;</span>
                    </button>
                </form>
            </div>
        @endif

        @if ($shipment !== null)
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50/60 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-emerald-800">{{ __('storefront.orders.shipment_heading') }}</p>
                    <p class="text-sm font-semibold text-stone-900 mt-0.5">
                        {{ __('storefront.orders.carrier_tracking', ['carrier' => strtoupper($shipment->provider)]) }}
                        <span class="font-mono" dir="ltr">{{ $shipment->trackingNumber }}</span>
                    </p>
                </div>
                <span class="rounded-full bg-emerald-600 px-3 py-1 text-xs font-semibold text-white w-fit">
                    {{ __('admin.enums.shipment_status.' . $shipment->status->value) }}
                </span>
            </div>
        @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
            <div class="lg:col-span-7 rounded-2xl border border-stone-200 bg-white p-6 shadow-2xs flex flex-col gap-4">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-600">{{ __('storefront.orders.items_heading') }}</h2>

                <div class="divide-y divide-stone-100">
                    @foreach ($order->items as $item)
                        <div class="py-3.5 flex items-start justify-between gap-4 text-sm">
                            <div>
                                <p class="font-semibold text-stone-900">{{ $item->productName }}</p>
                                <p class="text-xs text-stone-500">{{ $item->variantName }} &bull; <span class="font-mono" dir="ltr">{{ $item->sku }}</span></p>
                                <p class="text-xs text-stone-600 mt-0.5">{{ $item->quantity }} &times; {{ $item->unitPrice->formatLocalized() }}</p>
                            </div>
                            <p class="font-semibold text-stone-900 shrink-0">{{ $item->totalPrice->formatLocalized() }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="lg:col-span-5 flex flex-col gap-6">
                <div class="rounded-2xl border border-stone-200 bg-white p-6 shadow-2xs flex flex-col gap-3">
                    <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-600">{{ __('storefront.orders.financial_heading') }}</h2>

                    <dl class="flex flex-col gap-2 text-sm">
                        <div class="flex justify-between text-stone-600">
                            <dt>{{ __('storefront.checkout.subtotal') }}</dt>
                            <dd class="font-medium text-stone-900">{{ $order->subtotal->formatLocalized() }}</dd>
                        </div>
                        <div class="flex justify-between text-stone-600">
                            <dt>{{ __('storefront.checkout.discount') }} {{ $order->couponCode ? "({$order->couponCode})" : '' }}</dt>
                            <dd class="font-medium text-emerald-700">-{{ $order->discount->formatLocalized() }}</dd>
                        </div>
                        <div class="flex justify-between text-stone-600">
                            <dt>{{ __('storefront.checkout.vat') }}</dt>
                            <dd class="font-medium text-stone-900">{{ $order->tax->formatLocalized() }}</dd>
                        </div>
                        <div class="flex justify-between text-stone-600">
                            <dt>{{ __('storefront.checkout.shipping') }}</dt>
                            <dd class="font-medium text-stone-900">{{ $order->shippingFee->isZero() ? __('storefront.cart.free') : $order->shippingFee->formatLocalized() }}</dd>
                        </div>
                        <div class="border-t border-stone-200 pt-2.5 mt-1 flex justify-between text-base font-semibold text-stone-900">
                            <dt>{{ __('storefront.cart.grand_total') }}</dt>
                            <dd>{{ $order->total->formatLocalized() }}</dd>
                        </div>
                    </dl>

                    <div class="border-t border-stone-100 pt-3 mt-1 text-xs text-stone-600 flex flex-col gap-1">
                        <p class="font-semibold text-stone-900">{{ __('storefront.orders.shipping_to', ['name' => $order->shippingAddress->recipientName]) }}</p>
                        <p>{{ $order->shippingAddress->line1 }}{{ $order->shippingAddress->line2 ? '، ' . $order->shippingAddress->line2 : '' }}</p>
                        <p>{{ $order->shippingAddress->city }}، {{ $order->shippingAddress->governorate }}، {{ $order->shippingAddress->country }}</p>
                    </div>
                </div>

                @if ($canCancel)
                    <form
                        action="{{ route('storefront.orders.cancel', ['id' => $order->id]) }}"
                        method="POST"
                        class="rounded-2xl border border-rose-200 bg-white p-5 flex flex-col gap-3"
                    >
                        @csrf
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-rose-700">{{ __('storefront.orders.cancel_heading') }}</h3>
                        <input
                            type="text"
                            name="reason"
                            required
                            placeholder="{{ __('storefront.orders.cancel_placeholder') }}"
                            class="w-full rounded-xl border border-stone-200 bg-stone-50 px-3 py-2 text-xs focus:border-rose-600 focus:bg-white focus:outline-none"
                        />
                        <button
                            type="submit"
                            class="w-full rounded-xl border border-rose-300 bg-rose-50 px-4 py-2 text-xs font-semibold text-rose-800 hover:bg-rose-100 transition cursor-pointer"
                        >
                            {{ __('storefront.orders.cancel_btn') }}
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</x-storefront.layout>
