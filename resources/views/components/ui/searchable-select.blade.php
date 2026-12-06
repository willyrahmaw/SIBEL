@props([
    'id' => null,
    'name' => null,
    'label' => null,
    'placeholder' => '-- Pilih --',
    'searchPlaceholder' => 'Cari...',
    'emptyText' => 'Tidak ada hasil ditemukan',
    'options' => [],
    'required' => false,
    'clearable' => true,
    'emptyValue' => null,
    'size' => 'md',
])

@php
    $wireModel = $attributes->wire('model');
    $modelName = $wireModel->value();
    $isLive = $wireModel->hasModifier('live');
    $inputId = $id ?? ($modelName ? 'select-'.str_replace('.', '-', $modelName) : 'select-'.uniqid());

    $normalizedOptions = collect($options)->map(function ($item, $key) {
        if (is_array($item)) {
            $rawValue = $item['value'] ?? '';

            return [
                'value' => is_int($rawValue) ? $rawValue : (string) $rawValue,
                'label' => (string) ($item['label'] ?? ''),
                'sublabel' => isset($item['sublabel']) ? (string) $item['sublabel'] : '',
            ];
        }

        return [
            'value' => is_int($key) ? $key : (string) $key,
            'label' => (string) $item,
            'sublabel' => '',
        ];
    })->values()->all();

    $sizeClasses = $size === 'sm' ? 'px-3 py-1.5 text-xs' : 'px-3 py-2 text-sm';
    $fieldName = $name ?? $modelName;
    $hasError = $fieldName && $errors->has($fieldName);
@endphp

<div
    x-data="{
        open: false,
        search: '',
        highlighted: 0,
        options: @js($normalizedOptions),
        selected: @if($modelName) $wire.entangle('{{ $modelName }}'){{ $isLive ? '.live' : '' }} @else @js((string) old($fieldName ?? '', '')) @endif,
        get filteredOptions() {
            const q = this.search.trim().toLowerCase();
            if (!q) return this.options;
            return this.options.filter((opt) =>
                opt.label.toLowerCase().includes(q) ||
                (opt.sublabel && opt.sublabel.toLowerCase().includes(q))
            );
        },
        get selectedOption() {
            if (this.selected === null || this.selected === '' || this.selected === undefined) return null;
            return this.options.find((opt) => String(opt.value) === String(this.selected)) || null;
        },
        toggle() {
            this.open = !this.open;
            if (this.open) {
                this.search = '';
                this.highlighted = 0;
                this.$nextTick(() => this.$refs.searchInput?.focus());
            }
        },
        choose(val) {
            this.selected = val === '' ? @js($emptyValue) : val;
            this.open = false;
            this.search = '';
        },
        clear() {
            this.selected = @js($emptyValue);
            this.open = false;
            this.search = '';
        },
        moveDown() {
            if (this.filteredOptions.length === 0) return;
            this.highlighted = (this.highlighted + 1) % this.filteredOptions.length;
        },
        moveUp() {
            if (this.filteredOptions.length === 0) return;
            this.highlighted = (this.highlighted - 1 + this.filteredOptions.length) % this.filteredOptions.length;
        },
        selectHighlighted() {
            if (this.filteredOptions[this.highlighted]) {
                this.choose(this.filteredOptions[this.highlighted].value);
            }
        }
    }"
    @click.outside="open = false"
    @keydown.escape.window="open = false"
    class="relative {{ $attributes->get('class') }}"
