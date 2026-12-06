@props([
    'variant' => 'info',
    'title' => null,
])

@php
    $styles = [
        'info' => ['box' => 'bg-brand-100/70 border-brand-500/30 text-brand-900', 'icon' => 'fa-solid fa-circle-info text-brand-600'],
        'success' => ['box' => 'bg-emerald-50 border-emerald-200 text-emerald-900', 'icon' => 'fa-solid fa-circle-check text-success'],
        'warning' => ['box' => 'bg-amber-50 border-amber-200 text-amber-900', 'icon' => 'fa-solid fa-triangle-exclamation text-warning'],
        'danger' => ['box' => 'bg-red-50 border-red-200 text-red-900', 'icon' => 'fa-solid fa-circle-exclamation text-danger'],
    ];

    $style = $styles[$variant] ?? $styles['info'];
@endphp

<div role="alert" {{ $attributes->merge(['class' => 'flex items-start gap-3 rounded-lg border px-4 py-3 text-sm '.$style['box']]) }}>
    <i class="{{ $style['icon'] }} mt-0.5 shrink-0" aria-hidden="true"></i>
    <div class="min-w-0 flex-1">
        @if ($title)
            <p class="font-semibold">{{ $title }}</p>
        @endif
        <div class="{{ $title ? 'mt-0.5' : '' }}">{{ $slot }}</div>
    </div>
</div>
