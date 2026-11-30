@php
    $successMessage = session('toast_success');
    $errorMessage = session('toast_error');
@endphp

@if (is_string($successMessage) && $successMessage !== '')
    <div
        x-data="{ show: true }"
        x-init="setTimeout(() => show = false, 4500)"
        x-show="show"
        x-transition
        class="fixed bottom-5 end-5 z-50 max-w-sm rounded-2xl border border-brand-border bg-brand px-4 py-3.5 text-sm text-white shadow-2xl flex items-center gap-3"
        role="status"
    >
        <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-400 text-ink font-extrabold text-xs">&#10003;</span>
        <p class="grow text-xs font-semibold leading-snug tabular-nums">{{ $successMessage }}</p>
        <button type="button" x-on:click="show = false" class="text-white/70 hover:text-white cursor-pointer">&times;</button>
    </div>
@endif

@if (is_string($errorMessage) && $errorMessage !== '')
    <div
        x-data="{ show: true }"
        x-init="setTimeout(() => show = false, 6000)"
        x-show="show"
        x-transition
        class="fixed bottom-5 end-5 z-50 max-w-sm rounded-2xl border border-rose-300 bg-rose-950 px-4 py-3.5 text-sm text-white shadow-2xl flex items-center gap-3"
        role="alert"
    >
        <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-rose-500 text-white font-extrabold text-xs">!</span>
        <p class="grow text-xs font-semibold leading-snug tabular-nums">{{ $errorMessage }}</p>
        <button type="button" x-on:click="show = false" class="text-rose-300 hover:text-white cursor-pointer">&times;</button>
    </div>
@endif
