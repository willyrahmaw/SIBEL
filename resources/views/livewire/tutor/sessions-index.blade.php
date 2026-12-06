<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-lg font-bold text-text">Sesi Pembelajaran</h2>
            <p class="text-sm text-muted">Catat pelaksanaan sesi belajar aktual, presensi siswa, materi, dan tugas lanjutan.</p>
        </div>
        <x-ui.button type="button" variant="primary" wire:click="$toggle('showCreateForm')">
            <i class="fa-solid fa-plus" aria-hidden="true"></i>
            <span>Catat Sesi Baru</span>
        </x-ui.button>
    </div>

    {{-- Pengajuan Reschedule / Izin dari Wali Murid --}}
    @if ($pendingRescheduleRequests->isNotEmpty())
        <x-ui.card title="Pengajuan Reschedule / Izin ({{ $pendingRescheduleRequests->count() }})" subtitle="Tinjau permohonan perubahan jadwal atau izin tidak hadir dari wali murid." :flush="true">
            <div class="divide-y divide-border">
                @foreach ($pendingRescheduleRequests as $req)
                    <div class="p-4 border-l-4 border-l-warning bg-warning/5 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-sm font-bold text-text">{{ $req->student->name }}</span>
                                <x-ui.badge variant="warning">{{ $req->request_type->label() }}</x-ui.badge>
                                <span class="text-xs text-muted">oleh {{ $req->parent->name }}</span>
                            </div>
                            <p class="text-xs text-muted">
                                Sesi semula: <span class="font-semibold text-text">{{ $req->session->session_date->translatedFormat('l, j M Y') }} ({{ $req->session->formattedTimeRange() }})</span>
                                @if ($req->request_type === \App\Enums\RescheduleRequestType::Reschedule && $req->proposed_date)
                                    &rarr; Usulan baru: <span class="font-semibold text-brand-700">{{ $req->proposed_date->translatedFormat('l, j M Y') }} ({{ $req->formattedProposedTime() }})</span>
                                @endif
                            </p>
                            <p class="text-xs text-text"><span class="font-medium text-muted">Alasan:</span> {{ $req->reason }}</p>
                        </div>
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center shrink-0">
                            <input
                                type="text"
                                wire:model="rescheduleNotes.{{ $req->id }}"
                                placeholder="Catatan tutor (opsional)..."
                                class="rounded-lg border border-border bg-surface px-3 py-1.5 text-xs text-text focus:border-brand-600 focus:outline-none w-full sm:w-48"
                            >
                            <div class="flex items-center gap-1.5">
                                <x-ui.button type="button" variant="primary" size="sm" wire:click="approveReschedule({{ $req->id }})">
                                    <i class="fa-solid fa-check" aria-hidden="true"></i> Setujui
                                </x-ui.button>
                                <x-ui.button type="button" variant="outline" size="sm" wire:click="rejectReschedule({{ $req->id }})">
                                    Tolak
                                </x-ui.button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-ui.card>
    @endif

    {{-- Form Sesi Baru --}}
    @if ($showCreateForm)
        <form wire:submit="createSession" class="rounded-xl border border-brand-500/40 bg-surface p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-border pb-3">
                <h3 class="text-sm font-semibold text-text">Tambah Sesi Pembelajaran</h3>
                <button type="button" wire:click="$set('showCreateForm', false)" class="text-xs text-muted hover:text-text cursor-pointer">Tutup</button>
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <x-ui.searchable-select
                        id="ses-student"
                        label="Siswa Aktif"
                        wire:model.live="studentId"
                        placeholder="-- Pilih Siswa --"
                        search-placeholder="Cari nama siswa..."
                        :required="true"
                        :options="$activeStudents->map(fn ($s) => ['value' => $s->id, 'label' => $s->name, 'sublabel' => $s->education_level->label().' · '.$s->grade])->all()"
                    />
                </div>
                <div>
                    <label for="ses-date" class="block text-xs font-medium text-text mb-1">Tanggal Sesi <span class="text-danger">*</span></label>
                    <input id="ses-date" type="date" wire:model="sessionDate" required class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label for="ses-start" class="block text-xs font-medium text-text mb-1">Mulai</label>
                        <input id="ses-start" type="time" wire:model="startedAt" required class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text">
                    </div>
                    <div>
                        <label for="ses-end" class="block text-xs font-medium text-text mb-1">Selesai</label>
                        <input id="ses-end" type="time" wire:model="endedAt" required class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text">
                    </div>
                </div>
                <div>
                    <x-ui.searchable-select
                        id="ses-mode"
                        label="Mode"
                        wire:model="learningMode"
                        placeholder="Pilih mode"
                        search-placeholder="Cari mode..."
                        :required="true"
                        :options="[
                            ['value' => 'offline', 'label' => 'Offline'],
                            ['value' => 'online', 'label' => 'Online'],
                        ]"
                    />
                </div>
                <div wire:key="ses-pkg-wrap-{{ $studentId ?? 'none' }}">
                    <x-ui.searchable-select
                        id="ses-pkg"
                        label="Paket Kuota (Opsional)"
                        wire:model="studentPackageId"
                        placeholder="Tanpa paket kuota"
                        search-placeholder="Cari paket..."
                        :options="$studentPackagesForForm->map(fn ($sp) => ['value' => $sp->id, 'label' => $sp->package_name_snapshot, 'sublabel' => 'Sisa: '.$sp->remaining_sessions.' sesi'])->all()"
                    />
                </div>
                <div>
                    <label for="ses-topic" class="block text-xs font-medium text-text mb-1">Rencana Materi</label>
                    <input id="ses-topic" type="text" wire:model="topic" placeholder="Contoh: Persamaan Linear" class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text">
                </div>
            </div>
            @error('started_at') <p class="text-xs text-danger">{{ $message }}</p> @enderror
            @error('ended_at') <p class="text-xs text-danger">{{ $message }}</p> @enderror
            <div class="flex justify-end gap-2">
                <x-ui.button type="button" variant="outline" size="sm" wire:click="$set('showCreateForm', false)">Batal</x-ui.button>
                <x-ui.button type="submit" variant="primary" size="sm">Simpan Sesi</x-ui.button>
            </div>
        </form>
    @endif

    {{-- Panel Penyelesaian Sesi & Presensi --}}
    @if ($completingSession)
        <form wire:submit="submitCompletion" class="rounded-xl border border-brand-600 bg-surface p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-border pb-3">
                <div>
                    <h3 class="text-sm font-bold text-text">Catat Hasil Pertemuan — {{ $completingSession->student->name }}</h3>
                    <p class="text-xs text-muted">
                        {{ $completingSession->session_date->translatedFormat('l, j F Y') }} &middot; {{ $completingSession->formattedTimeRange() }}
                        @if ($completingSession->studentPackage)
                            &middot; Paket: {{ $completingSession->studentPackage->package_name_snapshot }} (Sisa {{ $completingSession->studentPackage->remaining_sessions }} sesi)
                        @endif
                    </p>
                </div>
                <button type="button" wire:click="$set('completingSessionId', null)" class="text-xs text-muted hover:text-text cursor-pointer">Tutup</button>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <x-ui.searchable-select
                        id="comp-att"
                        label="Presensi Siswa"
                        wire:model="attendanceStatus"
                        placeholder="Pilih presensi"
                        search-placeholder="Cari status presensi..."
                        :required="true"
                        :options="collect($attendanceStatuses)->map(fn ($att) => ['value' => $att->value, 'label' => $att->label()])->all()"
                    />
                </div>
                <div>
                    <label for="comp-topic" class="block text-xs font-medium text-text mb-1">Materi yang Dibahas <span class="text-danger">*</span></label>
                    <input id="comp-topic" type="text" wire:model="completeTopic" required placeholder="Contoh: Pecahan & Desimal" class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text">
                    @error('completeTopic') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="comp-summary" class="block text-xs font-medium text-text mb-1">Catatan Tutor (Dapat Dilihat Wali Murid)</label>
                    <textarea id="comp-summary" rows="3" wire:model="completeSummary" placeholder="Ringkasan pemahaman siswa, poin yang sudah dikuasai, dan hal yang perlu dilatih." class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text"></textarea>
                </div>
                <div class="sm:col-span-2">
                    <label for="comp-hw" class="block text-xs font-medium text-text mb-1">Tugas Lanjutan / Latihan (Opsional)</label>
                    <input id="comp-hw" type="text" wire:model="completeHomework" placeholder="Contoh: Kerjakan latihan halaman 24 nomor 1-5" class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text">
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <x-ui.button type="button" variant="outline" size="sm" wire:click="$set('completingSessionId', null)">Batal</x-ui.button>
                <x-ui.button type="submit" variant="primary" size="sm">Simpan &amp; Selesaikan Sesi</x-ui.button>
            </div>
        </form>
    @endif

    {{-- Filter & Daftar Sesi --}}
    <div class="rounded-xl border border-border bg-surface p-4 flex flex-wrap items-center gap-2">
        <x-ui.searchable-select
            id="ses-filter-student"
            wire:model.live="filterStudentId"
            placeholder="Semua Siswa"
            search-placeholder="Cari siswa..."
            empty-value=""
            size="sm"
            class="w-48"
            :options="$activeStudents->map(fn ($s) => ['value' => $s->id, 'label' => $s->name])->all()"
        />
        <x-ui.searchable-select
            id="ses-filter-status"
            wire:model.live="filterStatus"
            placeholder="Semua Status"
            search-placeholder="Cari status..."
            empty-value=""
            size="sm"
            class="w-44"
            :options="collect($sessionStatuses)->map(fn ($st) => ['value' => $st->value, 'label' => $st->label()])->all()"
        />
    </div>

    @if ($sessions->isEmpty())
        <x-ui.empty-state icon="fa-solid fa-chalkboard" title="Belum ada sesi pembelajaran" description="Catat sesi dari menu Jadwal Les atau klik Catat Sesi Baru di atas." />
    @else
        <div class="rounded-xl border border-border bg-surface divide-y divide-border overflow-hidden">
            @foreach ($sessions as $ses)
                @php
                    $statusBorder = match ($ses->status) {
                        \App\Enums\SessionStatus::Completed => 'border-l-success',
                        \App\Enums\SessionStatus::Scheduled => 'border-l-brand-600',
                        \App\Enums\SessionStatus::Cancelled => 'border-l-danger',
                        default => 'border-l-warning',
                    };
                    $parentContact = $ses->student->parents->first();
                    $waSummaryUrl = ($ses->status === \App\Enums\SessionStatus::Completed && $parentContact)
                        ? \App\Support\WhatsAppLink::forSessionSummary($parentContact->phone, $parentContact->name, $ses)
                        : null;
                @endphp
                <div class="p-5 border-l-4 {{ $statusBorder }} flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-sm font-bold text-text">{{ $ses->student->name }}</span>
                            <x-ui.badge :variant="$ses->status->badgeVariant()">{{ $ses->status->label() }}</x-ui.badge>
                            @if ($ses->attendance)
                                <x-ui.badge :variant="$ses->attendance->status->badgeVariant()">{{ $ses->attendance->status->label() }}</x-ui.badge>
                            @endif
                            <x-ui.badge variant="brand">{{ $ses->learning_mode->shortLabel() }}</x-ui.badge>
                        </div>
                        <p class="text-xs text-muted">
                            {{ $ses->session_date->translatedFormat('l, j F Y') }} &middot; {{ $ses->formattedTimeRange() }} ({{ $ses->duration_minutes }} menit)
                            @if ($ses->quota_deducted_at)
                                &middot; <span class="text-success font-medium">Kuota terpotong</span>
                            @endif
                        </p>
                        @if ($ses->topic)
                            <p class="text-sm font-medium text-text mt-1">Materi: {{ $ses->topic }}</p>
                        @endif
                        @if ($ses->summary)
                            <p class="text-xs text-muted">{{ $ses->summary }}</p>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        @if ($waSummaryUrl)
                            <a
                                href="{{ $waSummaryUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1.5 rounded-lg border border-success/40 bg-success/10 px-2.5 py-1.5 text-xs font-medium text-success hover:bg-success/15"
                                title="Kirim ringkasan sesi ke wali murid via WhatsApp"
                            >
                                <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
                                <span>Kirim WA</span>
                            </a>
                        @endif
                        @if ($ses->status !== \App\Enums\SessionStatus::Cancelled)
                            <x-ui.button type="button" variant="outline" size="sm" wire:click="openCompleteForm({{ $ses->id }})">
                                {{ $ses->status === \App\Enums\SessionStatus::Completed ? 'Ubah Catatan' : 'Catat Hasil' }}
                            </x-ui.button>
                        @endif
                        @if ($ses->status === \App\Enums\SessionStatus::Scheduled)
                            <x-ui.button
                                type="button"
                                variant="ghost"
                                size="sm"
                                @click="window.sibelConfirm({ title: 'Batalkan Sesi?', text: 'Sesi pembelajaran ini akan ditandai Dibatalkan.', confirmText: 'Ya, Batalkan' }).then(ok => { if (ok) $wire.cancelSession({{ $ses->id }}); })"
                            >
                                Batalkan
                            </x-ui.button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
        <div>{{ $sessions->links() }}</div>
    @endif
</div>
