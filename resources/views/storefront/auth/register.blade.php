<x-storefront.layout :title="__('storefront.auth.register_meta_title')">
    <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 gap-8 lg:grid-cols-12 items-stretch">
            {{-- Editorial Brand Benefits Panel --}}
            <div class="lg:col-span-5 rounded-3xl bg-brand p-8 text-white shadow-lg flex flex-col justify-between gap-8">
                <div class="flex flex-col gap-3">
                    <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-white/12 px-3 py-1 text-xs font-bold text-amber-300">
                        {{ __('storefront.auth.eyebrow') }}
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight leading-snug">
                        {{ __('storefront.auth.register_heading') }}
                    </h1>
                    <p class="text-sm text-white/80 leading-relaxed">
                        {{ __('storefront.auth.register_subtitle') }}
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
                </div>
            </div>

            {{-- Registration Form Card --}}
            <div class="lg:col-span-7 rounded-3xl border border-hairline bg-surface p-7 sm:p-10 shadow-2xs flex flex-col justify-between gap-6">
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

                    <form action="{{ route('storefront.auth.register.store') }}" method="POST" class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        @csrf

                        <div class="sm:col-span-2">
                            <label for="reg_name" class="block text-xs font-bold text-ink-muted mb-1.5">{{ __('storefront.auth.name_label') }}</label>
                            <input
                                id="reg_name"
                                type="text"
                                name="name"
                                value="{{ old('name') }}"
                                required
                                autofocus
                                class="w-full rounded-xl border border-hairline bg-surface-subtle px-4 py-2.5 text-sm text-ink focus:border-brand focus:bg-surface focus:outline-none transition"
                            />
                        </div>

                        <div>
                            <label for="reg_email" class="block text-xs font-bold text-ink-muted mb-1.5">{{ __('storefront.auth.email_label') }}</label>
                            <input
                                id="reg_email"
                                type="email"
                                name="email"
                                value="{{ old('email') }}"
                                required
                                dir="ltr"
                                placeholder="you@example.com"
                                class="w-full rounded-xl border border-hairline bg-surface-subtle px-4 py-2.5 text-sm text-ink focus:border-brand focus:bg-surface focus:outline-none transition"
                            />
                        </div>

                        <div>
                            <label for="reg_phone" class="block text-xs font-bold text-ink-muted mb-1.5">{{ __('storefront.auth.phone_label') }}</label>
                            <input
                                id="reg_phone"
                                type="text"
                                name="phone"
                                value="{{ old('phone') }}"
                                dir="ltr"
                                placeholder="+201012345678"
                                class="w-full rounded-xl border border-hairline bg-surface-subtle px-4 py-2.5 text-sm text-ink focus:border-brand focus:bg-surface focus:outline-none transition tabular-nums"
                            />
                        </div>

                        <div>
                            <label for="reg_password" class="block text-xs font-bold text-ink-muted mb-1.5">{{ __('storefront.auth.password_label') }}</label>
                            <input
                                id="reg_password"
                                type="password"
                                name="password"
                                required
                                dir="ltr"
                                class="w-full rounded-xl border border-hairline bg-surface-subtle px-4 py-2.5 text-sm text-ink focus:border-brand focus:bg-surface focus:outline-none transition"
                            />
                        </div>

                        <div>
                            <label for="reg_password_confirmation" class="block text-xs font-bold text-ink-muted mb-1.5">{{ __('storefront.auth.password_confirm_label') }}</label>
                            <input
                                id="reg_password_confirmation"
                                type="password"
                                name="password_confirmation"
                                required
                                dir="ltr"
                                class="w-full rounded-xl border border-hairline bg-surface-subtle px-4 py-2.5 text-sm text-ink focus:border-brand focus:bg-surface focus:outline-none transition"
                            />
                        </div>

                        <div class="sm:col-span-2 pt-2">
                            <button
                                type="submit"
                                class="w-full rounded-xl bg-brand px-6 py-3.5 text-sm font-bold text-white shadow-sm hover:bg-brand-hover transition cursor-pointer"
                            >
                                {{ __('storefront.auth.register_btn') }}
                            </button>
                        </div>
                    </form>
                </div>

                <div class="border-t border-hairline pt-5 text-xs text-ink-muted flex items-center justify-between gap-2">
                    <span>{{ __('storefront.auth.have_account') }}</span>
                    <a href="{{ route('storefront.auth.login') }}" class="font-extrabold text-brand hover:underline">
                        {{ __('storefront.auth.sign_in_link') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-storefront.layout>
