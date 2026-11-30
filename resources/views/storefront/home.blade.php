<x-storefront.layout :title="__('storefront.meta.default_title')">
    <section class="relative overflow-hidden border-b border-stone-200 bg-white">
        <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-24 lg:px-8">
            <div class="grid grid-cols-1 items-center gap-12 lg:grid-cols-12">
                <div class="lg:col-span-7 flex flex-col gap-6">
                    <span class="inline-flex w-fit items-center gap-2 rounded-full border border-amber-200 bg-amber-50 px-3.5 py-1 text-xs font-semibold text-amber-900">
                        {{ __('storefront.home.badge') }}
                    </span>

                    <h1 class="text-4xl font-bold tracking-tight text-stone-900 sm:text-5xl leading-[1.2]">
                        {{ __('storefront.home.hero_title') }}
                    </h1>

                    <p class="max-w-xl text-base text-stone-600 leading-relaxed">
                        {{ __('storefront.home.hero_desc') }}
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-1">
                        <a
                            href="{{ route('storefront.products.index') }}"
                            class="inline-flex items-center justify-center rounded-xl bg-stone-900 px-6 py-3 text-sm font-semibold text-white shadow-xs hover:bg-stone-800 transition"
                        >
                            {{ __('storefront.home.explore_cta') }}
                        </a>
                        <a
                            href="{{ route('storefront.products.index', ['in_stock' => '1']) }}"
                            class="inline-flex items-center justify-center rounded-xl border border-stone-300 bg-white px-6 py-3 text-sm font-semibold text-stone-900 hover:bg-stone-50 transition"
                        >
                            {{ __('storefront.home.in_stock_cta') }}
                        </a>
                    </div>
                </div>

                <div class="lg:col-span-5">
                    <div class="rounded-3xl border border-stone-200 bg-gradient-to-br from-stone-900 via-stone-900 to-stone-800 p-7 text-white shadow-xl flex flex-col gap-5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold uppercase tracking-wider text-amber-400">{{ __('storefront.home.promos_heading') }}</span>
                            <span class="rounded-full bg-white/10 px-2.5 py-0.5 text-xs text-stone-200">{{ __('storefront.home.pipeline_badge') }}</span>
                        </div>

                        <div class="grid grid-cols-1 gap-3">
                            <div class="rounded-2xl border border-white/10 bg-white/5 p-4 flex items-center justify-between gap-4">
                                <div>
                                    <p class="font-mono text-sm font-semibold text-amber-400" dir="ltr">WELCOME10</p>
                                    <p class="text-xs text-stone-300 mt-0.5">{{ __('storefront.home.welcome10_desc') }}</p>
                                </div>
                                <span class="text-xs font-semibold text-white/80" dir="ltr">-10%</span>
                            </div>
                            <div class="rounded-2xl border border-white/10 bg-white/5 p-4 flex items-center justify-between gap-4">
                                <div>
                                    <p class="font-mono text-sm font-semibold text-amber-400" dir="ltr">SAVE50</p>
                                    <p class="text-xs text-stone-300 mt-0.5">{{ __('storefront.home.save50_desc') }}</p>
                                </div>
                                <span class="text-xs font-semibold text-white/80" dir="ltr">-50 EGP</span>
                            </div>
                        </div>

                        <p class="text-xs text-stone-400 leading-relaxed">
                            {{ __('storefront.home.free_delivery_hint') }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @php
        $rootCategories = array_values(array_filter(
            $categories,
            static fn ($category): bool => $category->parentId === null,
        ));
    @endphp

    @if ($rootCategories !== [])
        <section class="mx-auto max-w-7xl px-4 pt-14 sm:px-6 lg:px-8">
            <div class="flex items-end justify-between gap-4">
                <div>
                    <h2 class="text-xl font-semibold tracking-tight text-stone-900">{{ __('storefront.home.departments_title') }}</h2>
                    <p class="text-sm text-stone-500 mt-0.5">{{ __('storefront.home.departments_subtitle') }}</p>
                </div>
            </div>

            <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
                @foreach ($rootCategories as $cat)
                    <a
                        href="{{ route('storefront.products.index', ['category_slug' => $cat->slug]) }}"
                        class="group rounded-2xl border border-stone-200 bg-white p-5 hover:border-stone-900 transition flex items-center justify-between"
                    >
                        <div>
                            <p class="text-base font-semibold text-stone-900 group-hover:text-amber-700 transition">{{ $cat->name }}</p>
                            <p class="text-xs text-stone-500 mt-0.5">{{ __('storefront.home.browse_department', ['name' => $cat->name]) }}</p>
                        </div>
                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-stone-100 text-stone-700 group-hover:bg-stone-900 group-hover:text-amber-400 transition rtl:rotate-180">
                            &rarr;
                        </span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <section class="mx-auto max-w-7xl px-4 pt-14 sm:px-6 lg:px-8">
        <div class="flex items-end justify-between gap-4">
            <div>
                <h2 class="text-xl font-semibold tracking-tight text-stone-900">{{ __('storefront.home.featured_title') }}</h2>
                <p class="text-sm text-stone-500 mt-0.5">{{ __('storefront.home.featured_subtitle') }}</p>
            </div>
            <a href="{{ route('storefront.products.index') }}" class="text-sm font-semibold text-amber-700 hover:text-amber-800 inline-flex items-center gap-1">
                <span>{{ __('storefront.home.view_all') }}</span>
                <span class="inline-block rtl:rotate-180">&rarr;</span>
            </a>
        </div>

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
                    <x-storefront.product-card :product="$product" />
                @endforeach
            </div>
        @endif
    </section>
</x-storefront.layout>
