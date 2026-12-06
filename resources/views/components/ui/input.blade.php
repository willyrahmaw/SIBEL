@props([
    'id',
    'name' => null,
    'label',
    'type' => 'text',
    'value' => '',
    'required' => false,
    'hint' => null,
])

@php
    $fieldName = $name ?? $id;
    $hasError = $errors->has($fieldName);
@endphp

<div>
    <label for="{{ $id }}" class="block text-sm font-medium text-text mb-1.5">
        {{ $label }}
        @if ($required)
            <span class="text-danger" aria-hidden="true">*</span>
        @endif
    </label>
    <input
        id="{{ $id }}"
        name="{{ $fieldName }}"
        type="{{ $type }}"
        value="{{ old($fieldName, $value) }}"
        @if ($required) required @endif
        {{ $attributes->merge([
            'class' => 'block w-full rounded-lg border bg-surface px-3.5 py-2.5 text-sm text-text placeholder:text-muted/70 transition-colors focus:outline-none focus:ring-2 focus:ring-brand-500/25 '.($hasError ? 'border-danger focus:border-danger' : 'border-border focus:border-brand-600'),
        ]) }}
    >
    @if ($hint && ! $hasError)
        <p class="mt-1.5 text-xs text-muted">{{ $hint }}</p>
    @endif
    @error($fieldName)
        <p class="mt-1.5 text-xs text-danger">{{ $message }}</p>
    @enderror
</div>
