@props([
    'icon' => 'fa-regular fa-folder-open',
    'title',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'rounded-xl border border-border bg-surface px-6 py-10 text-center']) }}>
    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-brand-100 text-brand-600">
        <i class="{{ $icon }} text-lg" aria-hidden="true"></i>
    </div>
    <h3 class="mt-4 text-base font-semibold text-text">{{ $title }}</h3>
    @if ($description)
        <p class="mx-auto mt-1.5 max-w-md text-sm text-muted">{{ $description }}</p>
    @endif
    @if ($slot->isNotEmpty())
        <div class="mt-5 flex justify-center">
            {{ $slot }}
        </div>
    @endif
</div>