>
    @if ($label)
        <label for="{{ $inputId }}" class="block text-xs font-medium text-text mb-1">
            {{ $label }}
            @if ($required)
                <span class="text-danger" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    @if (! $modelName && $name)
        <input type="hidden" name="{{ $name }}" :value="selected ?? ''">
    @endif

    <button
        id="{{ $inputId }}"
        type="button"
        @click="toggle()"
        :aria-expanded="open"
        aria-haspopup="listbox"
        class="flex w-full items-center justify-between gap-2 rounded-lg border bg-surface text-left transition-colors focus:outline-none focus:ring-2 focus:ring-brand-500/20 cursor-pointer {{ $sizeClasses }} {{ $hasError ? 'border-danger' : 'border-border hover:border-brand-500/60 focus:border-brand-600' }}"
    >
        <span class="truncate" :class="selectedOption ? 'text-text' : 'text-muted'">
            <span x-text="selectedOption ? selectedOption.label : @js($placeholder)"></span>
        </span>

        <span class="flex items-center gap-1.5 shrink-0 text-muted">
            @if ($clearable && ! $required)
                <span
                    x-show="selectedOption"
                    x-cloak
                    @click.stop="clear()"
                    role="button"
                    aria-label="Hapus pilihan"
                    class="rounded p-0.5 hover:bg-background hover:text-text"
                >
                    <i class="fa-solid fa-xmark text-[11px]" aria-hidden="true"></i>
                </span>
            @endif
            <i class="fa-solid fa-chevron-down text-[10px] transition-transform" :class="open ? 'rotate-180' : ''" aria-hidden="true"></i>
        </span>
    </button>

    <div
        x-show="open"
        x-cloak
        x-transition.opacity.duration.100ms
        class="absolute left-0 right-0 z-50 mt-1.5 rounded-lg border border-border bg-surface shadow-md overflow-hidden min-w-[14rem]"
    >
        <div class="border-b border-border p-2 bg-background/50">
            <div class="relative">
                <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px] text-muted" aria-hidden="true"></i>
                <input
                    x-ref="searchInput"
                    x-model="search"
                    @keydown.arrow-down.prevent="moveDown()"
                    @keydown.arrow-up.prevent="moveUp()"
                    @keydown.enter.prevent="selectHighlighted()"
                    type="text"
                    placeholder="{{ $searchPlaceholder }}"
                    aria-label="{{ $searchPlaceholder }}"
                    class="w-full rounded-md border border-border bg-surface pl-7 pr-2.5 py-1.5 text-xs text-text placeholder:text-muted/70 focus:border-brand-600 focus:outline-none"
                >
            </div>
        </div>

        <ul role="listbox" class="max-h-56 overflow-y-auto py-1 text-xs">
            @if ($clearable && ! $required)
                <li>
                    <button
                        type="button"
                        @click="clear()"
                        class="flex w-full items-center justify-between px-3 py-2 text-left text-muted hover:bg-background cursor-pointer"
                    >
                        <span>{{ $placeholder }}</span>
                    </button>
                </li>
            @endif

            <template x-for="(opt, idx) in filteredOptions" :key="opt.value">
                <li>
                    <button
                        type="button"
                        @click="choose(opt.value)"
                        @mouseenter="highlighted = idx"
                        :class="[
                            String(selected) === String(opt.value) ? 'bg-brand-100/70 text-brand-800 font-semibold' : 'text-text',
                            highlighted === idx && String(selected) !== String(opt.value) ? 'bg-background' : ''
                        ]"
                        class="flex w-full items-center justify-between gap-2 px-3 py-2 text-left transition-colors cursor-pointer"
                    >
                        <div class="min-w-0">
                            <p class="truncate" x-text="opt.label"></p>
                            <p x-show="opt.sublabel" class="truncate text-[11px] text-muted font-normal" x-text="opt.sublabel"></p>
                        </div>
                        <i
                            x-show="String(selected) === String(opt.value)"
                            class="fa-solid fa-check text-brand-600 shrink-0 text-[11px]"
                            aria-hidden="true"
                        ></i>
                    </button>
                </li>
            </template>

            <li x-show="filteredOptions.length === 0" class="px-3 py-4 text-center text-muted">
                {{ $emptyText }}
            </li>
        </ul>
    </div>

    @if ($hasError)
        <p class="mt-1 text-xs text-danger">{{ $errors->first($fieldName) }}</p>
    @endif
</div>
