<div class="space-y-6">
    <div>
        <a href="{{ route('tutor.students-parents') }}" class="inline-flex items-center gap-1.5 text-xs font-medium text-muted hover:text-brand-600 mb-2">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
            <span>Kembali ke Daftar Siswa</span>
        </a>
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold text-text">{{ $student->name }}</h2>
                <p class="text-sm text-muted">
                    {{ $student->education_level->label() }} &middot; {{ $student->grade }}
                    @if ($student->school_name)
                        &middot; {{ $student->school_name }}
                    @endif
                </p>
            </div>
            @if ($myRelation)
                <div class="flex flex-wrap items-center gap-2">
                    <x-ui.badge variant="brand">{{ $myRelation->learning_mode->shortLabel() }}</x-ui.badge>
                    <x-ui.badge :variant="$myRelation->status->badgeVariant()">Relasi {{ $myRelation->status->label() }}</x-ui.badge>
                </div>
            @endif
        </div>
    </div>

    {{-- Tabs --}}
    <div class="border-b border-border flex flex-wrap gap-1">
        @foreach ([
            'ringkasan' => 'Ringkasan',
            'wali' => 'Wali Murid',
            'tutor' => 'Tutor',
            'ubah' => 'Ubah Data',
        ] as $key => $label)
            <button
                type="button"
                wire:click="setTab('{{ $key }}')"
                class="border-b-2 px-4 py-2.5 text-sm font-medium transition-colors cursor-pointer {{ $tab === $key ? 'border-brand-600 text-brand-700' : 'border-transparent text-muted hover:text-text' }}"
            >
                {{ $label }}
            </button>
        @endforeach
    </div>

    @if ($tab === 'ringkasan')
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2 rounded-xl border border-border bg-surface p-6 space-y-4">
                <h3 class="text-sm font-semibold text-text">Informasi Siswa</h3>
                <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2 text-sm">
                    <div>
                        <dt class="text-xs text-muted">Jenjang &amp; Kelas</dt>
                        <dd class="mt-0.5 font-medium text-text">{{ $student->education_level->label() }} — {{ $student->grade }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted">Sekolah</dt>
                        <dd class="mt-0.5 font-medium text-text">{{ $student->school_name ?: '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted">Tanggal Lahir</dt>
                        <dd class="mt-0.5 font-medium text-text">{{ $student->birth_date ? $student->birth_date->translatedFormat('j F Y') : '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted">Mata Pelajaran / Layanan Anda</dt>
                        <dd class="mt-0.5 font-medium text-text">{{ $myRelation?->subject_summary ?: '-' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs text-muted">Catatan Kebutuhan Belajar</dt>
                        <dd class="mt-0.5 text-text">{{ $student->learning_needs ?: 'Belum ada catatan.' }}</dd>
                    </div>
                </dl>
            </div>

            <div class="rounded-xl border border-border bg-surface p-6 space-y-4">
                <h3 class="text-sm font-semibold text-text">Status Relasi Mengajar</h3>
                <p class="text-xs text-muted">
                    Menonaktifkan relasi tidak akan menghapus riwayat pembelajaran atau pembayaran yang sudah tercatat.
                </p>
                <div class="space-y-2">
                    @foreach ($relationStatuses as $status)
                        <button
                            type="button"
                            wire:click="changeRelationStatus('{{ $status->value }}')"
                            class="flex w-full items-center justify-between rounded-lg border px-3.5 py-2.5 text-sm font-medium transition-colors cursor-pointer {{ $myRelation?->status === $status ? 'border-brand-600 bg-brand-100/60 text-brand-800' : 'border-border bg-surface text-text hover:bg-background' }}"
                        >
                            <span>{{ $status->label() }}</span>
                            @if ($myRelation?->status === $status)
                                <i class="fa-solid fa-check text-brand-600" aria-hidden="true"></i>
                            @endif
                        </button>
                    @endforeach
                </div>
            </div>
        </div>
    @elseif ($tab === 'wali')
        <div class="rounded-xl border border-border bg-surface divide-y divide-border">
            @foreach ($student->parents as $parent)
                <div class="flex flex-col gap-3 p-5 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-semibold text-text">{{ $parent->name }}</span>
                            <x-ui.badge :variant="$parent->status->badgeVariant()">{{ $parent->status->label() }}</x-ui.badge>
                        </div>
                        <p class="mt-1 text-xs text-muted">
                            {{ $parent->pivot->relationship }} &middot; {{ $parent->email }}
                            @if ($parent->phone)
                                &middot; {{ $parent->phone }}
                            @endif
                        </p>
                    </div>
                    <x-ui.button :href="route('tutor.parents.show', $parent)" variant="outline" size="sm">
                        Lihat Wali Murid
                    </x-ui.button>
                </div>
            @endforeach
        </div>
    @elseif ($tab === 'tutor')
        <div class="rounded-xl border border-border bg-surface divide-y divide-border">
            @foreach ($student->tutorRelations as $rel)
                <div class="flex flex-col gap-2 p-5 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-sm font-semibold text-text">
                            {{ $rel->tutor->name }}
                            @if ($rel->tutor_id === auth()->id())
                                <span class="text-xs font-normal text-brand-600">(Anda)</span>
                            @endif
                        </p>
                        <p class="text-xs text-muted">
                            {{ $rel->subject_summary ?: 'Layanan les privat' }} &middot; Mode {{ $rel->learning_mode->shortLabel() }}
                        </p>
                    </div>
                    <x-ui.badge :variant="$rel->status->badgeVariant()">{{ $rel->status->label() }}</x-ui.badge>
                </div>
            @endforeach
        </div>
    @elseif ($tab === 'ubah')
        @if (! $myRelation?->isActive())
            <x-ui.alert variant="warning" title="Relasi sedang tidak aktif">
                Aktifkan kembali relasi mengajar pada tab Ringkasan untuk mengubah data akademik siswa.
            </x-ui.alert>
        @else
            <form wire:submit="updateStudent" class="max-w-2xl rounded-xl border border-border bg-surface p-6 space-y-4">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="edit-name" class="block text-sm font-medium text-text mb-1">Nama Siswa</label>
                        <input id="edit-name" type="text" wire:model="name" required class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none">
                        @error('name') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="edit-birth" class="block text-sm font-medium text-text mb-1">Tanggal Lahir</label>
                        <input id="edit-birth" type="date" wire:model="birthDate" class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none">
                    </div>
                    <div>
                        <x-ui.searchable-select
                            id="edit-level"
                            label="Jenjang"
                            wire:model="educationLevel"
                            placeholder="Pilih jenjang"
                            search-placeholder="Cari jenjang..."
                            :required="true"
                            :options="collect($educationLevels)->map(fn ($level) => ['value' => $level->value, 'label' => $level->label()])->all()"
                        />
                    </div>
                    <div>
                        <label for="edit-grade" class="block text-sm font-medium text-text mb-1">Kelas</label>
                        <input id="edit-grade" type="text" wire:model="grade" required class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none">
                    </div>
                    <div>
                        <label for="edit-school" class="block text-sm font-medium text-text mb-1">Sekolah</label>
                        <input id="edit-school" type="text" wire:model="schoolName" class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none">
                    </div>
                    <div>
                        <x-ui.searchable-select
                            id="edit-mode"
                            label="Mode Pembelajaran"
                            wire:model="relationLearningMode"
                            placeholder="Pilih mode"
                            search-placeholder="Cari mode..."
                            :required="true"
                            :options="collect($learningModes)->map(fn ($mode) => ['value' => $mode->value, 'label' => $mode->label()])->all()"
                        />
                    </div>
                    <div class="sm:col-span-2">
                        <label for="edit-subject" class="block text-sm font-medium text-text mb-1">Mata Pelajaran / Layanan</label>
                        <input id="edit-subject" type="text" wire:model="relationSubjectSummary" class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="edit-needs" class="block text-sm font-medium text-text mb-1">Catatan Kebutuhan Belajar</label>
                        <textarea id="edit-needs" rows="3" wire:model="learningNeeds" class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none"></textarea>
                    </div>
                </div>
                <div class="pt-2 flex justify-end">
                    <x-ui.button type="submit" variant="primary" wire:loading.attr="disabled">
                        Simpan Perubahan
                    </x-ui.button>
                </div>
            </form>
        @endif
    @endif
</div>
