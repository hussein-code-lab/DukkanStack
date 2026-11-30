@php
    $rootCategories = array_values(array_filter(
        $categories,
        static fn ($category): bool => $category->parentId === null,
    ));

    $childrenByParent = [];
    foreach ($categories as $category) {
        if ($category->parentId !== null) {
            $childrenByParent[$category->parentId][] = $category;
        }
    }

    $bentoPrimary = $featuredProducts[0] ?? null;
    $bentoSecondary = $featuredProducts[1] ?? null;

    $featuredCategoryMap = [];
    foreach ($featuredProducts as $fp) {
        $featuredCategoryMap[$fp->category->slug] = $fp->category->name;
    }
@endphp

<x-storefront.layout :title="__('storefront.meta.default_title')">
    {{-- Editorial Asymmetric Split Hero --}}
    <section
        x-data="{
            copiedVoucher: null,
            copyVoucher(code) {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(code);
                }
                this.copiedVoucher = code;
                setTimeout(() => {
                    if (this.copiedVoucher === code) this.copiedVoucher = null;
                }, 2000);
            }
        }"
        class="relative overflow-hidden border-b border-hairline bg-surface"
    >
        <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,var(--color-brand-tint),transparent_55%)]"></div>

        <div class="relative mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-20 lg:px-8">
            <div class="grid grid-cols-1 items-center gap-10 lg:grid-cols-12">
                {{-- Start Column: Brand Proposition & Trust Metrics --}}
                <div class="lg:col-span-6 flex flex-col gap-6">
                    <span class="inline-flex w-fit items-center gap-2 rounded-full border border-brand-border bg-brand-tint px-3.5 py-1 text-xs font-bold text-brand">
                        <span class="h-1.5 w-1.5 rounded-full bg-brand"></span>
                        {{ __('storefront.home.badge') }}
                    </span>

                    <h1 class="text-3xl font-extrabold tracking-tight text-ink sm:text-5xl leading-[1.18]">
                        {{ __('storefront.home.hero_title') }}
                    </h1>

                    <p class="max-w-xl text-base text-ink-muted leading-relaxed">
                        {{ __('storefront.home.hero_desc') }}
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-1">
                        <a
                            href="{{ route('storefront.products.index') }}"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand px-6 py-3.5 text-sm font-bold text-white shadow-sm hover:bg-brand-hover transition"
                        >
                            <span>{{ __('storefront.home.explore_cta') }}</span>
                            <span class="rtl:rotate-180">&rarr;</span>
                        </a>
                        <a
                            href="{{ route('storefront.products.index', ['in_stock' => '1']) }}"
                            class="inline-flex items-center justify-center rounded-xl border border-hairline-strong bg-surface px-6 py-3.5 text-sm font-bold text-ink hover:border-brand hover:text-brand transition"
                        >
                            {{ __('storefront.home.in_stock_cta') }}
                        </a>
                    </div>

                    {{-- 3-Pillar Trust Metrics Strip --}}
                    <div class="mt-3 grid grid-cols-1 gap-3 border-t border-hairline pt-6 sm:grid-cols-3">
                        <div class="flex items-start gap-2.5">
                            <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-brand-tint text-brand">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                </svg>
                            </span>
                            <div>
                                <p class="text-xs font-extrabold text-ink">{{ __('storefront.home.trust_lock_label') }}</p>
                                <p class="text-[11px] text-ink-muted">{{ __('storefront.home.trust_lock_sub') }}</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-2.5">
                            <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-accent-tint text-accent">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 17h8M8 17a2 2 0 11-4 0 2 2 0 014 0zm8 0a2 2 0 104 0 2 2 0 00-4 0zM3 9h11v8H4a1 1 0 01-1-1V9zm11 2h4l3 3v3h-7v-6z" />
                                </svg>
                            </span>
                            <div>
                                <p class="text-xs font-extrabold text-ink">{{ __('storefront.home.trust_ship_label') }}</p>
                                <p class="text-[11px] text-ink-muted">{{ __('storefront.home.trust_ship_sub') }}</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-2.5">
                            <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-brand-tint text-brand">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                </svg>
                            </span>
                            <div>
                                <p class="text-xs font-extrabold text-ink">{{ __('storefront.home.trust_pay_label') }}</p>
                                <p class="text-[11px] text-ink-muted">{{ __('storefront.home.trust_pay_sub') }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- End Column: Curated Asymmetric Bento Showcase --}}
                <div class="lg:col-span-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @if ($bentoPrimary !== null)
                        <a
                            href="{{ route('storefront.products.show', ['slug' => $bentoPrimary->slug]) }}"
                            x-data="{ heroImgFailed: false }"
                            class="sm:col-span-2 group relative overflow-hidden rounded-3xl border border-hairline bg-canvas p-5 hover:border-brand/50 hover:shadow-md transition flex flex-col sm:flex-row items-center gap-5"
                        >
                            <div class="h-44 w-full sm:w-48 shrink-0 overflow-hidden rounded-2xl border border-hairline bg-surface-subtle">
                                @if ($bentoPrimary->imageUrl)
                                    <img
                                        x-show="!heroImgFailed"
                                        x-on:error="heroImgFailed = true"
                                        src="{{ $bentoPrimary->imageUrl }}"
                                        alt="{{ $bentoPrimary->name }}"
                                        class="h-full w-full object-cover group-hover:scale-105 transition duration-500"
                                    />
                                @endif
                            </div>
                            <div class="flex flex-col gap-2 min-w-0">
                                <span class="inline-flex w-fit items-center rounded-lg bg-brand-tint px-2.5 py-0.5 text-[11px] font-bold text-brand">
                                    {{ __('storefront.home.bento_eyebrow') }} &bull; {{ $bentoPrimary->category->name }}
                                </span>
                                <h2 class="text-lg font-extrabold text-ink group-hover:text-brand transition line-clamp-2">
                                    {{ $bentoPrimary->name }}
                                </h2>
                                @if (isset($bentoPrimary->variants[0]))
                                    <p class="text-base font-extrabold text-brand tabular-nums">
                                        {{ $bentoPrimary->variants[0]->price->formatLocalized() }}
                                    </p>
                                @endif
                            </div>
                        </a>
                    @endif

                    @if ($bentoSecondary !== null)
                        <a
                            href="{{ route('storefront.products.show', ['slug' => $bentoSecondary->slug]) }}"
                            x-data="{ secImgFailed: false }"
                            class="group rounded-3xl border border-hairline bg-canvas p-5 hover:border-brand/50 hover:shadow-md transition flex flex-col justify-between gap-4"
                        >
                            <div class="h-32 w-full overflow-hidden rounded-2xl border border-hairline bg-surface-subtle">
                                @if ($bentoSecondary->imageUrl)
                                    <img
                                        x-show="!secImgFailed"
                                        x-on:error="secImgFailed = true"
                                        src="{{ $bentoSecondary->imageUrl }}"
                                        alt="{{ $bentoSecondary->name }}"
                                        class="h-full w-full object-cover group-hover:scale-105 transition duration-500"
                                    />
                                @endif
                            </div>
                            <div>
                                <span class="text-[11px] font-bold text-ink-muted">{{ $bentoSecondary->category->name }}</span>
                                <h3 class="text-sm font-extrabold text-ink group-hover:text-brand line-clamp-1 mt-0.5">{{ $bentoSecondary->name }}</h3>
                                @if (isset($bentoSecondary->variants[0]))
                                    <p class="text-sm font-extrabold text-ink mt-1 tabular-nums">{{ $bentoSecondary->variants[0]->price->formatLocalized() }}</p>
                                @endif
                            </div>
                        </a>
                    @endif

                    {{-- Deep Forest Teal Voucher Bento Card --}}
                    <div class="{{ $bentoSecondary === null ? 'sm:col-span-2' : '' }} rounded-3xl bg-brand p-5 text-white shadow-md flex flex-col justify-between gap-4">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-extrabold uppercase tracking-wider text-amber-300">{{ __('storefront.home.promos_heading') }}</span>
                            <span class="rounded-full bg-white/12 px-2 py-0.5 text-[10px] font-semibold text-white/90">{{ __('storefront.home.pipeline_badge') }}</span>
                        </div>

                        <div class="flex flex-col gap-2">
                            <button
                                type="button"
                                x-on:click="copyVoucher('WELCOME10')"
                                class="w-full rounded-xl border border-white/15 bg-white/8 px-3 py-2.5 text-start hover:bg-white/15 transition flex items-center justify-between gap-2 cursor-pointer"
                            >
                                <div>
                                    <p class="font-mono text-xs font-extrabold text-amber-300 tabular-nums" dir="ltr">WELCOME10</p>
                                    <p class="text-[11px] text-white/80 mt-0.5 tabular-nums">{{ __('storefront.home.welcome10_desc') }}</p>
                                </div>
                                <span class="text-[11px] font-bold text-emerald-300 shrink-0" x-show="copiedVoucher === 'WELCOME10'" x-cloak>{{ __('storefront.topbar.copied') }}</span>
                                <span class="font-mono text-xs font-bold text-white/90 shrink-0 tabular-nums" x-show="copiedVoucher !== 'WELCOME10'" dir="ltr">-10%</span>
                            </button>

                            <button
                                type="button"
                                x-on:click="copyVoucher('SAVE50')"
                                class="w-full rounded-xl border border-white/15 bg-white/8 px-3 py-2.5 text-start hover:bg-white/15 transition flex items-center justify-between gap-2 cursor-pointer"
                            >
                                <div>
                                    <p class="font-mono text-xs font-extrabold text-amber-300 tabular-nums" dir="ltr">SAVE50</p>
                                    <p class="text-[11px] text-white/80 mt-0.5 tabular-nums">{{ __('storefront.home.save50_desc') }}</p>
                                </div>
                                <span class="text-[11px] font-bold text-emerald-300 shrink-0" x-show="copiedVoucher === 'SAVE50'" x-cloak>{{ __('storefront.topbar.copied') }}</span>
                                <span class="font-mono text-xs font-bold text-white/90 shrink-0 tabular-nums" x-show="copiedVoucher !== 'SAVE50'" dir="ltr">-50</span>
                            </button>
                        </div>

                        <p class="text-[11px] text-white/75 leading-relaxed tabular-nums">
                            {{ __('storefront.home.free_delivery_hint') }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Interactive Department Cards with Icons, Product Counts & Sub-Categories --}}
    @if ($rootCategories !== [])
        <section class="mx-auto max-w-7xl px-4 pt-16 sm:px-6 lg:px-8">
            <div class="flex items-end justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-extrabold tracking-tight text-ink">{{ __('storefront.home.departments_title') }}</h2>
                    <p class="text-sm text-ink-muted mt-1">{{ __('storefront.home.departments_subtitle') }}</p>
                </div>
            </div>

            <div class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-3">
                @foreach ($rootCategories as $cat)
                    @php
                        $subCategories = $childrenByParent[$cat->id] ?? [];
                    @endphp
                    <div class="group rounded-3xl border border-hairline bg-surface p-6 shadow-2xs hover:border-brand/50 hover:shadow-md transition flex flex-col justify-between gap-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3.5">
                                <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-brand-tint text-brand group-hover:bg-brand group-hover:text-white transition">
                                    @if ($cat->slug === 'electronics')
                                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                        </svg>
                                    @elseif ($cat->slug === 'fashion')
                                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                                        </svg>
                                    @else
                                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                                        </svg>
                                    @endif
                                </span>
                                <div>
                                    <a href="{{ route('storefront.products.index', ['category_slug' => $cat->slug]) }}" class="text-lg font-extrabold text-ink hover:text-brand transition">
                                        {{ $cat->name }}
                                    </a>
                                    <p class="text-xs text-ink-muted mt-0.5">{{ __('storefront.home.browse_department', ['name' => $cat->name]) }}</p>
                                </div>
                            </div>

                            <span class="rounded-full border border-hairline bg-surface-subtle px-2.5 py-0.5 text-xs font-bold text-ink-muted tabular-nums shrink-0">
                                {{ __('storefront.home.products_badge', ['count' => $cat->productsCount]) }}
                            </span>
                        </div>

                        @if ($subCategories !== [])
                            <div class="flex flex-wrap gap-1.5 pt-2 border-t border-hairline">
                                @foreach ($subCategories as $sub)
                                    <a
                                        href="{{ route('storefront.products.index', ['category_slug' => $sub->slug]) }}"
                                        class="rounded-lg border border-hairline bg-surface-subtle px-2.5 py-1 text-xs font-semibold text-ink-muted hover:border-brand hover:bg-brand-tint hover:text-brand transition tabular-nums"
                                    >
                                        {{ $sub->name }} ({{ $sub->productsCount }})
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Featured Arrivals with Interactive Category Filter Tabs --}}
    <section
        x-data="{ activeTab: 'all' }"
        class="mx-auto max-w-7xl px-4 pt-16 sm:px-6 lg:px-8"
    >
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <h2 class="text-2xl font-extrabold tracking-tight text-ink">{{ __('storefront.home.featured_title') }}</h2>
                <p class="text-sm text-ink-muted mt-1">{{ __('storefront.home.featured_subtitle') }}</p>
            </div>
            <a href="{{ route('storefront.products.index') }}" class="text-sm font-bold text-brand hover:text-brand-hover inline-flex items-center gap-1">
                <span>{{ __('storefront.home.view_all') }}</span>
                <span class="inline-block rtl:rotate-180">&rarr;</span>
            </a>
        </div>

        @if (count($featuredCategoryMap) > 1)
            <div class="mt-5 flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    x-on:click="activeTab = 'all'"
                    x-bind:class="activeTab === 'all' ? 'bg-brand text-white border-brand' : 'bg-surface text-ink-muted border-hairline hover:border-brand/40 hover:text-ink'"
                    class="rounded-full border px-4 py-1.5 text-xs font-bold transition cursor-pointer"
                >
                    {{ __('storefront.home.filter_all_tab') }}
                </button>
                @foreach ($featuredCategoryMap as $catSlug => $catName)
                    <button
                        type="button"
                        x-on:click="activeTab = '{{ $catSlug }}'"
                        x-bind:class="activeTab === '{{ $catSlug }}' ? 'bg-brand text-white border-brand' : 'bg-surface text-ink-muted border-hairline hover:border-brand/40 hover:text-ink'"
                        class="rounded-full border px-4 py-1.5 text-xs font-bold transition cursor-pointer"
                    >
                        {{ $catName }}
                    </button>
                @endforeach
            </div>
        @endif

        @if ($featuredProducts === [])
            <div class="mt-6">
                <x-storefront.empty-state
                    :title="__('storefront.home.empty_catalog_title')"
                    :description="__('storefront.home.empty_catalog_desc')"
                />
            </div>
        @else
            <div class="mt-6 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($featuredProducts as $product)
                    <div x-show="activeTab === 'all' || activeTab === '{{ $product->category->slug }}'" x-transition.opacity>
                        <x-storefront.product-card :product="$product" class="h-full" />
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</x-storefront.layout>
