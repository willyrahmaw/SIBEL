<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-lg font-bold text-text">Materi &amp; Tugas</h2>
            <p class="text-sm text-muted">Bagikan materi belajar dan tugas untuk siswa dengan penyimpanan lampiran privat terotorisasi.</p>
        </div>
        <x-ui.searchable-select
            id="mat-filter-student"
            wire:model.live="filterStudentId"
            placeholder="Semua Siswa"
            search-placeholder="Cari siswa..."
            empty-value=""
            size="sm"
            class="w-52"
            :options="$activeStudents->map(fn ($s) => ['value' => $s->id, 'label' => $s->name])->all()"
        />
    </div>

    <div class="border-b border-border flex gap-1">
        <button type="button" wire:click="setTab('materials')" class="border-b-2 px-4 py-2.5 text-sm font-medium cursor-pointer {{ $tab === 'materials' ? 'border-brand-600 text-brand-700' : 'border-transparent text-muted hover:text-text' }}">
            Materi Belajar
        </button>
        <button type="button" wire:click="setTab('assignments')" class="border-b-2 px-4 py-2.5 text-sm font-medium cursor-pointer {{ $tab === 'assignments' ? 'border-brand-600 text-brand-700' : 'border-transparent text-muted hover:text-text' }}">
            Tugas Siswa
        </button>
    </div>

    @if ($tab === 'materials')
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <form wire:submit="saveMaterial" class="rounded-xl border border-border bg-surface p-5 space-y-4 self-start">
                <h3 class="text-sm font-semibold text-text border-b border-border pb-3">Tambah Materi Baru</h3>

                <div>
                    <x-ui.searchable-select
                        id="mat-student"
                        label="Siswa"
                        wire:model="materialStudentId"
                        placeholder="-- Pilih Siswa --"
                        search-placeholder="Cari nama siswa..."
                        :required="true"
                        :options="$activeStudents->map(fn ($s) => ['value' => $s->id, 'label' => $s->name])->all()"
                    />
                </div>

                <div>
                    <x-ui.searchable-select
                        id="mat-subject"
                        label="Mata Pelajaran"
                        wire:model="materialSubjectId"
                        placeholder="Opsional"
                        search-placeholder="Cari mata pelajaran..."
                        :options="$subjects->map(fn ($sub) => ['value' => $sub->id, 'label' => $sub->name])->all()"
                    />
                </div>

                <div>
                    <label for="mat-title" class="block text-xs font-medium text-text mb-1">Judul Materi <span class="text-danger">*</span></label>
                    <input id="mat-title" type="text" wire:model="materialTitle" required placeholder="Contoh: Modul Aljabar Bab 2" class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text">
                    @error('materialTitle') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="mat-desc" class="block text-xs font-medium text-text mb-1">Deskripsi</label>
                    <textarea id="mat-desc" rows="2" wire:model="materialDescription" class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text"></textarea>
                </div>

                <div>
                    <label for="mat-url" class="block text-xs font-medium text-text mb-1">Tautan Eksternal (Opsional)</label>
                    <input id="mat-url" type="url" wire:model="materialExternalUrl" placeholder="https://..." class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text">
                    @error('materialExternalUrl') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="mat-file" class="block text-xs font-medium text-text mb-1">Lampiran File (PDF/Doc/Gambar, maks 5MB)</label>
                    <input id="mat-file" type="file" wire:model="materialFile" class="block w-full text-xs text-muted file:mr-3 file:rounded-lg file:border-0 file:bg-brand-100 file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-brand-800">
                    @error('materialFile') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <x-ui.button type="submit" variant="primary" class="w-full" wire:loading.attr="disabled">Simpan Materi</x-ui.button>
            </form>

            <div class="lg:col-span-2 space-y-3">
                @if ($materials->isEmpty())
                    <x-ui.empty-state icon="fa-solid fa-file-lines" title="Belum ada materi belajar" description="Unggah modul, ringkasan, atau tautan belajar untuk siswa Anda." />
                @else
                    @foreach ($materials as $mat)
                        <div class="rounded-xl border border-border bg-surface p-5 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h4 class="text-sm font-bold text-text">{{ $mat->title }}</h4>
                                    <x-ui.badge variant="brand">{{ $mat->student->name }}</x-ui.badge>
                                    @if ($mat->subject)
                                        <x-ui.badge variant="neutral">{{ $mat->subject->name }}</x-ui.badge>
                                    @endif
                                </div>
                                @if ($mat->description)
                                    <p class="text-xs text-muted">{{ $mat->description }}</p>
                                @endif
                                <div class="pt-1 flex flex-wrap items-center gap-3 text-xs">
                                    @if ($mat->file_path)
                                        <a href="{{ route('attachments.materials.download', $mat) }}" class="font-medium text-brand-600 hover:underline">
                                            <i class="fa-solid fa-download mr-1" aria-hidden="true"></i>{{ $mat->file_name }}
                                        </a>
                                    @endif
                                    @if ($mat->external_url)
                                        <a href="{{ $mat->external_url }}" target="_blank" rel="noopener noreferrer" class="font-medium text-brand-600 hover:underline">
                                            <i class="fa-solid fa-arrow-up-right-from-square mr-1" aria-hidden="true"></i>Buka Tautan
                                        </a>
                                    @endif
                                </div>
                            </div>
                            <button
                                type="button"
                                @click="window.sibelConfirm({ title: 'Hapus Materi?', text: 'Materi belajar dan lampirannya akan dihapus permanen.', confirmText: 'Ya, Hapus' }).then(ok => { if (ok) $wire.deleteMaterial({{ $mat->id }}); })"
                                class="text-xs font-medium text-danger hover:underline cursor-pointer shrink-0"
                            >
                                Hapus
                            </button>
                        </div>
                    @endforeach
                    <div class="pt-2">{{ $materials->links() }}</div>
                @endif
            </div>
        </div>
    @else
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <form wire:submit="saveAssignment" class="rounded-xl border border-border bg-surface p-5 space-y-4 self-start">
                <h3 class="text-sm font-semibold text-text border-b border-border pb-3">Buat Tugas Siswa</h3>

                <div>
                    <x-ui.searchable-select
                        id="asg-student"
                        label="Siswa"
                        wire:model="assignmentStudentId"
                        placeholder="-- Pilih Siswa --"
                        search-placeholder="Cari nama siswa..."
                        :required="true"
                        :options="$activeStudents->map(fn ($s) => ['value' => $s->id, 'label' => $s->name])->all()"
                    />
                </div>

                <div>
                    <label for="asg-title" class="block text-xs font-medium text-text mb-1">Judul Tugas <span class="text-danger">*</span></label>
                    <input id="asg-title" type="text" wire:model="assignmentTitle" required placeholder="Contoh: Latihan Soal Pecahan" class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text">
                </div>

                <div>
                    <label for="asg-due" class="block text-xs font-medium text-text mb-1">Tenggat Waktu</label>
                    <input id="asg-due" type="date" wire:model="assignmentDueDate" class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text">
                </div>

                <div>
                    <label for="asg-inst" class="block text-xs font-medium text-text mb-1">Instruksi <span class="text-danger">*</span></label>
                    <textarea id="asg-inst" rows="3" wire:model="assignmentInstructions" required class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text"></textarea>
                </div>

                <div>
                    <label for="asg-file" class="block text-xs font-medium text-text mb-1">Lampiran Soal (Opsional, maks 5MB)</label>
                    <input id="asg-file" type="file" wire:model="assignmentFile" class="block w-full text-xs text-muted file:mr-3 file:rounded-lg file:border-0 file:bg-brand-100 file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-brand-800">
                </div>

                <x-ui.button type="submit" variant="primary" class="w-full" wire:loading.attr="disabled">Berikan Tugas</x-ui.button>
            </form>

            <div class="lg:col-span-2 space-y-3">
                @if ($assignments->isEmpty())
                    <x-ui.empty-state icon="fa-solid fa-list-check" title="Belum ada tugas" description="Buat tugas latihan untuk membantu siswa mendalami materi di rumah." />
                @else
                    @foreach ($assignments as $asg)
                        <div class="rounded-xl border border-border bg-surface p-5 space-y-3">
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h4 class="text-sm font-bold text-text">{{ $asg->title }}</h4>
                                        <x-ui.badge variant="brand">{{ $asg->student->name }}</x-ui.badge>
                                        <x-ui.badge :variant="$asg->status->badgeVariant()">{{ $asg->status->label() }}</x-ui.badge>
                                    </div>
                                    <p class="mt-1 text-xs text-muted">{{ $asg->instructions }}</p>
                                    <div class="mt-1.5 flex flex-wrap items-center gap-3 text-xs text-muted">
                                        @if ($asg->due_date)
                                            <span>Tenggat: <strong class="text-text">{{ $asg->due_date->translatedFormat('j M Y') }}</strong></span>
                                        @endif
                                        @if ($asg->score !== null)
                                            <span>Nilai: <strong class="text-brand-700">{{ $asg->score }}</strong></span>
                                        @endif
                                        @if ($asg->file_path)
                                            <a href="{{ route('attachments.assignments.download', $asg) }}" class="font-medium text-brand-600 hover:underline">
                                                <i class="fa-solid fa-download mr-1" aria-hidden="true"></i>{{ $asg->file_name }}
                                            </a>
                                        @endif
                                        @if ($asg->submission_file_path)
                                            <a href="{{ route('attachments.assignments.submission', $asg) }}" class="font-medium text-success hover:underline">
                                                <i class="fa-solid fa-file-circle-check mr-1" aria-hidden="true"></i>Jawaban Wali: {{ $asg->submission_file_name }}
                                            </a>
                                        @endif
                                    </div>
                                    @if ($asg->submission_notes)
                                        <p class="mt-1 text-xs text-muted"><strong class="text-text">Catatan Wali:</strong> {{ $asg->submission_notes }}</p>
                                    @endif
                                </div>
                                <x-ui.button type="button" variant="outline" size="sm" wire:click="openReview({{ $asg->id }})">
                                    Periksa / Nilai
                                </x-ui.button>
                            </div>

                            @if ($reviewingAssignmentId === $asg->id)
                                <form wire:submit="saveReview" class="border-t border-border pt-3 grid grid-cols-1 gap-3 sm:grid-cols-3">
                                    <div>
                                        <x-ui.searchable-select
                                            id="rev-status-{{ $asg->id }}"
                                            label="Status"
                                            wire:model="reviewStatus"
                                            placeholder="Pilih status"
                                            search-placeholder="Cari status..."
                                            :required="true"
                                            size="sm"
                                            :options="collect($assignmentStatuses)->map(fn ($st) => ['value' => $st->value, 'label' => $st->label()])->all()"
                                        />
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-text mb-1">Nilai (0–100)</label>
                                        <input type="number" step="any" min="0" max="100" wire:model="reviewScore" class="block w-full rounded-lg border border-border bg-surface px-2.5 py-1.5 text-xs text-text">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-medium text-text mb-1">Umpan Balik</label>
                                        <input type="text" wire:model="reviewFeedback" placeholder="Catatan untuk siswa/wali" class="block w-full rounded-lg border border-border bg-surface px-2.5 py-1.5 text-xs text-text">
                                    </div>
                                    <div class="sm:col-span-3 flex justify-end gap-2">
                                        <x-ui.button type="button" variant="ghost" size="sm" wire:click="$set('reviewingAssignmentId', null)">Batal</x-ui.button>
                                        <x-ui.button type="submit" variant="primary" size="sm">Simpan Penilaian</x-ui.button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    @endforeach
                    <div class="pt-2">{{ $assignments->links() }}</div>
                @endif
            </div>
        </div>
    @endif
</div>
