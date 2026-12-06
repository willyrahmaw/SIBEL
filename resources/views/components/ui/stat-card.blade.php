@props([
    'label',
    'value',
    'hint' => null,
    'icon' => 'fa-solid fa-chart-simple',
    'variant' => 'brand', // brand | success | warning | danger | navy
    'href' => null,
    'linkLabel' => 'Lihat detail',
])

@php
    $styles = [
        'brand' => ['iconBox' => 'bg-brand-600 text-white', 'top' => 'border-t-brand-600', 'val' => 'text-brand-950'],
        'navy' => ['iconBox' => 'bg-brand-900 text-white', 'top' => 'border-t-brand-900', 'val' => 'text-brand-950'],
        'success' => ['iconBox' => 'bg-success text-white', 'top' => 'border-t-success', 'val' => 'text-success'],
        'warning' => ['iconBox' => 'bg-warning text-white', 'top' => 'border-t-warning', 'val' => 'text-brand-950'],
        'danger' => ['iconBox' => 'bg-danger text-white', 'top' => 'border-t-danger', 'val' => 'text-danger'],
    ];
    $style = $styles[$variant] ?? $styles['brand'];
@endphp

<div {{ $attributes->merge(['class' => 'flex flex-col justify-between rounded-xl border border-border border-t-[3px] bg-surface shadow-xs overflow-hidden '.$style['top']]) }}>
    <div class="flex items-center gap-4 p-4">
        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg {{ $style['iconBox'] }}">
            <i class="{{ $icon }} text-lg" aria-hidden="true"></i>
        </div>
        <div class="min-w-0 flex-1">
            <p class="truncate text-xs font-semibold uppercase tracking-wide text-muted">{{ $label }}</p>
            <p class="mt-0.5 truncate text-xl font-bold tabular-nums {{ $style['val'] }}">{{ $value }}</p>
            @if ($hint)
                <p class="mt-0.5 truncate text-[11px] text-muted">{{ $hint }}</p>
            @endif
        </div>
    </div>

    @if ($href)
        <a href="{{ $href }}" class="flex items-center justify-between border-t border-border bg-background/60 px-4 py-2 text-xs font-medium text-brand-700 hover:bg-brand-100/50 transition-colors">
            <span>{{ $linkLabel }}</span>
            <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
        </a>
    @endif
</div>
