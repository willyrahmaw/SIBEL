<div class="space-y-6">
    <x-ui.card accent="brand">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-lg font-bold text-brand-950">Halo, {{ auth()->user()->name }}</h2>
                <p class="mt-0.5 text-sm text-muted">
                    Ringkasan kegiatan les privat Anda, {{ now()->translatedFormat('l, j F Y') }}.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.button :href="route('tutor.onboard')" variant="primary" size="sm">
                    <i class="fa-solid fa-user-plus" aria-hidden="true"></i>
                    <span>Tambah Wali Murid</span>
                </x-ui.button>
                <x-ui.button :href="route('tutor.schedules', ['viewMode' => 'calendar'])" variant="outline" size="sm">
                    <i class="fa-regular fa-calendar-days" aria-hidden="true"></i>
                    <span>Kalender Mingguan</span>
                </x-ui.button>
            </div>
        </div>
    </x-ui.card>

    @if ($pendingReschedulesCount > 0)
        <x-ui.alert variant="warning" title="Pengajuan Reschedule / Izin Menunggu Konfirmasi">
            Ada <strong>{{ $pendingReschedulesCount }} pengajuan</strong> perubahan jadwal / izin sesi dari wali murid yang perlu ditinjau.
            <a href="{{ route('tutor.sessions') }}" class="ml-1 font-semibold underline">Tinjau di Sesi Pembelajaran &rarr;</a>
        </x-ui.alert>
    @endif

    {{-- Onboarding Checklist (B4) --}}
    @if ($showOnboardingChecklist)
        @php
            $doneCount = collect($onboardingSteps)->where('done', true)->count();
            $totalSteps = count($onboardingSteps);
        @endphp
        <x-ui.card title="Langkah Awal Memulai SIBEL ({{ $doneCount }}/{{ $totalSteps }})" subtitle="Selesaikan panduan singkat berikut agar sistem les privat Anda siap digunakan." icon="fa-solid fa-list-check" accent="brand">
            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                @foreach ($onboardingSteps as $step)
                    <a
                        href="{{ $step['route'] }}"
                        class="flex items-center gap-3 rounded-lg border p-3 text-xs transition-colors {{ $step['done'] ? 'border-success/30 bg-success/5 text-muted' : 'border-border bg-surface hover:border-brand-600/40 text-text' }}"
                    >
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full {{ $step['done'] ? 'bg-success text-white' : 'bg-brand-100 text-brand-700' }}">
                            <i class="fa-solid {{ $step['done'] ? 'fa-check' : 'fa-arrow-right' }} text-[10px]" aria-hidden="true"></i>
                        </span>
                        <span class="font-medium {{ $step['done'] ? 'line-through' : '' }}">{{ $step['label'] }}</span>
                    </a>
                @endforeach
            </div>
        </x-ui.card>
    @endif

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-ui.stat-card
            label="Siswa Aktif"
            :value="$activeStudentsCount"
            hint="Terhubung dengan Anda"
            icon="fa-solid fa-user-graduate"
            variant="brand"
            :href="route('tutor.students-parents')"
            link-label="Kelola siswa"
        />
        <x-ui.stat-card
            label="Total Wali Murid"
            :value="$totalParentsCount"
            hint="Akun terhubung"
            icon="fa-solid fa-people-roof"
            variant="navy"
            :href="route('tutor.students-parents', ['tab' => 'parents'])"
            link-label="Lihat wali murid"
        />
        <x-ui.stat-card
            label="Menunggu Aktivasi"
            :value="$pendingParentsCount"
            hint="Akun wali murid baru"
            icon="fa-solid fa-user-clock"
            variant="warning"
            :href="route('tutor.students-parents', ['tab' => 'parents'])"
            link-label="Periksa status"
        />
        <x-ui.stat-card
            label="Jadwal Hari Ini"
            :value="$todaySchedulesCount"
            hint="Pertemuan terjadwal"
            icon="fa-regular fa-calendar-check"
            variant="success"
            :href="route('tutor.schedules')"
            link-label="Buka jadwal"
        />
    </div>

    {{-- Grid: Jadwal & Sesi Hari Ini (B2) + Peringatan Kuota Hampir Habis (A4) --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <x-ui.card title="Agenda & Sesi Hari Ini" subtitle="Catat hasil pertemuan langsung dari dashboard." icon="fa-regular fa-clock" accent="brand" :flush="true">
            <x-slot:actions>
                <a href="{{ route('tutor.sessions') }}" class="text-xs font-semibold text-brand-600 hover:text-brand-700">
                    Semua sesi &rarr;
                </a>
            </x-slot:actions>

            @if ($todaySessions->isEmpty() && $todayUnrecordedOccurrences->isEmpty())
                <div class="p-6 text-center text-xs text-muted">
                    Tidak ada pertemuan terjadwal untuk hari ini.
                </div>
            @else
                <div class="divide-y divide-border">
                    @foreach ($todaySessions as $ses)
                        @php
                            $border = $ses->status === \App\Enums\SessionStatus::Completed
                                ? 'border-l-success'
                                : ($ses->status === \App\Enums\SessionStatus::Cancelled ? 'border-l-danger' : 'border-l-brand-600');
                        @endphp
                        <div class="p-4 border-l-4 {{ $border }} flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-xs font-bold text-brand-700">{{ $ses->formattedTimeRange() }}</span>
                                    <x-ui.badge :variant="$ses->status->badgeVariant()">{{ $ses->status->label() }}</x-ui.badge>
                                </div>
                                <p class="mt-0.5 text-sm font-semibold text-text truncate">{{ $ses->student->name }}</p>
                                @if ($ses->topic)
                                    <p class="text-xs text-muted truncate">{{ $ses->topic }}</p>
                                @endif
                            </div>
                            @if ($ses->status === \App\Enums\SessionStatus::Scheduled)
                                <x-ui.button type="button" variant="primary" size="sm" wire:click="openQuickCompleteSession({{ $ses->id }})">
                                    Catat Hasil
                                </x-ui.button>
                            @endif
                        </div>
                    @endforeach

                    @foreach ($todayUnrecordedOccurrences as $occ)
                        @php $sch = $occ['schedule']; @endphp
                        <div class="p-4 border-l-4 border-l-brand-600 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-xs font-bold text-brand-700">{{ $sch->formattedTimeRange() }}</span>
                                    <x-ui.badge variant="brand">{{ $sch->learning_mode->shortLabel() }}</x-ui.badge>
                                </div>
                                <p class="mt-0.5 text-sm font-semibold text-text truncate">{{ $sch->student->name }} — {{ $sch->title }}</p>
                            </div>
                            <x-ui.button type="button" variant="primary" size="sm" wire:click="openQuickCompleteSchedule({{ $sch->id }})">
                                Catat Hasil
                            </x-ui.button>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ui.card>

        <x-ui.card title="Peringatan Kuota Hampir Habis" subtitle="Siswa dengan sisa kuota ≤ 1 sesi." icon="fa-solid fa-triangle-exclamation" accent="warning" :flush="true">
            <x-slot:actions>
                <a href="{{ route('tutor.packages-rates', ['tab' => 'student-packages']) }}" class="text-xs font-semibold text-brand-600 hover:text-brand-700">
                    Kelola paket &rarr;
                </a>
            </x-slot:actions>

            @if ($lowQuotaPackages->isEmpty())
                <div class="p-6 text-center text-xs text-muted">
                    Semua siswa dengan paket kuota masih memiliki sisa pertemuan yang cukup.
                </div>
            @else
                <div class="divide-y divide-border">
                    @foreach ($lowQuotaPackages as $sp)
                        <div class="p-4 border-l-4 {{ $sp->remaining_sessions === 0 ? 'border-l-danger' : 'border-l-warning' }} flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-semibold text-text truncate">{{ $sp->student->name }}</span>
                                    <x-ui.badge :variant="$sp->remaining_sessions === 0 ? 'danger' : 'warning'">
                                        Sisa {{ $sp->remaining_sessions }} sesi
                                    </x-ui.badge>
                                </div>
                                <p class="text-xs text-muted truncate">{{ $sp->package_name_snapshot }}</p>
                            </div>
                            @if ($sp->tutoringPackage?->is_active)
                                <x-ui.button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    @click="window.sibelConfirm({ title: 'Perpanjang Paket {{ $sp->student->name }}?', text: 'Paket {{ $sp->package_name_snapshot }} akan disalin ulang dan tagihan baru diterbitkan otomatis.', confirmText: 'Ya, Perpanjang', icon: 'question', danger: false }).then(ok => { if (ok) $wire.quickRenewPackage({{ $sp->id }}); })"
                                >
                                    <i class="fa-solid fa-rotate" aria-hidden="true"></i>
                                    <span>Perpanjang</span>
                                </x-ui.button>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ui.card>
    </div>

    {{-- Quick Complete Session Modal (B2) --}}
    @if ($quickSessionId || $quickScheduleId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-brand-950/50 p-4">
            <form wire:submit="saveQuickCompletion" class="w-full max-w-lg rounded-xl border border-border bg-surface p-6 shadow-xl space-y-4">
                <div class="flex items-center justify-between border-b border-border pb-3">
                    <h3 class="text-sm font-bold text-text">Catat Hasil Sesi Hari Ini</h3>
                    <button type="button" wire:click="closeQuickModal" class="text-xs text-muted hover:text-text cursor-pointer">Tutup</button>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <x-ui.searchable-select
                            id="quick-att"
                            label="Presensi Siswa"
                            wire:model="quickAttendanceStatus"
                            placeholder="Pilih presensi"
                            :required="true"
                            :options="collect($attendanceStatuses)->map(fn ($att) => ['value' => $att->value, 'label' => $att->label()])->all()"
                        />
                    </div>
                    <div>
                        <label for="quick-topic" class="block text-xs font-medium text-text mb-1">Materi yang Dibahas <span class="text-danger">*</span></label>
                        <input id="quick-topic" type="text" wire:model="quickTopic" required class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text">
                        @error('quickTopic') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="quick-summary" class="block text-xs font-medium text-text mb-1">Ringkasan Perkembangan (Dilihat Wali Murid)</label>
                        <textarea id="quick-summary" rows="3" wire:model="quickSummary" placeholder="Ringkasan pemahaman siswa pada sesi hari ini..." class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text"></textarea>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="quick-hw" class="block text-xs font-medium text-text mb-1">PR / Latihan Lanjutan (Opsional)</label>
                        <input id="quick-hw" type="text" wire:model="quickHomework" placeholder="Contoh: Kerjakan 5 soal latihan" class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text">
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <x-ui.button type="button" variant="outline" size="sm" wire:click="closeQuickModal">Batal</x-ui.button>
                    <x-ui.button type="submit" variant="primary" size="sm">Simpan &amp; Selesaikan</x-ui.button>
                </div>
            </form>
        </div>
    @endif

    @if ($recentStudents->isEmpty())
        <x-ui.empty-state
            icon="fa-solid fa-users"
            title="Belum ada siswa yang terhubung"
            description="Mulai dengan mendaftarkan wali murid pertama beserta data anaknya. Sistem akan mengirim tautan aktivasi akun secara otomatis."
        >
            <x-ui.button :href="route('tutor.onboard')" variant="primary">
                <i class="fa-solid fa-user-plus" aria-hidden="true"></i>
                <span>Tambahkan Wali Murid Pertama</span>
            </x-ui.button>
        </x-ui.empty-state>
    @else
        <x-ui.card title="Siswa Aktif Terbaru" icon="fa-solid fa-user-graduate" accent="brand" :flush="true">
            <x-slot:actions>
                <a href="{{ route('tutor.students-parents') }}" class="text-xs font-semibold text-brand-600 hover:text-brand-700">
                    Lihat semua &rarr;
                </a>
            </x-slot:actions>

            <div class="hidden md:block overflow-x-auto">
                <table class="sibel-table">
                    <thead>
                        <tr>
                            <th>Siswa</th>
                            <th>Jenjang / Kelas</th>
                            <th>Wali Murid</th>
                            <th>Mode</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentStudents as $student)
                            @php
                                $relation = $student->tutorRelations->first();
                                $primaryParent = $student->parents->first();
                            @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('tutor.students.show', $student) }}" class="font-semibold text-brand-950 hover:text-brand-600">
                                        {{ $student->name }}
                                    </a>
                                </td>
                                <td class="text-muted">{{ $student->education_level->label() }} &middot; {{ $student->grade }}</td>
                                <td class="text-text">{{ $primaryParent?->name ?: '-' }}</td>
                                <td>
                                    @if ($relation)
                                        <x-ui.badge variant="brand">{{ $relation->learning_mode->shortLabel() }}</x-ui.badge>
                                    @endif
                                </td>
                                <td>
                                    @if ($relation)
                                        <x-ui.badge :variant="$relation->status->badgeVariant()">{{ $relation->status->label() }}</x-ui.badge>
                                    @endif
                                </td>
                                <td class="text-right">
                                    <x-ui.button :href="route('tutor.students.show', $student)" variant="outline" size="sm">Detail</x-ui.button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="divide-y divide-border md:hidden">
                @foreach ($recentStudents as $student)
                    <div class="flex items-center justify-between gap-3 px-4 py-3.5">
                        <div class="min-w-0">
                            <a href="{{ route('tutor.students.show', $student) }}" class="text-sm font-semibold text-text">
                                {{ $student->name }}
                            </a>
                            <p class="text-xs text-muted">{{ $student->education_level->label() }} &middot; {{ $student->grade }}</p>
                        </div>
                        <x-ui.button :href="route('tutor.students.show', $student)" variant="outline" size="sm">Detail</x-ui.button>
                    </div>
                @endforeach
            </div>
        </x-ui.card>
    @endif
</div>
