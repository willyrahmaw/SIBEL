@props([
    'title' => null,
    'subtitle' => null,
    'icon' => null,
    'accent' => 'brand', // brand | success | warning | danger | none
    'flush' => false,
])

@php
    $accents = [
        'brand' => 'border-t-[3px] border-t-brand-600',
        'success' => 'border-t-[3px] border-t-success',
        'warning' => 'border-t-[3px] border-t-warning',
        'danger' => 'border-t-[3px] border-t-danger',
        'none' => '',
    ];
    $accentClass = $accents[$accent] ?? $accents['brand'];
@endphp

<section {{ $attributes->merge(['class' => 'rounded-xl border border-border bg-surface shadow-xs overflow-hidden '.$accentClass]) }}>
    @if ($title || isset($actions))
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-border bg-background/50 px-5 py-3.5">
            <div class="flex items-center gap-2.5 min-w-0">
                @if ($icon)
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-brand-100 text-brand-700 text-xs">
                        <i class="{{ $icon }}" aria-hidden="true"></i>
                    </span>
                @endif
                <div class="min-w-0">
                    @if ($title)
                        <h3 class="truncate text-sm font-bold text-brand-950">{{ $title }}</h3>
                    @endif
                    @if ($subtitle)
                        <p class="truncate text-xs text-muted">{{ $subtitle }}</p>
                    @endif
                </div>
            </div>
            @isset($actions)
                <div class="flex items-center gap-2 shrink-0">
                    {{ $actions }}
                </div>
            @endisset
        </div>
    @endif

    <div class="{{ $flush ? '' : 'p-5' }}">
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="border-t border-border bg-background/40 px-5 py-3 text-xs text-muted">
            {{ $footer }}
        </div>
    @endisset
</section>
