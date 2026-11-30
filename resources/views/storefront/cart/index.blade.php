<x-storefront.layout :title="__('storefront.meta.cart_title')">
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="border-b border-stone-200 pb-6 flex items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-stone-900">{{ __('storefront.cart.heading') }}</h1>
                <p class="text-sm text-stone-500 mt-1">{{ __('storefront.cart.subtitle', ['count' => $cart->totalQuantity]) }}</p>
            </div>
            <a href="{{ route('storefront.products.index') }}" class="text-sm font-semibold text-amber-700 hover:text-amber-800 inline-flex items-center gap-1">
                <span class="inline-block rtl:rotate-180">&larr;</span>
                <span>{{ __('storefront.cart.continue_shopping') }}</span>
            </a>
        </div>

        @if ($cart->items === [])
            <div class="mt-8">
                <x-storefront.empty-state
                    :title="__('storefront.cart.empty_title')"
                    :description="__('storefront.cart.empty_desc')"
                    :actionLabel="__('storefront.drawer.browse_catalog')"
                    :actionUrl="route('storefront.products.index')"
                />
            </div>
        @else
            <div class="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-12">
                <div class="lg:col-span-8 flex flex-col gap-4">
                    @foreach ($cart->items as $item)
                        <div class="rounded-2xl border border-stone-200 bg-white p-5 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="flex flex-col gap-1">
                                <a href="{{ route('storefront.products.show', ['slug' => $item->productSlug]) }}" class="text-base font-semibold text-stone-900 hover:text-amber-700 transition">
                                    {{ $item->productName }}
                                </a>
                                <p class="text-xs text-stone-500">
                                    {{ $item->variantName }} &bull; <span class="font-mono" dir="ltr">{{ $item->sku }}</span>
                                </p>
                                <p class="text-xs font-medium text-stone-700 mt-1">
                                    {{ __('storefront.cart.unit_price', ['price' => $item->unitPrice->formatLocalized()]) }}
                                    <span class="text-stone-400">{{ __('storefront.cart.available_note', ['count' => $item->availableQuantity]) }}</span>
                                </p>
                            </div>

                            <div class="flex items-center justify-between sm:justify-end gap-4">
                                <form action="{{ route('storefront.cart.items.update', ['sku' => $item->sku]) }}" method="POST" class="flex items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <label for="qty-{{ $item->sku }}" class="sr-only">{{ __('storefront.catalog.quantity') }}</label>
                                    <input
                                        id="qty-{{ $item->sku }}"
                                        type="number"
                                        name="quantity"
                                        min="1"
                                        max="{{ max(1, $item->availableQuantity) }}"
                                        value="{{ $item->quantity }}"
                                        class="w-20 rounded-xl border border-stone-200 bg-stone-50 px-2.5 py-1.5 text-sm font-semibold text-center focus:border-stone-900 focus:bg-white focus:outline-none"
                                    />
                                    <button type="submit" class="rounded-xl border border-stone-200 px-3 py-1.5 text-xs font-semibold text-stone-700 hover:bg-stone-100 transition cursor-pointer">
                                        {{ __('storefront.cart.update') }}
                                    </button>
                                </form>

                                <div class="text-end min-w-28">
                                    <p class="text-sm font-semibold text-stone-900">{{ $item->lineTotal->formatLocalized() }}</p>
                                    <form action="{{ route('storefront.cart.items.destroy', ['sku' => $item->sku]) }}" method="POST" class="mt-1">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-medium text-rose-600 hover:text-rose-800 cursor-pointer">
                                            {{ __('storefront.cart.remove') }}
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <aside class="lg:col-span-4 flex flex-col gap-5">
                    <div class="rounded-2xl border border-stone-200 bg-white p-6 shadow-2xs flex flex-col gap-4">
                        <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-600">{{ __('storefront.cart.coupon_heading') }}</h2>

                        @if ($cart->appliedCoupon !== null)
                            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 flex items-center justify-between text-xs">
                                <span class="font-semibold text-emerald-900">
                                    {{ __('storefront.cart.applied_coupon') }} <span class="font-mono" dir="ltr">{{ $cart->appliedCoupon->code }}</span>
                                </span>
                                <span class="font-semibold text-emerald-700">-{{ $cart->discount->formatLocalized() }}</span>
                            </div>
                        @endif

                        <form action="{{ route('storefront.cart.coupon.apply') }}" method="POST" class="flex gap-2">
                            @csrf
                            <input
                                type="text"
                                name="code"
                                value="{{ old('code', $cart->appliedCoupon?->code) }}"
                                placeholder="{{ __('storefront.cart.coupon_placeholder') }}"
                                dir="ltr"
                                class="grow rounded-xl border border-stone-200 bg-stone-50 px-3 py-2 text-sm uppercase focus:border-stone-900 focus:bg-white focus:outline-none"
                            />
                            <button type="submit" class="rounded-xl bg-stone-900 px-4 py-2 text-xs font-semibold text-white hover:bg-stone-800 transition cursor-pointer">
                                {{ __('storefront.cart.apply') }}
                            </button>
                        </form>
                    </div>

                    <div class="rounded-2xl border border-stone-200 bg-white p-6 shadow-2xs flex flex-col gap-4">
                        <h2 class="text-sm font-semibold uppercase tracking-wider text-stone-600">{{ __('storefront.cart.pipeline_heading') }}</h2>

                        <dl class="flex flex-col gap-2.5 text-sm">
                            <div class="flex items-center justify-between text-stone-600">
                                <dt>{{ __('storefront.cart.stage_subtotal') }}</dt>
                                <dd class="font-medium text-stone-900">{{ $cart->subtotal->formatLocalized() }}</dd>
                            </div>

                            <div class="flex items-center justify-between text-stone-600">
                                <dt>{{ __('storefront.cart.stage_discount') }}</dt>
                                <dd class="font-medium {{ $cart->discount->isZero() ? 'text-stone-500' : 'text-emerald-700' }}">
                                    -{{ $cart->discount->formatLocalized() }}
                                </dd>
                            </div>

                            <div class="flex items-center justify-between text-stone-600">
                                <dt>{{ __('storefront.cart.stage_vat') }}</dt>
                                <dd class="font-medium text-stone-900">{{ $cart->tax->formatLocalized() }}</dd>
                            </div>

                            <div class="flex items-center justify-between text-stone-600">
                                <dt>{{ __('storefront.cart.stage_shipping') }}</dt>
                                <dd class="font-medium {{ $cart->shippingFee->isZero() ? 'text-emerald-700' : 'text-stone-900' }}">
                                    {{ $cart->shippingFee->isZero() ? __('storefront.cart.free') : $cart->shippingFee->formatLocalized() }}
                                </dd>
                            </div>

                            <div class="border-t border-stone-200 pt-3 mt-1 flex items-center justify-between">
                                <dt class="text-base font-semibold text-stone-900">{{ __('storefront.cart.grand_total') }}</dt>
                                <dd class="text-lg font-semibold text-stone-900">{{ $cart->total->formatLocalized() }}</dd>
                            </div>
                        </dl>

                        <a
                            href="{{ route('storefront.checkout.index') }}"
                            class="mt-2 inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-stone-900 px-5 py-3 text-sm font-semibold text-white hover:bg-stone-800 transition"
                        >
                            <span>{{ __('storefront.cart.proceed_checkout') }}</span>
                            <span class="inline-block rtl:rotate-180">&rarr;</span>
                        </a>
                    </div>
                </aside>
            </div>
        @endif
    </div>
</x-storefront.layout>
