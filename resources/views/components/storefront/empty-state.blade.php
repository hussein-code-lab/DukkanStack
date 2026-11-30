@props([
    'title',
    'description',
    'actionLabel' => null,
    'actionUrl' => null,
])

<div {{ $attributes->merge(['class' => 'rounded-2xl border border-dashed border-stone-300 bg-white px-6 py-14 text-center flex flex-col items-center gap-3']) }}>
    <div class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-stone-100 text-stone-600 font-semibold">
        0
    </div>
    <h3 class="text-base font-semibold text-stone-900">{{ $title }}</h3>
    <p class="max-w-md text-sm text-stone-500">{{ $description }}</p>

    @if ($actionLabel && $actionUrl)
        <a
            href="{{ $actionUrl }}"
            class="mt-2 inline-flex items-center justify-center rounded-xl bg-stone-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-stone-800 transition"
        >
            {{ $actionLabel }}
        </a>
    @endif
</div>
