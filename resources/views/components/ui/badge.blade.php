@props([
    'variant' => 'neutral',
    'icon' => null,
])

@php
    $variants = [
        'neutral' => 'bg-background text-muted border-border',
        'brand' => 'bg-brand-100 text-brand-800 border-brand-100',
        'success' => 'bg-emerald-50 text-success border-emerald-200',
        'warning' => 'bg-amber-50 text-warning border-amber-200',
        'danger' => 'bg-red-50 text-danger border-red-200',
    ];

    $classes = 'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-medium '.($variants[$variant] ?? $variants['neutral']);
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>
    @if ($icon)
        <i class="{{ $icon }} text-[10px]" aria-hidden="true"></i>
    @endif
    {{ $slot }}
</span>
