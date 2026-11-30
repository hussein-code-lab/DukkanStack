@props([
    'type' => 'info',
])
@php
    $styles = match ($type) {
        'error' => 'border-rose-200 bg-rose-50 text-rose-900',
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-900',
        'warning' => 'border-accent-border bg-accent-tint text-ink',
        default => 'border-hairline bg-surface text-ink',
    };
@endphp

<div {{ $attributes->merge(['class' => "rounded-2xl border px-4 py-3.5 text-sm {$styles}"]) }}>
    {{ $slot }}
</div>
