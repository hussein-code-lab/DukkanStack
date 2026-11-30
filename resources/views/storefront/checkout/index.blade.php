<x-storefront.layout :title="__('storefront.meta.checkout_title')">
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="border-b border-stone-200 pb-6 flex items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight text-stone-900">{{ __('storefront.checkout.heading') }}</h1>
                <p class="text-sm text-stone-500 mt-1">{{ __('storefront.checkout.subtitle') }}</p>
            </div>
            <a href="{{ route('storefront.cart.show') }}" class="text-sm font-semibold text-stone-600 hover:text-stone-900 inline-flex items-center gap-1">
                <span class="inline-block rtl:rotate-180">&larr;</span>
                <span>{{ __('storefront.checkout.back_to_bag') }}</span>
            </a>
        </div>

        @if ($errors->any())
            <div class="mt-6">
                <x-storefront.alert type="error">
                    <ul class="list-disc ps-5 text-xs flex flex-col gap-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-storefront.alert>
            </div>
        @endif

        <form
            action="{{ route('storefront.checkout.store') }}"
            method="POST"
            x-data="{ gateway: '{{ old('gateway', 'fawaterak') }}' }"
            class="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-12"
        >
            @csrf

            <div class="lg:col-span-7 flex flex-col gap-6">
                <section class="rounded-2xl border border-stone-200 bg-white p-6 shadow-2xs flex flex-col gap-4">
                    <h2 class="text-base font-semibold text-stone-900">{{ __('storefront.checkout.contact_section') }}</h2>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="customer_email" class="block text-xs font-semibold text-stone-700 mb-1">{{ __('storefront.checkout.email_label') }}</label>
                            <input
                                id="customer_email"
                                type="email"
                                name="customer_email"
                                value="{{ old('customer_email', $authUserEmail ?? '') }}"
                                required
                                dir="ltr"
                                placeholder="you@example.com"
                                class="w-full rounded-xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm focus:border-stone-900 focus:bg-white focus:outline-none"
                            />
                        </div>
                        <div>
                            <label for="customer_phone" class="block text-xs font-semibold text-stone-700 mb-1">{{ __('storefront.checkout.phone_label') }}</label>
                            <input
                                id="customer_phone"
                                type="text"
                                name="customer_phone"
                                value="{{ old('customer_phone') }}"
                                required
                                dir="ltr"
                                placeholder="+201012345678"
                                class="w-full rounded-xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm focus:border-stone-900 focus:bg-white focus:outline-none"
                            />
                        </div>
                    </div>
                </section>

                <section class="rounded-2xl border border-stone-200 bg-white p-6 shadow-2xs flex flex-col gap-4">
                    <h2 class="text-base font-semibold text-stone-900">{{ __('storefront.checkout.address_section') }}</h2>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="recipient_name" class="block text-xs font-semibold text-stone-700 mb-1">{{ __('storefront.checkout.recipient_label') }}</label>
                            <input
                                id="recipient_name"
                                type="text"
                                name="recipient_name"
                                value="{{ old('recipient_name', $authUserName ?? '') }}"
                                required
                                class="w-full rounded-xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm focus:border-stone-900 focus:bg-white focus:outline-none"
                            />
                        </div>

                        <div class="sm:col-span-2">
                            <label for="line1" class="block text-xs font-semibold text-stone-700 mb-1">{{ __('storefront.checkout.line1_label') }}</label>
                            <input
                                id="line1"
                                type="text"
                                name="line1"
                                value="{{ old('line1') }}"
                                required
                                placeholder="{{ __('storefront.checkout.line1_placeholder') }}"
                                class="w-full rounded-xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm focus:border-stone-900 focus:bg-white focus:outline-none"
                            />
                        </div>

                        <div class="sm:col-span-2">
                            <label for="line2" class="block text-xs font-semibold text-stone-700 mb-1">{{ __('storefront.checkout.line2_label') }}</label>
                            <input
                                id="line2"
                                type="text"
                                name="line2"
                                value="{{ old('line2') }}"
                                class="w-full rounded-xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm focus:border-stone-900 focus:bg-white focus:outline-none"
                            />
                        </div>

                        <div>
                            <label for="city" class="block text-xs font-semibold text-stone-700 mb-1">{{ __('storefront.checkout.city_label') }}</label>
                            <input
                                id="city"
                                type="text"
                                name="city"
                                value="{{ old('city', 'القاهرة') }}"
                                required
                                class="w-full rounded-xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm focus:border-stone-900 focus:bg-white focus:outline-none"
                            />
                        </div>

                        <div>
                            <label for="governorate" class="block text-xs font-semibold text-stone-700 mb-1">{{ __('storefront.checkout.governorate_label') }}</label>
                            <input
                                id="governorate"
                                type="text"
                                name="governorate"
                                value="{{ old('governorate', 'القاهرة') }}"
                                required
                                class="w-full rounded-xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm focus:border-stone-900 focus:bg-white focus:outline-none"
                            />
                        </div>

                        <div>
                            <label for="postal_code" class="block text-xs font-semibold text-stone-700 mb-1">{{ __('storefront.checkout.postal_label') }}</label>
                            <input
                                id="postal_code"
                                type="text"
                                name="postal_code"
                                value="{{ old('postal_code') }}"
                                dir="ltr"
                                class="w-full rounded-xl border border-stone-200 bg-stone-50 px-3.5 py-2.5 text-sm focus:border-stone-900 focus:bg-white focus:outline-none"
                            />
                        </div>
                    </div>
                </section>

                <section class="rounded-2xl border border-stone-200 bg-white p-6 shadow-2xs flex flex-col gap-4">
                    <h2 class="text-base font-semibold text-stone-900">{{ __('storefront.checkout.payment_section') }}</h2>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <label
                            x-bind:class="gateway === 'fawaterak' ? 'border-stone-900 bg-amber-50/40 ring-2 ring-stone-900/10' : 'border-stone-200 bg-stone-50/60 hover:border-stone-300'"
                            class="rounded-xl border p-4 cursor-pointer flex flex-col gap-1 transition"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-semibold text-stone-900">{{ __('storefront.checkout.fawaterak_title') }}</span>
                                <input type="radio" name="gateway" value="fawaterak" x-model="gateway" class="text-stone-900 focus:ring-stone-900" />
                            </div>
                            <span class="text-xs text-stone-600">{{ __('storefront.checkout.fawaterak_desc') }}</span>
                        </label>

                        <label
                            x-bind:class="gateway === 'cod' ? 'border-stone-900 bg-amber-50/40 ring-2 ring-stone-900/10' : 'border-stone-200 bg-stone-50/60 hover:border-stone-300'"
                            class="rounded-xl border p-4 cursor-pointer flex flex-col gap-1 transition"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-semibold text-stone-900">{{ __('storefront.checkout.cod_title') }}</span>
                                <input type="radio" name="gateway" value="cod" x-model="gateway" class="text-stone-900 focus:ring-stone-900" />
                            </div>
                            <span class="text-xs text-stone-600">{{ __('storefront.checkout.cod_desc') }}</span>
                        </label>
                    </div>
                </section>
            </div>

            <aside class="lg:col-span-5">
                <div class="sticky top-24 rounded-2xl border border-stone-200 bg-white p-6 shadow-2xs flex flex-col gap-5">
                    <h2 class="text-base font-semibold text-stone-900">{{ __('storefront.checkout.review_heading', ['count' => $cart->totalQuantity]) }}</h2>

                    <div class="divide-y divide-stone-100 max-h-72 overflow-y-auto">
                        @foreach ($cart->items as $item)
                            <div class="py-3 flex items-start justify-between gap-3 text-sm">
                                <div>
                                    <p class="font-medium text-stone-900">{{ $item->productName }}</p>
                                    <p class="text-xs text-stone-500">{{ $item->variantName }} &times; {{ $item->quantity }}</p>
                                </div>
                                <span class="font-semibold text-stone-900 shrink-0">{{ $item->lineTotal->formatLocalized() }}</span>
                            </div>
                        @endforeach
                    </div>

                    <dl class="border-t border-stone-200 pt-4 flex flex-col gap-2 text-sm">
                        <div class="flex justify-between text-stone-600">
                            <dt>{{ __('storefront.checkout.subtotal') }}</dt>
                            <dd class="font-medium text-stone-900">{{ $cart->subtotal->formatLocalized() }}</dd>
                        </div>
                        <div class="flex justify-between text-stone-600">
                            <dt>{{ __('storefront.checkout.discount') }} {{ $cart->appliedCoupon ? "({$cart->appliedCoupon->code})" : '' }}</dt>
                            <dd class="font-medium text-emerald-700">-{{ $cart->discount->formatLocalized() }}</dd>
                        </div>
                        <div class="flex justify-between text-stone-600">
                            <dt>{{ __('storefront.checkout.vat') }}</dt>
                            <dd class="font-medium text-stone-900">{{ $cart->tax->formatLocalized() }}</dd>
                        </div>
                        <div class="flex justify-between text-stone-600">
                            <dt>{{ __('storefront.checkout.shipping') }}</dt>
                            <dd class="font-medium text-stone-900">{{ $cart->shippingFee->isZero() ? __('storefront.cart.free') : $cart->shippingFee->formatLocalized() }}</dd>
                        </div>
                        <div class="border-t border-stone-200 pt-3 mt-1 flex justify-between text-base font-semibold text-stone-900">
                            <dt>{{ __('storefront.checkout.total_due') }}</dt>
                            <dd>{{ $cart->total->formatLocalized() }}</dd>
                        </div>
                    </dl>

                    <button
                        type="submit"
                        class="w-full rounded-xl bg-stone-900 px-6 py-3.5 text-sm font-semibold text-white shadow-xs hover:bg-stone-800 transition cursor-pointer"
                    >
                        {{ __('storefront.checkout.place_order_btn', ['total' => $cart->total->formatLocalized()]) }}
                    </button>
                </div>
            </aside>
        </form>
    </div>
</x-storefront.layout>
