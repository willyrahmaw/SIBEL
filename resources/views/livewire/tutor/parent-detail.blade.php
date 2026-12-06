<div class="space-y-6">
    <div>
        <a href="{{ route('tutor.students-parents', ['tab' => 'parents']) }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-muted hover:text-brand-600 mb-2">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
            <span>Kembali ke Daftar Wali Murid</span>
        </a>
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h2 class="text-xl font-bold text-text">{{ $parent->name }}</h2>
                    <x-ui.badge :variant="$parent->status->badgeVariant()">
                        {{ $parent->status->label() }}
                    </x-ui.badge>
                </div>
                <p class="mt-1 text-sm text-muted">
                    {{ $parent->email }}
                    @if ($parent->phone)
                        &middot; {{ $parent->phone }}
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @php
                    $waParent = \App\Support\WhatsAppLink::url($parent->phone, "Halo {$parent->name}, saya tutor SIBEL anak Anda.");
                @endphp
                @if ($waParent)
                    <a
                        href="{{ $waParent }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-success/40 bg-success/10 px-3 py-1.5 text-xs font-medium text-success hover:bg-success/15"
                    >
                        <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
                        <span>WhatsApp</span>
                    </a>
                @endif
                @if ($parent->isPendingActivation())
                    <x-ui.button type="button" variant="outline" size="sm" wire:click="resendActivation" wire:loading.attr="disabled">
                        <i class="fa-regular fa-paper-plane" aria-hidden="true"></i>
                        <span>Kirim Ulang Aktivasi</span>
                    </x-ui.button>
                @endif
                <x-ui.button type="button" variant="primary" size="sm" wire:click="$toggle('showAddChildForm')">
                    <i class="fa-solid fa-plus" aria-hidden="true"></i>
                    <span>Tambah Anak</span>
                </x-ui.button>
            </div>
        </div>
    </div>

    {{-- Kontak & Profil Wali --}}
    <div class="rounded-xl border border-border bg-surface p-6">
        <h3 class="text-sm font-semibold text-text mb-4">Informasi Kontak</h3>
        <dl class="grid grid-cols-1 gap-4 sm:grid-cols-3 text-sm">
            <div>
                <dt class="text-xs text-muted">Email</dt>
                <dd class="mt-0.5 font-medium text-text">{{ $parent->email }}</dd>
            </div>
            <div>
                <dt class="text-xs text-muted">Telepon</dt>
                <dd class="mt-0.5 font-medium text-text">{{ $parent->phone ?: '-' }}</dd>
            </div>
            <div>
                <dt class="text-xs text-muted">Alamat</dt>
                <dd class="mt-0.5 font-medium text-text">{{ $parent->parentProfile?->address ?: '-' }}</dd>
            </div>
        </dl>
    </div>

    {{-- Form Tambah Anak --}}
    @if ($showAddChildForm)
        <form wire:submit="addChild" class="rounded-xl border border-brand-500/40 bg-surface p-6 space-y-4">
            <h3 class="text-sm font-semibold text-text">Tambah Anak untuk {{ $parent->name }}</h3>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="childName" class="block text-sm font-medium text-text mb-1">Nama Siswa <span class="text-danger">*</span></label>
                    <input id="childName" type="text" wire:model="childName" required class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none">
                    @error('childName') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <x-ui.searchable-select
                            id="childEducationLevel"
                            label="Jenjang"
                            wire:model="childEducationLevel"
                            placeholder="Pilih jenjang"
                            search-placeholder="Cari jenjang..."
                            :required="true"
                            :options="collect($educationLevels)->map(fn ($level) => ['value' => $level->value, 'label' => $level->label()])->all()"
                        />
                    </div>
                    <div>
                        <label for="childGrade" class="block text-sm font-medium text-text mb-1">Kelas <span class="text-danger">*</span></label>
                        <input id="childGrade" type="text" wire:model="childGrade" placeholder="Kelas 7" required class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none">
                        @error('childGrade') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div>
                    <label for="childSchoolName" class="block text-sm font-medium text-text mb-1">Sekolah</label>
                    <input id="childSchoolName" type="text" wire:model="childSchoolName" class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none">
                </div>
                <div>
                    <x-ui.searchable-select
                        id="childLearningMode"
                        label="Mode Pembelajaran"
                        wire:model="childLearningMode"
                        placeholder="Pilih mode"
                        search-placeholder="Cari mode..."
                        :required="true"
                        :options="collect($learningModes)->map(fn ($mode) => ['value' => $mode->value, 'label' => $mode->label()])->all()"
                    />
                </div>
                <div class="sm:col-span-2">
                    <label for="childSubjectSummary" class="block text-sm font-medium text-text mb-1">Mata Pelajaran / Layanan</label>
                    <input id="childSubjectSummary" type="text" wire:model="childSubjectSummary" placeholder="Contoh: Bahasa Inggris" class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none">
                </div>
            </div>
            <div class="flex justify-end gap-2">
                <x-ui.button type="button" variant="outline" size="sm" wire:click="$set('showAddChildForm', false)">Batal</x-ui.button>
                <x-ui.button type="submit" variant="primary" size="sm">Simpan Anak</x-ui.button>
            </div>
        </form>
    @endif

    {{-- Daftar Anak --}}
    <div class="rounded-xl border border-border bg-surface">
        <div class="border-b border-border px-5 py-4">
            <h3 class="text-sm font-semibold text-text">Daftar Anak yang Terhubung dengan Anda ({{ $children->count() }})</h3>
        </div>
        @if ($children->isEmpty())
            <div class="p-6 text-center text-sm text-muted">Belum ada siswa yang terhubung.</div>
        @else
            <div class="divide-y divide-border">
                @foreach ($children as $child)
                    @php $rel = $child->tutorRelations->first(); @endphp
                    <div class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <a href="{{ route('tutor.students.show', $child) }}" class="text-sm font-semibold text-text hover:text-brand-600">
                                {{ $child->name }}
                            </a>
                            <p class="text-xs text-muted">
                                {{ $child->education_level->label() }} &middot; {{ $child->grade }}
                                @if ($rel?->subject_summary)
                                    &middot; {{ $rel->subject_summary }}
                                @endif
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            @if ($rel)
                                <x-ui.badge :variant="$rel->status->badgeVariant()">{{ $rel->status->label() }}</x-ui.badge>
                            @endif
                            <x-ui.button :href="route('tutor.students.show', $child)" variant="outline" size="sm">
                                Detail Siswa
                            </x-ui.button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
