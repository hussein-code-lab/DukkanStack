@php
    $address = $profile->defaultShippingAddress;
@endphp

<x-storefront.layout :title="__('storefront.account.profile_meta_title')">
    <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8 flex flex-col gap-8">
        {{-- Shared Account Header & Navigation Tabs --}}
        <div class="border-b border-hairline pb-6 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <p class="text-xs font-extrabold uppercase tracking-wider text-brand">{{ __('storefront.account.eyebrow') }}</p>
                <h1 class="text-3xl font-extrabold tracking-tight text-ink mt-1">
                    {{ __('storefront.account.welcome_heading', ['name' => $profile->name]) }}
                </h1>
                @if ($profile->createdAt)
                    <p class="text-xs text-ink-muted mt-1 tabular-nums">
                        {{ __('storefront.account.member_since', ['date' => $profile->createdAt->format('Y-m-d')]) }}
                    </p>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('storefront.account.index') }}"
                    class="rounded-xl bg-brand px-4 py-2 text-xs font-bold text-white shadow-2xs"
                >
                    {{ __('storefront.account.nav_profile') }}
                </a>
                <a
                    href="{{ route('storefront.account.orders') }}"
                    class="rounded-xl border border-hairline bg-surface px-4 py-2 text-xs font-bold text-ink hover:border-brand hover:text-brand transition"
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

        {{-- 3 Customer Account KPI Cards --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-3xl border border-hairline bg-surface p-6 shadow-2xs">
                <p class="text-xs font-bold uppercase tracking-wider text-ink-muted">{{ __('storefront.account.stat_total_orders') }}</p>
                <p class="text-3xl font-extrabold text-ink mt-2 tabular-nums">{{ $stats->totalOrders }}</p>
            </div>

            <div class="rounded-3xl border border-hairline bg-surface p-6 shadow-2xs">
                <p class="text-xs font-bold uppercase tracking-wider text-ink-muted">{{ __('storefront.account.stat_active_orders') }}</p>
                <p class="text-3xl font-extrabold text-accent mt-2 tabular-nums">{{ $stats->activeOrders }}</p>
            </div>

            <div class="rounded-3xl border border-hairline bg-surface p-6 shadow-2xs">
                <p class="text-xs font-bold uppercase tracking-wider text-ink-muted">{{ __('storefront.account.stat_total_spent') }}</p>
                <p class="text-3xl font-extrabold text-brand mt-2 tabular-nums">{{ $stats->totalSpent->formatLocalized() }}</p>
            </div>
        </div>

        @if ($errors->any())
            <x-storefront.alert type="error">
                <ul class="list-disc ps-5 text-xs flex flex-col gap-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-storefront.alert>
        @endif

        <div class="grid grid-cols-1 gap-8 lg:grid-cols-12">
            {{-- Profile & Default Address Form --}}
            <form
                action="{{ route('storefront.account.update') }}"
                method="POST"
                class="lg:col-span-7 rounded-3xl border border-hairline bg-surface p-6 sm:p-8 shadow-2xs flex flex-col gap-6"
            >
                @csrf
                @method('PATCH')

                <div class="flex flex-col gap-4">
                    <h2 class="text-base font-extrabold text-ink">{{ __('storefront.account.profile_section_title') }}</h2>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="acc_name" class="block text-xs font-bold text-ink-muted mb-1.5">{{ __('storefront.auth.name_label') }}</label>
                            <input
                                id="acc_name"
                                type="text"
                                name="name"
                                value="{{ old('name', $profile->name) }}"
                                required
                                class="w-full rounded-xl border border-hairline bg-surface-subtle px-3.5 py-2.5 text-sm text-ink focus:border-brand focus:bg-surface focus:outline-none transition"
                            />
                        </div>

                        <div>
                            <label for="acc_email" class="block text-xs font-bold text-ink-muted mb-1.5">{{ __('storefront.auth.email_label') }}</label>
                            <input
                                id="acc_email"
                                type="email"
                                name="email"
                                value="{{ old('email', $profile->email) }}"
                                required
                                dir="ltr"
                                class="w-full rounded-xl border border-hairline bg-surface-subtle px-3.5 py-2.5 text-sm text-ink focus:border-brand focus:bg-surface focus:outline-none transition"
                            />
                        </div>

                        <div>
                            <label for="acc_phone" class="block text-xs font-bold text-ink-muted mb-1.5">{{ __('storefront.checkout.phone_label') }}</label>
                            <input
                                id="acc_phone"
                                type="text"
                                name="phone"
                                value="{{ old('phone', $profile->phone ?? '') }}"
                                dir="ltr"
                                placeholder="+201012345678"
                                class="w-full rounded-xl border border-hairline bg-surface-subtle px-3.5 py-2.5 text-sm text-ink focus:border-brand focus:bg-surface focus:outline-none transition tabular-nums"
                            />
                        </div>
                    </div>
                </div>

                <div class="border-t border-hairline pt-6 flex flex-col gap-4">
                    <h2 class="text-base font-extrabold text-ink">{{ __('storefront.account.address_section_title') }}</h2>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="acc_line1" class="block text-xs font-bold text-ink-muted mb-1.5">{{ __('storefront.checkout.line1_label') }}</label>
                            <input
                                id="acc_line1"
                                type="text"
                                name="line1"
                                value="{{ old('line1', $address?->line1 ?? '') }}"
                                placeholder="{{ __('storefront.checkout.line1_placeholder') }}"
                                class="w-full rounded-xl border border-hairline bg-surface-subtle px-3.5 py-2.5 text-sm text-ink focus:border-brand focus:bg-surface focus:outline-none transition"
                            />
                        </div>

                        <div class="sm:col-span-2">
                            <label for="acc_line2" class="block text-xs font-bold text-ink-muted mb-1.5">{{ __('storefront.checkout.line2_label') }}</label>
                            <input
                                id="acc_line2"
                                type="text"
                                name="line2"
                                value="{{ old('line2', $address?->line2 ?? '') }}"
                                class="w-full rounded-xl border border-hairline bg-surface-subtle px-3.5 py-2.5 text-sm text-ink focus:border-brand focus:bg-surface focus:outline-none transition"
                            />
                        </div>

                        <div>
                            <label for="acc_city" class="block text-xs font-bold text-ink-muted mb-1.5">{{ __('storefront.checkout.city_label') }}</label>
                            <input
                                id="acc_city"
                                type="text"
                                name="city"
                                value="{{ old('city', $address?->city ?? '') }}"
                                class="w-full rounded-xl border border-hairline bg-surface-subtle px-3.5 py-2.5 text-sm text-ink focus:border-brand focus:bg-surface focus:outline-none transition"
                            />
                        </div>

                        <div>
                            <label for="acc_governorate" class="block text-xs font-bold text-ink-muted mb-1.5">{{ __('storefront.checkout.governorate_label') }}</label>
                            <input
                                id="acc_governorate"
                                type="text"
                                name="governorate"
                                value="{{ old('governorate', $address?->governorate ?? '') }}"
                                class="w-full rounded-xl border border-hairline bg-surface-subtle px-3.5 py-2.5 text-sm text-ink focus:border-brand focus:bg-surface focus:outline-none transition"
                            />
                        </div>

                        <div>
                            <label for="acc_postal_code" class="block text-xs font-bold text-ink-muted mb-1.5">{{ __('storefront.checkout.postal_label') }}</label>
                            <input
                                id="acc_postal_code"
                                type="text"
                                name="postal_code"
                                value="{{ old('postal_code', $address?->postalCode ?? '') }}"
                                dir="ltr"
                                class="w-full rounded-xl border border-hairline bg-surface-subtle px-3.5 py-2.5 text-sm text-ink focus:border-brand focus:bg-surface focus:outline-none transition tabular-nums"
                            />
                        </div>
                    </div>
                </div>

                <div>
                    <button
                        type="submit"
                        class="rounded-xl bg-brand px-6 py-3 text-sm font-bold text-white shadow-sm hover:bg-brand-hover transition cursor-pointer"
                    >
                        {{ __('storefront.account.save_btn') }}
                    </button>
                </div>
            </form>

            {{-- Recent Orders Sidebar --}}
            <aside class="lg:col-span-5 flex flex-col gap-4">
                <div class="rounded-3xl border border-hairline bg-surface p-6 shadow-2xs flex flex-col gap-4">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base font-extrabold text-ink">{{ __('storefront.account.recent_orders_title') }}</h2>
                        <a href="{{ route('storefront.account.orders') }}" class="text-xs font-bold text-brand hover:underline inline-flex items-center gap-1">
                            <span>{{ __('storefront.account.view_all_orders') }}</span>
                            <span class="rtl:rotate-180">&rarr;</span>
                        </a>
                    </div>

                    @if ($recentOrders === [])
                        <p class="text-xs text-ink-muted leading-relaxed py-4">{{ __('storefront.account.empty_orders_desc') }}</p>
                    @else
                        <div class="divide-y divide-hairline">
                            @foreach ($recentOrders as $order)
                                <a
                                    href="{{ route('storefront.orders.show', ['id' => $order->id]) }}"
                                    class="py-3.5 flex items-center justify-between gap-3 hover:bg-surface-subtle/60 -mx-2 px-2 rounded-xl transition"
                                >
                                    <div class="flex flex-col gap-0.5">
                                        <span class="font-mono text-xs font-extrabold text-ink tabular-nums" dir="ltr">{{ $order->orderNumber }}</span>
                                        <span class="text-[11px] text-ink-muted tabular-nums">
                                            {{ $order->createdAt?->format('Y-m-d') }} &bull; {{ __('storefront.account.items_count', ['count' => count($order->items)]) }}
                                        </span>
                                    </div>
                                    <div class="text-end flex flex-col items-end gap-1">
                                        <span class="text-xs font-extrabold text-brand tabular-nums">{{ $order->total->formatLocalized() }}</span>
                                        <span class="rounded-full bg-brand-tint px-2 py-0.5 text-[10px] font-bold text-brand">
                                            {{ __('admin.enums.order_status.' . $order->status->value) }}
                                        </span>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </aside>
        </div>
    </div>
</x-storefront.layout>
