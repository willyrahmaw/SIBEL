<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-lg font-bold text-text">Jadwal Les</h2>
            <p class="text-sm text-muted">Atur jadwal satu kali atau berulang. Sistem otomatis mendeteksi bentrok jadwal tutor dan siswa.</p>
        </div>
        <x-ui.button type="button" variant="primary" wire:click="$toggle('showCreateForm')">
            <i class="fa-solid fa-calendar-plus" aria-hidden="true"></i>
            <span>Buat Jadwal Les</span>
        </x-ui.button>
    </div>

    {{-- Form Buat Jadwal --}}
    @if ($showCreateForm)
        <form wire:submit="createSchedule" class="rounded-xl border border-brand-500/40 bg-surface p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-border pb-3">
                <h3 class="text-sm font-semibold text-text">Buat Jadwal Les Baru</h3>
                <button type="button" wire:click="$set('showCreateForm', false)" class="text-xs text-muted hover:text-text cursor-pointer">Tutup</button>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <x-ui.searchable-select
                        id="sch-student"
                        label="Siswa Aktif"
                        wire:model.live="studentId"
                        placeholder="-- Pilih Siswa --"
                        search-placeholder="Cari nama siswa..."
                        :required="true"
                        :options="$activeStudents->map(fn ($s) => ['value' => $s->id, 'label' => $s->name, 'sublabel' => $s->education_level->label().' · '.$s->grade])->all()"
                    />
                </div>

                <div>
                    <label for="sch-title" class="block text-xs font-medium text-text mb-1">Judul / Keterangan Jadwal <span class="text-danger">*</span></label>
                    <input id="sch-title" type="text" wire:model="title" placeholder="Contoh: Les Matematika Rutin" required class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none">
                    @error('title') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div>
                    <x-ui.searchable-select
                        id="sch-subject"
                        label="Mata Pelajaran"
                        wire:model="subjectId"
                        placeholder="Opsional"
                        search-placeholder="Cari mata pelajaran..."
                        :options="$subjects->map(fn ($sub) => ['value' => $sub->id, 'label' => $sub->name])->all()"
                    />
                </div>

                <div>
                    <x-ui.searchable-select
                        id="sch-type"
                        label="Tipe Jadwal"
                        wire:model.live="scheduleType"
                        placeholder="Pilih tipe"
                        search-placeholder="Cari tipe..."
                        :required="true"
                        :options="collect($scheduleTypes)->map(fn ($t) => ['value' => $t->value, 'label' => $t->label()])->all()"
                    />
                </div>

                <div>
                    <x-ui.searchable-select
                        id="sch-mode"
                        label="Mode Pembelajaran"
                        wire:model="learningMode"
                        placeholder="Pilih mode"
                        search-placeholder="Cari mode..."
                        :required="true"
                        :options="[
                            ['value' => 'offline', 'label' => 'Offline (Tatap Muka)'],
                            ['value' => 'online', 'label' => 'Online (Daring)'],
                        ]"
                    />
                </div>

                <div wire:key="sch-pkg-wrap-{{ $studentId ?? 'none' }}">
                    <x-ui.searchable-select
                        id="sch-pkg"
                        label="Paket Siswa (Opsional)"
                        wire:model="studentPackageId"
                        placeholder="Tidak dihubungkan"
                        search-placeholder="Cari paket siswa..."
                        :options="$studentPackagesForForm->map(fn ($sp) => ['value' => $sp->id, 'label' => $sp->package_name_snapshot, 'sublabel' => 'Sisa: '.$sp->remaining_sessions.' sesi'])->all()"
                    />
                </div>

                @if ($scheduleType === 'one_time')
                    <div>
                        <label for="sch-date" class="block text-xs font-medium text-text mb-1">Tanggal Les <span class="text-danger">*</span></label>
                        <input id="sch-date" type="date" wire:model="scheduledDate" required class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none">
                        @error('scheduled_date') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>
                @else
                    <div class="sm:col-span-2 lg:col-span-3">
                        <span class="block text-xs font-medium text-text mb-1.5">
                            Pilih Hari Setiap Pekan (bisa lebih dari 1 hari, mis. Senin &amp; Kamis) <span class="text-danger">*</span>
                        </span>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($dayLabels as $num => $name)
                                <label class="inline-flex items-center gap-2 rounded-lg border border-border bg-surface px-3 py-2 text-xs font-medium text-text cursor-pointer hover:bg-background has-[:checked]:border-brand-600 has-[:checked]:bg-brand-100/70 has-[:checked]:text-brand-800">
                                    <input
                                        type="checkbox"
                                        value="{{ $num }}"
                                        wire:model="daysOfWeek"
                                        class="h-3.5 w-3.5 rounded border-border text-brand-600 focus:ring-brand-500"
                                    >
                                    <span>{{ $name }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('daysOfWeek') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="sch-from" class="block text-xs font-medium text-text mb-1">Berlaku Mulai <span class="text-danger">*</span></label>
                        <input id="sch-from" type="date" wire:model="effectiveFrom" required class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none">
                    </div>
                    <div>
                        <label for="sch-until" class="block text-xs font-medium text-text mb-1">Berlaku Sampai <span class="text-danger">*</span></label>
                        <input id="sch-until" type="date" wire:model="effectiveUntil" required class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none">
                        @error('effective_until') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>
                @endif

                <div>
                    <label for="sch-start" class="block text-xs font-medium text-text mb-1">Jam Mulai <span class="text-danger">*</span></label>
                    <input id="sch-start" type="time" wire:model="startTime" required class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none">
                    @error('start_time') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="sch-end" class="block text-xs font-medium text-text mb-1">Jam Selesai <span class="text-danger">*</span></label>
                    <input id="sch-end" type="time" wire:model="endTime" required class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none">
                    @error('end_time') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2 lg:col-span-3">
                    <label for="sch-loc" class="block text-xs font-medium text-text mb-1">Lokasi (Offline) atau Tautan Meeting (Online)</label>
                    <input id="sch-loc" type="text" wire:model="locationOrLink" placeholder="Alamat rumah siswa atau link Zoom / Google Meet" class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none">
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <x-ui.button type="button" variant="outline" size="sm" wire:click="$set('showCreateForm', false)">Batal</x-ui.button>
                <x-ui.button type="submit" variant="primary" size="sm">Simpan Jadwal</x-ui.button>
            </div>
        </form>
    @endif

    {{-- Controls --}}
    <div class="rounded-xl border border-border bg-surface p-4 flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex rounded-lg bg-background p-1 border border-border">
            <button type="button" wire:click="$set('viewMode', 'week')" class="rounded-md px-3 py-1.5 text-xs font-medium cursor-pointer {{ $viewMode === 'week' ? 'bg-surface text-brand-700 shadow-xs' : 'text-muted' }}">
                Agenda Mingguan
            </button>
            <button type="button" wire:click="$set('viewMode', 'calendar')" class="rounded-md px-3 py-1.5 text-xs font-medium cursor-pointer {{ $viewMode === 'calendar' ? 'bg-surface text-brand-700 shadow-xs' : 'text-muted' }}">
                <i class="fa-regular fa-calendar-days mr-1" aria-hidden="true"></i>Kalender Mingguan
            </button>
            <button type="button" wire:click="$set('viewMode', 'list')" class="rounded-md px-3 py-1.5 text-xs font-medium cursor-pointer {{ $viewMode === 'list' ? 'bg-surface text-brand-700 shadow-xs' : 'text-muted' }}">
                Daftar Jadwal
            </button>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <x-ui.searchable-select
                id="sch-filter-student"
                wire:model.live="filterStudentId"
                placeholder="Semua Siswa"
                search-placeholder="Cari siswa..."
                empty-value=""
                size="sm"
                class="w-48"
                :options="$activeStudents->map(fn ($s) => ['value' => $s->id, 'label' => $s->name])->all()"
            />
            <x-ui.searchable-select
                id="sch-filter-status"
                wire:model.live="filterStatus"
                placeholder="Semua Status"
                search-placeholder="Cari status..."
                empty-value=""
                size="sm"
                class="w-40"
                :options="collect($scheduleStatuses)->map(fn ($st) => ['value' => $st->value, 'label' => $st->label()])->all()"
            />
        </div>
    </div>

    @if ($viewMode === 'week')
        <div class="rounded-xl border border-border bg-surface p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-border pb-3">
                <h3 class="text-sm font-bold text-text">
                    Pekan {{ $weekStartDate->translatedFormat('j M') }} – {{ $weekEndDate->translatedFormat('j M Y') }}
                </h3>
                <div class="flex items-center gap-1.5">
                    <x-ui.button type="button" variant="outline" size="sm" wire:click="previousWeek">
                        <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
                    </x-ui.button>
                    <x-ui.button type="button" variant="outline" size="sm" wire:click="currentWeek">Pekan Ini</x-ui.button>
                    <x-ui.button type="button" variant="outline" size="sm" wire:click="nextWeek">
                        <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                    </x-ui.button>
                </div>
            </div>

            @if ($weeklyOccurrences->isEmpty())
                <x-ui.empty-state
                    icon="fa-regular fa-calendar"
                    title="Belum ada jadwal di pekan ini"
                    description="Buat jadwal baru atau geser pekan untuk melihat jadwal lainnya."
                    class="border-0 py-8"
                />
            @else
                <div class="divide-y divide-border">
                    @foreach ($weeklyOccurrences as $occ)
                        @php
                            $sch = $occ['schedule'];
                            $primaryParent = $sch->student->parents->first();
                            $waReminder = $primaryParent
                                ? \App\Support\WhatsAppLink::forScheduleReminder($primaryParent->phone, $primaryParent->name, $sch)
                                : null;
                        @endphp
                        <div class="py-3.5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-xs font-semibold text-brand-700">
                                        {{ $occ['date']->translatedFormat('l, j M Y') }} &middot; {{ $sch->formattedTimeRange() }}
                                    </span>
                                    <x-ui.badge variant="brand">{{ $sch->learning_mode->shortLabel() }}</x-ui.badge>
                                </div>
                                <p class="mt-1 text-sm font-semibold text-text">
                                    {{ $sch->student->name }} — {{ $sch->title }}
                                </p>
                                @if ($sch->location_or_link)
                                    <p class="text-xs text-muted">{{ $sch->location_or_link }}</p>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                @if ($waReminder)
                                    <a
                                        href="{{ $waReminder }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        title="Kirim pengingat jadwal via WhatsApp"
                                        class="inline-flex items-center gap-1.5 rounded-lg border border-success/40 bg-success/10 px-2.5 py-1.5 text-xs font-medium text-success hover:bg-success/15"
                                    >
                                        <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
                                        <span>WA</span>
                                    </a>
                                @endif
                                <x-ui.button
                                    type="button"
                                    variant="primary"
                                    size="sm"
                                    wire:click="createSessionFromOccurrence({{ $sch->id }}, '{{ $occ['date']->toDateString() }}')"
                                >
                                    Catat Sesi
                                </x-ui.button>
                                <x-ui.button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    @click="window.sibelConfirm({ title: 'Batalkan Pertemuan Tanggal Ini?', text: 'Jadwal hanya dibatalkan khusus untuk tanggal {{ $occ['date']->translatedFormat('j M Y') }}.', confirmText: 'Ya, Batalkan' }).then(ok => { if (ok) $wire.cancelOccurrence({{ $sch->id }}, '{{ $occ['date']->toDateString() }}'); })"
                                >
                                    Batalkan Tanggal Ini
                                </x-ui.button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @elseif ($viewMode === 'calendar')
        <div class="rounded-xl border border-border bg-surface p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-border pb-3">
                <div>
                    <h3 class="text-sm font-bold text-text">
                        Kalender Mingguan: {{ $weekStartDate->translatedFormat('j M') }} – {{ $weekEndDate->translatedFormat('j M Y') }}
                    </h3>
                    <p class="text-xs text-muted">Pantau slot kosong dan kepadatan jadwal harian Anda dalam satu tampilan pekan.</p>
                </div>
                <div class="flex items-center gap-1.5">
                    <x-ui.button type="button" variant="outline" size="sm" wire:click="previousWeek">
                        <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
                    </x-ui.button>
                    <x-ui.button type="button" variant="outline" size="sm" wire:click="currentWeek">Pekan Ini</x-ui.button>
                    <x-ui.button type="button" variant="outline" size="sm" wire:click="nextWeek">
                        <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                    </x-ui.button>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-7">
                @foreach ($weekDays as $dayCol)
                    <div class="rounded-xl border {{ $dayCol['is_today'] ? 'border-brand-600 bg-brand-100/20' : 'border-border bg-background/40' }} flex flex-col min-h-[210px]">
                        <div class="px-3 py-2 border-b {{ $dayCol['is_today'] ? 'border-brand-600/30 bg-brand-600 text-white' : 'border-border bg-surface text-text' }} rounded-t-xl">
                            <p class="text-[11px] font-bold uppercase tracking-wide">{{ $dayCol['date']->translatedFormat('D') }}</p>
                            <p class="text-sm font-bold leading-tight">{{ $dayCol['date']->translatedFormat('j M') }}</p>
                        </div>
                        <div class="p-2 space-y-2 flex-1">
                            @forelse ($dayCol['items'] as $occ)
                                @php $sch = $occ['schedule']; @endphp
                                <div class="rounded-lg border border-border border-l-4 border-l-brand-600 bg-surface p-2.5 text-xs space-y-1 shadow-2xs">
                                    <div class="flex items-center justify-between gap-1">
                                        <span class="font-bold text-brand-700">{{ $sch->formattedTimeRange() }}</span>
                                        <span class="rounded bg-brand-100 px-1.5 py-0.5 text-[10px] font-semibold text-brand-800">{{ $sch->learning_mode->shortLabel() }}</span>
                                    </div>
                                    <p class="font-semibold text-text truncate" title="{{ $sch->student->name }}">{{ $sch->student->name }}</p>
                                    <p class="text-[11px] text-muted truncate" title="{{ $sch->title }}">{{ $sch->title }}</p>
                                    <div class="pt-1 flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            wire:click="createSessionFromOccurrence({{ $sch->id }}, '{{ $occ['date']->toDateString() }}')"
                                            class="rounded bg-brand-600 px-2 py-1 text-[10px] font-semibold text-white hover:bg-brand-700 cursor-pointer"
                                        >
                                            Catat Sesi
                                        </button>
                                        @php
                                            $p = $sch->student->parents->first();
                                            $waCal = $p ? \App\Support\WhatsAppLink::forScheduleReminder($p->phone, $p->name, $sch) : null;
                                        @endphp
                                        @if ($waCal)
                                            <a href="{{ $waCal }}" target="_blank" rel="noopener noreferrer" title="Ingatkan via WA" class="rounded border border-success/40 bg-success/10 px-1.5 py-1 text-[10px] font-semibold text-success hover:bg-success/15">
                                                <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <p class="py-6 text-center text-[11px] text-muted/70">Slot kosong</p>
                            @endforelse
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @else
        @if ($schedules->isEmpty())
            <x-ui.empty-state
                icon="fa-regular fa-calendar-xmark"
                title="Belum ada daftar jadwal"
                description="Klik Buat Jadwal Les di atas untuk menambahkan jadwal baru."
            />
        @else
            <div class="rounded-xl border border-border bg-surface divide-y divide-border">
                @foreach ($schedules as $sch)
                    <div class="p-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-sm font-semibold text-text">{{ $sch->student->name }} — {{ $sch->title }}</span>
                                <x-ui.badge :variant="$sch->status->badgeVariant()">{{ $sch->status->label() }}</x-ui.badge>
                                <x-ui.badge variant="brand">{{ $sch->learning_mode->shortLabel() }}</x-ui.badge>
                            </div>
                            <p class="mt-1 text-xs text-muted">
                                {{ $sch->schedule_type->label() }} &middot; {{ $sch->dayLabel() }}, {{ $sch->formattedTimeRange() }}
                                &middot; Berlaku {{ $sch->effective_from->translatedFormat('j M Y') }} s.d. {{ $sch->effective_until->translatedFormat('j M Y') }}
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            @if ($sch->status === \App\Enums\ScheduleStatus::Active)
                                <x-ui.button type="button" variant="outline" size="sm" wire:click="updateScheduleStatus({{ $sch->id }}, 'paused')">Jeda</x-ui.button>
                                <x-ui.button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    @click="window.sibelConfirm({ title: 'Batalkan Jadwal?', text: 'Jadwal ini akan dinonaktifkan/dibatalkan secara keseluruhan.', confirmText: 'Ya, Batalkan' }).then(ok => { if (ok) $wire.updateScheduleStatus({{ $sch->id }}, 'cancelled'); })"
                                >
                                    Batalkan
                                </x-ui.button>
                            @elseif ($sch->status === \App\Enums\ScheduleStatus::Paused)
                                <x-ui.button type="button" variant="outline" size="sm" wire:click="updateScheduleStatus({{ $sch->id }}, 'active')">Aktifkan</x-ui.button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    @endif
</div>
