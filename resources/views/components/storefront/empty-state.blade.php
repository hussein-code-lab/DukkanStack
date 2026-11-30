@props([
    'title',
    'description',
    'actionLabel' => null,
    'actionUrl' => null,
])

<div {{ $attributes->merge(['class' => 'rounded-3xl border border-dashed border-hairline-strong bg-surface px-6 py-16 text-center flex flex-col items-center gap-3.5']) }}>
    <div class="inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-tint text-brand">
        <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
        </svg>
    </div>
    <h3 class="text-lg font-extrabold text-ink">{{ $title }}</h3>
    <p class="max-w-md text-sm text-ink-muted leading-relaxed">{{ $description }}</p>

    @if ($actionLabel && $actionUrl)
        <a
            href="{{ $actionUrl }}"
            class="mt-2 inline-flex items-center justify-center rounded-xl bg-brand px-5 py-2.5 text-sm font-bold text-white hover:bg-brand-hover transition"
        >
            {{ $actionLabel }}
        </a>
    @endif
</div>
