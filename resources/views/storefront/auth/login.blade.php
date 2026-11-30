<x-storefront.layout :title="__('storefront.auth.login_meta_title')">
    <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 gap-8 lg:grid-cols-12 items-stretch">
            {{-- Editorial Brand Benefits Panel --}}
            <div class="lg:col-span-5 rounded-3xl bg-brand p-8 text-white shadow-lg flex flex-col justify-between gap-8">
                <div class="flex flex-col gap-3">
                    <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-white/12 px-3 py-1 text-xs font-bold text-amber-300">
                        {{ __('storefront.auth.eyebrow') }}
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight leading-snug">
                        {{ __('storefront.auth.login_heading') }}
                    </h1>
                    <p class="text-sm text-white/80 leading-relaxed">
                        {{ __('storefront.auth.login_subtitle') }}
                    </p>
                </div>

                <div class="flex flex-col gap-4 border-t border-white/15 pt-6 text-xs">
                    <div>
                        <p class="font-extrabold text-amber-300">{{ __('storefront.auth.benefit_cart_title') }}</p>
                        <p class="text-white/80 mt-0.5 leading-relaxed">{{ __('storefront.auth.benefit_cart_desc') }}</p>
                    </div>
                    <div>
                        <p class="font-extrabold text-amber-300">{{ __('storefront.auth.benefit_track_title') }}</p>
                        <p class="text-white/80 mt-0.5 leading-relaxed">{{ __('storefront.auth.benefit_track_desc') }}</p>
                    </div>
                    <div>
                        <p class="font-extrabold text-amber-300">{{ __('storefront.auth.benefit_address_title') }}</p>
                        <p class="text-white/80 mt-0.5 leading-relaxed">{{ __('storefront.auth.benefit_address_desc') }}</p>
                    </div>
                </div>
            </div>

            {{-- Customer Sign-In Card --}}
            <div
                x-data="{
                    email: @js(old('email', '')),
                    password: ''
                }"
                class="lg:col-span-7 rounded-3xl border border-hairline bg-surface p-7 sm:p-10 shadow-2xs flex flex-col justify-between gap-6"
            >
                <div class="flex flex-col gap-5">
                    @if ($errors->any())
                        <x-storefront.alert type="error">
                            <ul class="list-disc ps-5 text-xs flex flex-col gap-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </x-storefront.alert>
                    @endif

                    {{-- 1-Click Demo Customer Quick-Fill --}}
                    <div class="rounded-2xl border border-accent-border bg-accent-tint/70 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="text-xs">
                            <p class="font-extrabold text-ink">{{ __('storefront.auth.demo_box_title') }}</p>
                            <p class="font-mono text-[11px] text-ink-muted mt-0.5 tabular-nums" dir="ltr">customer@dukkanstack.test / password</p>
                        </div>
                        <button
                            type="button"
                            x-on:click="email = 'customer@dukkanstack.test'; password = 'password'"
                            class="rounded-xl border border-accent bg-surface px-3.5 py-2 text-xs font-bold text-accent hover:bg-accent hover:text-white transition cursor-pointer shrink-0"
                        >
                            {{ __('storefront.auth.demo_fill_btn') }}
                        </button>
                    </div>

                    <form action="{{ route('storefront.auth.login.store') }}" method="POST" class="flex flex-col gap-4">
                        @csrf

                        <div>
                            <label for="login_email" class="block text-xs font-bold text-ink-muted mb-1.5">{{ __('storefront.auth.email_label') }}</label>
                            <input
                                id="login_email"
                                type="email"
                                name="email"
                                x-model="email"
                                required
                                autofocus
                                dir="ltr"
                                placeholder="customer@dukkanstack.test"
                                class="w-full rounded-xl border border-hairline bg-surface-subtle px-4 py-3 text-sm text-ink focus:border-brand focus:bg-surface focus:outline-none transition"
                            />
                        </div>

                        <div>
                            <label for="login_password" class="block text-xs font-bold text-ink-muted mb-1.5">{{ __('storefront.auth.password_label') }}</label>
                            <input
                                id="login_password"
                                type="password"
                                name="password"
                                x-model="password"
                                required
                                dir="ltr"
                                placeholder="••••••••"
                                class="w-full rounded-xl border border-hairline bg-surface-subtle px-4 py-3 text-sm text-ink focus:border-brand focus:bg-surface focus:outline-none transition"
                            />
                        </div>

                        <label class="inline-flex items-center gap-2.5 text-xs font-semibold text-ink-muted cursor-pointer select-none">
                            <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-hairline-strong text-brand focus:ring-brand" />
                            <span>{{ __('storefront.auth.remember_me') }}</span>
                        </label>

                        <button
                            type="submit"
                            class="mt-2 w-full rounded-xl bg-brand px-6 py-3.5 text-sm font-bold text-white shadow-sm hover:bg-brand-hover transition cursor-pointer"
                        >
                            {{ __('storefront.auth.login_btn') }}
                        </button>
                    </form>
                </div>

                <div class="border-t border-hairline pt-5 text-xs text-ink-muted flex items-center justify-between gap-2">
                    <span>{{ __('storefront.auth.no_account') }}</span>
                    <a href="{{ route('storefront.auth.register') }}" class="font-extrabold text-brand hover:underline">
                        {{ __('storefront.auth.create_account_link') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-storefront.layout>
