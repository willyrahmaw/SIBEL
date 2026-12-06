<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-lg font-bold text-text">Penilaian &amp; Laporan Perkembangan</h2>
            <p class="text-sm text-muted">Catat nilai evaluasi dan susun laporan perkembangan yang objektif untuk wali murid.</p>
        </div>
        <x-ui.searchable-select
            id="ass-filter-student"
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
        <button type="button" wire:click="setTab('assessments')" class="border-b-2 px-4 py-2.5 text-sm font-medium cursor-pointer {{ $tab === 'assessments' ? 'border-brand-600 text-brand-700' : 'border-transparent text-muted hover:text-text' }}">
            Penilaian &amp; Nilai
        </button>
        <button type="button" wire:click="setTab('reports')" class="border-b-2 px-4 py-2.5 text-sm font-medium cursor-pointer {{ $tab === 'reports' ? 'border-brand-600 text-brand-700' : 'border-transparent text-muted hover:text-text' }}">
            Laporan Perkembangan
        </button>
    </div>

    @if ($tab === 'assessments')
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <form wire:submit="saveAssessment" class="rounded-xl border border-border bg-surface p-5 space-y-4 self-start">
                <h3 class="text-sm font-semibold text-text border-b border-border pb-3">Catat Nilai Evaluasi</h3>

                <div>
                    <x-ui.searchable-select
                        id="ass-student"
                        label="Siswa"
                        wire:model="assessmentStudentId"
                        placeholder="-- Pilih Siswa --"
                        search-placeholder="Cari nama siswa..."
                        :required="true"
                        :options="$activeStudents->map(fn ($s) => ['value' => $s->id, 'label' => $s->name])->all()"
                    />
                </div>

                <div>
                    <x-ui.searchable-select
                        id="ass-subject"
                        label="Mata Pelajaran"
                        wire:model="assessmentSubjectId"
                        placeholder="Opsional"
                        search-placeholder="Cari mata pelajaran..."
                        :options="$subjects->map(fn ($sub) => ['value' => $sub->id, 'label' => $sub->name])->all()"
                    />
                </div>

                <div>
                    <label for="ass-title" class="block text-xs font-medium text-text mb-1">Judul Evaluasi <span class="text-danger">*</span></label>
                    <input id="ass-title" type="text" wire:model="assessmentTitle" required placeholder="Contoh: Kuis Pecahan Bab 3" class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <x-ui.searchable-select
                            id="ass-cat"
                            label="Kategori"
                            wire:model="assessmentCategory"
                            placeholder="Pilih kategori"
                            search-placeholder="Cari kategori..."
                            :required="true"
                            :options="collect($categories)->map(fn ($cat) => ['value' => $cat->value, 'label' => $cat->label()])->all()"
                        />
                    </div>
                    <div>
                        <label for="ass-date" class="block text-xs font-medium text-text mb-1">Tanggal</label>
                        <input id="ass-date" type="date" wire:model="assessedAt" required class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="ass-score" class="block text-xs font-medium text-text mb-1">Nilai <span class="text-danger">*</span></label>
                        <input id="ass-score" type="number" step="any" min="0" wire:model="score" required class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text">
                        @error('score') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="ass-max" class="block text-xs font-medium text-text mb-1">Nilai Maksimal</label>
                        <input id="ass-max" type="number" step="1" min="1" wire:model="maxScore" required class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text">
                    </div>
                </div>

                <div>
                    <label for="ass-notes" class="block text-xs font-medium text-text mb-1">Catatan Objektif</label>
                    <textarea id="ass-notes" rows="2" wire:model="assessmentNotes" class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text"></textarea>
                </div>

                <x-ui.button type="submit" variant="primary" class="w-full">Simpan Nilai</x-ui.button>
            </form>

            <div class="lg:col-span-2">
                @if ($assessments->isEmpty())
                    <x-ui.empty-state icon="fa-solid fa-chart-line" title="Belum ada data penilaian" description="Catat nilai kuis, latihan, atau ujian untuk memantau tren perkembangan siswa." />
                @else
                    <div class="rounded-xl border border-border bg-surface divide-y divide-border">
                        @foreach ($assessments as $ass)
                            <div class="p-4 flex items-center justify-between gap-4">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm font-semibold text-text">{{ $ass->title }}</span>
                                        <x-ui.badge variant="brand">{{ $ass->student->name }}</x-ui.badge>
                                        <x-ui.badge variant="neutral">{{ $ass->category->label() }}</x-ui.badge>
                                    </div>
                                    <p class="mt-0.5 text-xs text-muted">
                                        {{ $ass->assessed_at->translatedFormat('j M Y') }}
                                        @if ($ass->subject) &middot; {{ $ass->subject->name }} @endif
                                    </p>
                                    @if ($ass->notes)
                                        <p class="mt-1 text-xs text-muted">{{ $ass->notes }}</p>
                                    @endif
                                </div>
                                <div class="text-right shrink-0">
                                    <span class="text-lg font-bold text-brand-800">{{ $ass->score }}</span>
                                    <span class="text-xs text-muted">/ {{ $ass->max_score }}</span>
                                    <p class="text-[11px] text-muted">{{ $ass->percentage() }}%</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="pt-3">{{ $assessments->links() }}</div>
                @endif
            </div>
        </div>
    @else
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <form wire:submit="saveReport" class="rounded-xl border border-border bg-surface p-5 space-y-4 self-start">
                <h3 class="text-sm font-semibold text-text border-b border-border pb-3">Buat Laporan Perkembangan</h3>

                <div>
                    <x-ui.searchable-select
                        id="rep-student"
                        label="Siswa"
                        wire:model="reportStudentId"
                        placeholder="-- Pilih Siswa --"
                        search-placeholder="Cari nama siswa..."
                        :required="true"
                        :options="$activeStudents->map(fn ($s) => ['value' => $s->id, 'label' => $s->name])->all()"
                    />
                </div>

                <div>
                    <label for="rep-title" class="block text-xs font-medium text-text mb-1">Judul Laporan <span class="text-danger">*</span></label>
                    <input id="rep-title" type="text" wire:model="reportTitle" required placeholder="Contoh: Laporan Perkembangan Desember 2026" class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="rep-start" class="block text-xs font-medium text-text mb-1">Periode Mulai</label>
                        <input id="rep-start" type="date" wire:model="periodStart" required class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text">
                    </div>
                    <div>
                        <label for="rep-end" class="block text-xs font-medium text-text mb-1">Periode Selesai</label>
                        <input id="rep-end" type="date" wire:model="periodEnd" required class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text">
                    </div>
                </div>

                <div>
                    <label for="rep-summary" class="block text-xs font-medium text-text mb-1">Ringkasan Perkembangan <span class="text-danger">*</span></label>
                    <textarea id="rep-summary" rows="3" wire:model="reportSummary" required placeholder="Gunakan bahasa objektif dan mudah dipahami wali murid." class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text"></textarea>
                </div>

                <div>
                    <label for="rep-str" class="block text-xs font-medium text-text mb-1">Hal yang Sudah Berkembang Baik</label>
                    <textarea id="rep-str" rows="2" wire:model="reportStrengths" class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text"></textarea>
                </div>

                <div>
                    <label for="rep-rec" class="block text-xs font-medium text-text mb-1">Saran Tindak Lanjut</label>
                    <textarea id="rep-rec" rows="2" wire:model="reportRecommendations" class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text"></textarea>
                </div>

                <label class="inline-flex items-center gap-2 text-xs text-text cursor-pointer">
                    <input type="checkbox" wire:model="publishImmediately" class="h-4 w-4 rounded border-border text-brand-600">
                    <span>Terbitkan langsung agar dapat dilihat wali murid</span>
                </label>

                <x-ui.button type="submit" variant="primary" class="w-full">Simpan Laporan</x-ui.button>
            </form>

            <div class="lg:col-span-2 space-y-3">
                @if ($reports->isEmpty())
                    <x-ui.empty-state icon="fa-solid fa-file-signature" title="Belum ada laporan perkembangan" description="Susun laporan berkala agar wali murid memahami perkembangan belajar anaknya." />
                @else
                    @foreach ($reports as $rep)
                        <div class="rounded-xl border border-border bg-surface p-5 space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h4 class="text-sm font-bold text-text">{{ $rep->title }}</h4>
                                    <x-ui.badge variant="brand">{{ $rep->student->name }}</x-ui.badge>
                                    <x-ui.badge :variant="$rep->isPublished() ? 'success' : 'warning'">
                                        {{ $rep->isPublished() ? 'Diterbitkan' : 'Draft' }}
                                    </x-ui.badge>
                                </div>
                                <div class="flex items-center gap-2">
                                    <x-ui.button :href="route('progress-reports.pdf', $rep)" variant="outline" size="sm">
                                        <i class="fa-solid fa-file-pdf text-danger" aria-hidden="true"></i>
                                        <span>Ekspor PDF</span>
                                    </x-ui.button>
                                    @if (! $rep->isPublished())
                                        <x-ui.button type="button" variant="primary" size="sm" wire:click="publishReport({{ $rep->id }})">
                                            Terbitkan
                                        </x-ui.button>
                                    @endif
                                </div>
                            </div>
                            <p class="text-xs text-muted">
                                Periode {{ $rep->period_start->translatedFormat('j M Y') }} – {{ $rep->period_end->translatedFormat('j M Y') }}
                            </p>
                            <p class="text-sm text-text">{{ $rep->summary }}</p>
                            @if ($rep->recommendations)
                                <p class="text-xs text-muted"><strong class="text-text">Saran tindak lanjut:</strong> {{ $rep->recommendations }}</p>
                            @endif
                        </div>
                    @endforeach
                    <div class="pt-2">{{ $reports->links() }}</div>
                @endif
            </div>
        </div>
    @endif
</div>
