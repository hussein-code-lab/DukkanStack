<x-storefront.layout :title="__('storefront.meta.checkout_title')">
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        {{-- 3-Step Checkout Header --}}
        <div class="border-b border-hairline pb-6 flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div>
                <ol class="flex flex-wrap items-center gap-2 text-xs font-bold mb-3 tabular-nums">
                    <li class="inline-flex items-center gap-1.5 text-brand">
                        <span class="inline-flex h-5 w-5 items-center justify-center rounded-full bg-brand text-white text-[10px]">&#10003;</span>
                        <a href="{{ route('storefront.cart.show') }}" class="hover:underline">{{ __('storefront.checkout.step_bag') }}</a>
                    </li>
                    <li class="text-ink-faint">/</li>
                    <li class="inline-flex items-center gap-1.5 text-ink">
                        <span class="inline-flex h-5 w-5 items-center justify-center rounded-full bg-accent-warm text-white text-[10px]">2</span>
                        <span>{{ __('storefront.checkout.step_checkout') }}</span>
                    </li>
                    <li class="text-ink-faint">/</li>
                    <li class="inline-flex items-center gap-1.5 text-ink-faint">
                        <span class="inline-flex h-5 w-5 items-center justify-center rounded-full bg-hairline text-ink-muted text-[10px]">3</span>
                        <span>{{ __('storefront.checkout.step_confirm') }}</span>
                    </li>
                </ol>

                <h1 class="text-3xl font-extrabold tracking-tight text-ink">{{ __('storefront.checkout.heading') }}</h1>
                <p class="text-sm text-ink-muted mt-1">{{ __('storefront.checkout.subtitle') }}</p>
            </div>

            <a href="{{ route('storefront.cart.show') }}" class="text-sm font-bold text-brand hover:text-brand-hover inline-flex items-center gap-1">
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
                {{-- 1. Contact Section --}}
                <section class="rounded-3xl border border-hairline bg-surface p-6 sm:p-7 shadow-2xs flex flex-col gap-4">
                    <h2 class="text-base font-extrabold text-ink">{{ __('storefront.checkout.contact_section') }}</h2>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="customer_email" class="block text-xs font-bold text-ink-muted mb-1.5">{{ __('storefront.checkout.email_label') }}</label>
                            <input
                                id="customer_email"
                                type="email"
                                name="customer_email"
                                value="{{ old('customer_email', $authUserEmail ?? '') }}"
                                required
                                dir="ltr"
                                placeholder="you@example.com"
                                class="w-full rounded-xl border border-hairline bg-surface-subtle px-3.5 py-2.5 text-sm text-ink focus:border-brand focus:bg-surface focus:outline-none transition"
                            />
                        </div>
                        <div>
                            <label for="customer_phone" class="block text-xs font-bold text-ink-muted mb-1.5">{{ __('storefront.checkout.phone_label') }}</label>
                            <input
                                id="customer_phone"
                                type="text"
                                name="customer_phone"
                                value="{{ old('customer_phone', $customerProfile?->phone ?? '') }}"
                                required
                                dir="ltr"
                                placeholder="+201012345678"
                                class="w-full rounded-xl border border-hairline bg-surface-subtle px-3.5 py-2.5 text-sm text-ink focus:border-brand focus:bg-surface focus:outline-none transition tabular-nums"
                            />
                        </div>
                    </div>
                </section>

                {{-- 2. Egyptian Shipping Address --}}
                <section class="rounded-3xl border border-hairline bg-surface p-6 sm:p-7 shadow-2xs flex flex-col gap-4">
                    <h2 class="text-base font-extrabold text-ink">{{ __('storefront.checkout.address_section') }}</h2>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="recipient_name" class="block text-xs font-bold text-ink-muted mb-1.5">{{ __('storefront.checkout.recipient_label') }}</label>
                            <input
                                id="recipient_name"
                                type="text"
                                name="recipient_name"
                                value="{{ old('recipient_name', $authUserName ?? '') }}"
                                required
                                class="w-full rounded-xl border border-hairline bg-surface-subtle px-3.5 py-2.5 text-sm text-ink focus:border-brand focus:bg-surface focus:outline-none transition"
                            />
                        </div>

                        <div class="sm:col-span-2">
                            <label for="line1" class="block text-xs font-bold text-ink-muted mb-1.5">{{ __('storefront.checkout.line1_label') }}</label>
                            <input
                                id="line1"
                                type="text"
                                name="line1"
                                value="{{ old('line1', $customerProfile?->defaultShippingAddress?->line1 ?? '') }}"
                                required
                                placeholder="{{ __('storefront.checkout.line1_placeholder') }}"
                                class="w-full rounded-xl border border-hairline bg-surface-subtle px-3.5 py-2.5 text-sm text-ink focus:border-brand focus:bg-surface focus:outline-none transition"
                            />
                        </div>

                        <div class="sm:col-span-2">
                            <label for="line2" class="block text-xs font-bold text-ink-muted mb-1.5">{{ __('storefront.checkout.line2_label') }}</label>
                            <input
                                id="line2"
                                type="text"
                                name="line2"
                                value="{{ old('line2', $customerProfile?->defaultShippingAddress?->line2 ?? '') }}"
                                class="w-full rounded-xl border border-hairline bg-surface-subtle px-3.5 py-2.5 text-sm text-ink focus:border-brand focus:bg-surface focus:outline-none transition"
                            />
                        </div>

                        <div>
                            <label for="city" class="block text-xs font-bold text-ink-muted mb-1.5">{{ __('storefront.checkout.city_label') }}</label>
                            <input
                                id="city"
                                type="text"
                                name="city"
                                value="{{ old('city', $customerProfile?->defaultShippingAddress?->city ?? (app()->getLocale() === 'ar' ? 'القاهرة' : 'Cairo')) }}"
                                required
                                class="w-full rounded-xl border border-hairline bg-surface-subtle px-3.5 py-2.5 text-sm text-ink focus:border-brand focus:bg-surface focus:outline-none transition"
                            />
                        </div>

                        <div>
                            <label for="governorate" class="block text-xs font-bold text-ink-muted mb-1.5">{{ __('storefront.checkout.governorate_label') }}</label>
                            <input
                                id="governorate"
                                type="text"
                                name="governorate"
                                value="{{ old('governorate', $customerProfile?->defaultShippingAddress?->governorate ?? (app()->getLocale() === 'ar' ? 'القاهرة' : 'Cairo')) }}"
                                required
                                class="w-full rounded-xl border border-hairline bg-surface-subtle px-3.5 py-2.5 text-sm text-ink focus:border-brand focus:bg-surface focus:outline-none transition"
                            />
                        </div>

                        <div>
                            <label for="postal_code" class="block text-xs font-bold text-ink-muted mb-1.5">{{ __('storefront.checkout.postal_label') }}</label>
                            <input
                                id="postal_code"
                                type="text"
                                name="postal_code"
                                value="{{ old('postal_code', $customerProfile?->defaultShippingAddress?->postalCode ?? '') }}"
                                dir="ltr"
                                class="w-full rounded-xl border border-hairline bg-surface-subtle px-3.5 py-2.5 text-sm text-ink focus:border-brand focus:bg-surface focus:outline-none transition tabular-nums"
                            />
                        </div>
                    </div>
                </section>

                {{-- 3. Tactile Payment Gateway Cards --}}
                <section class="rounded-3xl border border-hairline bg-surface p-6 sm:p-7 shadow-2xs flex flex-col gap-4">
                    <h2 class="text-base font-extrabold text-ink">{{ __('storefront.checkout.payment_section') }}</h2>
                    <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                        <label
                            x-bind:class="gateway === 'fawaterak' ? 'border-brand bg-brand-tint/60 ring-2 ring-brand/15' : 'border-hairline bg-surface-subtle/60 hover:border-brand/40'"
                            class="rounded-2xl border p-4 cursor-pointer flex flex-col justify-between gap-2 transition"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex flex-col gap-1">
                                    <span class="inline-flex w-fit items-center rounded-full bg-brand px-2 py-0.5 text-[10px] font-bold text-white">
                                        {{ __('storefront.checkout.recommended_badge') }}
                                    </span>
                                    <span class="text-sm font-extrabold text-ink">{{ __('storefront.checkout.fawaterak_title') }}</span>
                                </div>
                                <input type="radio" name="gateway" value="fawaterak" x-model="gateway" class="mt-1 text-brand focus:ring-brand" />
                            </div>
                            <span class="text-xs text-ink-muted leading-relaxed">{{ __('storefront.checkout.fawaterak_desc') }}</span>
                        </label>

                        <label
                            x-bind:class="gateway === 'cod' ? 'border-brand bg-brand-tint/60 ring-2 ring-brand/15' : 'border-hairline bg-surface-subtle/60 hover:border-brand/40'"
                            class="rounded-2xl border p-4 cursor-pointer flex flex-col justify-between gap-2 transition"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex flex-col gap-1">
                                    <span class="inline-flex w-fit items-center rounded-full bg-accent-tint border border-accent-border px-2 py-0.5 text-[10px] font-bold text-accent">
                                        {{ __('storefront.checkout.doorstep_badge') }}
                                    </span>
                                    <span class="text-sm font-extrabold text-ink">{{ __('storefront.checkout.cod_title') }}</span>
                                </div>
                                <input type="radio" name="gateway" value="cod" x-model="gateway" class="mt-1 text-brand focus:ring-brand" />
                            </div>
                            <span class="text-xs text-ink-muted leading-relaxed">{{ __('storefront.checkout.cod_desc') }}</span>
                        </label>
                    </div>
                </section>
            </div>

            {{-- Order Review Receipt Sidebar --}}
            <aside class="lg:col-span-5">
                <div class="sticky top-24 rounded-3xl border border-hairline bg-surface p-6 sm:p-7 shadow-2xs flex flex-col gap-5">
                    <h2 class="text-base font-extrabold text-ink tabular-nums">{{ __('storefront.checkout.review_heading', ['count' => $cart->totalQuantity]) }}</h2>

                    <div class="divide-y divide-hairline max-h-72 overflow-y-auto">
                        @foreach ($cart->items as $item)
                            <div x-data="{ revImgFailed: false }" class="py-3 flex items-center justify-between gap-3 text-sm">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="h-12 w-12 shrink-0 overflow-hidden rounded-xl border border-hairline bg-surface-subtle flex items-center justify-center">
                                        @if ($item->productImageUrl)
                                            <img
                                                x-show="!revImgFailed"
                                                x-on:error="revImgFailed = true"
                                                src="{{ $item->productImageUrl }}"
                                                alt="{{ $item->productName }}"
                                                class="h-full w-full object-cover"
                                            />
                                        @endif
                                        <span x-show="{{ $item->productImageUrl ? 'revImgFailed' : 'true' }}" class="text-[10px] font-bold text-brand">D</span>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-bold text-ink truncate">{{ $item->productName }}</p>
                                        <p class="text-xs text-ink-muted tabular-nums">{{ $item->variantName }} &times; {{ $item->quantity }}</p>
                                    </div>
                                </div>
                                <span class="font-extrabold text-ink shrink-0 tabular-nums">{{ $item->lineTotal->formatLocalized() }}</span>
                            </div>
                        @endforeach
                    </div>

                    <dl class="border-t border-hairline pt-4 flex flex-col gap-2.5 text-sm tabular-nums">
                        <div class="flex justify-between text-ink-muted">
                            <dt>{{ __('storefront.checkout.subtotal') }}</dt>
                            <dd class="font-bold text-ink">{{ $cart->subtotal->formatLocalized() }}</dd>
                        </div>
                        <div class="flex justify-between text-ink-muted">
                            <dt>{{ __('storefront.checkout.discount') }} {{ $cart->appliedCoupon ? "({$cart->appliedCoupon->code})" : '' }}</dt>
                            <dd class="font-bold text-emerald-700">-{{ $cart->discount->formatLocalized() }}</dd>
                        </div>
                        <div class="flex justify-between text-ink-muted">
                            <dt>{{ __('storefront.checkout.vat') }}</dt>
                            <dd class="font-bold text-ink">{{ $cart->tax->formatLocalized() }}</dd>
                        </div>
                        <div class="flex justify-between text-ink-muted">
                            <dt>{{ __('storefront.checkout.shipping') }}</dt>
                            <dd class="font-bold {{ $cart->shippingFee->isZero() ? 'text-brand' : 'text-ink' }}">{{ $cart->shippingFee->isZero() ? __('storefront.cart.free') : $cart->shippingFee->formatLocalized() }}</dd>
                        </div>
                        <div class="border-t border-dashed border-hairline-strong pt-3.5 mt-1 flex justify-between text-base font-extrabold text-ink">
                            <dt>{{ __('storefront.checkout.total_due') }}</dt>
                            <dd class="text-xl text-brand">{{ $cart->total->formatLocalized() }}</dd>
                        </div>
                    </dl>

                    <button
                        type="submit"
                        class="w-full rounded-xl bg-brand px-6 py-3.5 text-sm font-bold text-white shadow-sm hover:bg-brand-hover transition cursor-pointer tabular-nums"
                    >
                        {{ __('storefront.checkout.place_order_btn', ['total' => $cart->total->formatLocalized()]) }}
                    </button>
                </div>
            </aside>
        </form>
    </div>
</x-storefront.layout>
