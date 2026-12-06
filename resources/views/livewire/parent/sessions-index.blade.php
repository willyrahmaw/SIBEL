<div class="space-y-6">
    <div>
        <h2 class="text-lg font-bold text-text">Riwayat Pembelajaran</h2>
        <p class="text-sm text-muted">Pantau kehadiran, materi yang dibahas, catatan tutor, atau ajukan reschedule/izin untuk sesi mendatang.</p>
    </div>

    @if ($children->count() > 1)
        <div class="flex flex-wrap gap-2">
            @foreach ($children as $child)
                <button
                    type="button"
                    wire:click="selectStudent({{ $child->id }})"
                    class="inline-flex items-center gap-2 rounded-lg border px-3.5 py-2 text-sm font-medium cursor-pointer {{ $selectedStudent?->id === $child->id ? 'border-brand-600 bg-brand-100 text-brand-800' : 'border-border bg-surface text-text hover:bg-background' }}"
                >
                    <span>{{ $child->name }}</span>
                </button>
            @endforeach
        </div>
    @endif

    @if (! $selectedStudent || ! $sessions || $sessions->isEmpty())
        <x-ui.empty-state
            icon="fa-solid fa-book-open"
            title="Belum ada riwayat pertemuan"
            description="Catatan pertemuan dan kehadiran akan muncul setelah tutor mencatat sesi belajar."
        />
    @else
        <div class="space-y-3">
            @foreach ($sessions as $ses)
                @php
                    $latestRequest = $ses->rescheduleRequests->first();
                    $hasPendingRequest = $latestRequest && $latestRequest->status === \App\Enums\RescheduleRequestStatus::Pending;
                    $statusBorder = match ($ses->status) {
                        \App\Enums\SessionStatus::Completed => 'border-l-success',
                        \App\Enums\SessionStatus::Scheduled => 'border-l-brand-600',
                        \App\Enums\SessionStatus::Cancelled => 'border-l-danger',
                        default => 'border-l-warning',
                    };
                @endphp
                <div class="rounded-xl border border-border border-l-4 {{ $statusBorder }} bg-surface p-5 space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-sm font-bold text-text">{{ $ses->session_date->translatedFormat('l, j F Y') }}</span>
                            <span class="text-xs text-muted">{{ $ses->formattedTimeRange() }}</span>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5">
                            @if ($ses->attendance)
                                <x-ui.badge :variant="$ses->attendance->status->badgeVariant()">{{ $ses->attendance->status->label() }}</x-ui.badge>
                            @endif
                            <x-ui.badge :variant="$ses->status->badgeVariant()">{{ $ses->status->label() }}</x-ui.badge>
                            @if ($ses->status === \App\Enums\SessionStatus::Scheduled && ! $hasPendingRequest)
                                <x-ui.button type="button" variant="outline" size="sm" wire:click="openRescheduleForm({{ $ses->id }})">
                                    <i class="fa-regular fa-calendar-xmark" aria-hidden="true"></i>
                                    <span>Ajukan Reschedule / Izin</span>
                                </x-ui.button>
                            @endif
                        </div>
                    </div>

                    <p class="text-xs text-muted">Tutor: <span class="font-medium text-text">{{ $ses->tutor->name }}</span> &middot; Mode {{ $ses->learning_mode->shortLabel() }}</p>

                    @if ($ses->topic)
                        <p class="text-sm font-semibold text-text pt-1">Materi: {{ $ses->topic }}</p>
                    @endif

                    @if ($ses->summary)
                        <p class="text-sm text-muted">{{ $ses->summary }}</p>
                    @endif

                    @if ($ses->homework_notes)
                        <div class="mt-2 rounded-lg border border-border bg-background/60 px-3.5 py-2.5 text-xs">
                            <span class="font-semibold text-text">Tugas Lanjutan:</span>
                            <span class="text-muted">{{ $ses->homework_notes }}</span>
                        </div>
                    @endif

                    @if ($latestRequest)
                        <div class="rounded-lg border border-border bg-background/60 p-3 text-xs space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-semibold text-text">{{ $latestRequest->request_type->label() }}</span>
                                <x-ui.badge :variant="$latestRequest->status->badgeVariant()">{{ $latestRequest->status->label() }}</x-ui.badge>
                                @if ($latestRequest->proposed_date)
                                    <span class="text-muted">Usulan: {{ $latestRequest->proposed_date->translatedFormat('j M Y') }} ({{ $latestRequest->formattedProposedTime() }})</span>
                                @endif
                            </div>
                            <p class="text-muted">Alasan: {{ $latestRequest->reason }}</p>
                            @if ($latestRequest->tutor_response_notes)
                                <p class="text-brand-700 font-medium">Catatan Tutor: {{ $latestRequest->tutor_response_notes }}</p>
                            @endif
                        </div>
                    @endif

                    @if ($reschedulingSessionId === $ses->id)
                        <form wire:submit="submitRescheduleRequest" class="mt-3 rounded-xl border border-brand-600/40 bg-brand-100/20 p-4 space-y-3">
                            <div class="flex items-center justify-between">
                                <h4 class="text-xs font-bold text-text">Form Pengajuan Reschedule / Izin</h4>
                                <button type="button" wire:click="$set('reschedulingSessionId', null)" class="text-xs text-muted hover:text-text cursor-pointer">Tutup</button>
                            </div>
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div class="sm:col-span-2">
                                    <x-ui.searchable-select
                                        id="resch-type-{{ $ses->id }}"
                                        label="Jenis Pengajuan"
                                        wire:model.live="requestType"
                                        placeholder="Pilih jenis pengajuan"
                                        :required="true"
                                        :options="collect($requestTypes)->map(fn ($t) => ['value' => $t->value, 'label' => $t->label()])->all()"
                                    />
                                </div>
                                @if ($requestType === 'reschedule')
                                    <div>
                                        <label class="block text-xs font-medium text-text mb-1">Tanggal Usulan <span class="text-danger">*</span></label>
                                        <input type="date" wire:model="proposedDate" required class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-xs text-text">
                                        @error('proposedDate') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                                    </div>
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <label class="block text-xs font-medium text-text mb-1">Mulai</label>
                                            <input type="time" wire:model="proposedStartTime" required class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-xs text-text">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-text mb-1">Selesai</label>
                                            <input type="time" wire:model="proposedEndTime" required class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-xs text-text">
                                        </div>
                                    </div>
                                @endif
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-medium text-text mb-1">Alasan <span class="text-danger">*</span></label>
                                    <textarea rows="2" wire:model="reason" required placeholder="Contoh: Anak ada kegiatan ekstrakurikuler di sekolah..." class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-xs text-text"></textarea>
                                    @error('reason') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                                </div>
                            </div>
                            <div class="flex justify-end gap-2">
                                <x-ui.button type="button" variant="outline" size="sm" wire:click="$set('reschedulingSessionId', null)">Batal</x-ui.button>
                                <x-ui.button type="submit" variant="primary" size="sm">Kirim Pengajuan</x-ui.button>
                            </div>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>

        <div>{{ $sessions->links() }}</div>
    @endif
</div>
