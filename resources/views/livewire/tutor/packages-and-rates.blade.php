<div class="space-y-6">
    <div>
        <h2 class="text-lg font-bold text-text">Paket Belajar</h2>
        <p class="text-sm text-muted">Buat daftar paket les yang Anda tawarkan, lalu tetapkan ke siswa untuk melacak kuota sesi &amp; tagihan otomatis.</p>
    </div>

    {{-- Tabs --}}
    <div class="border-b border-border flex flex-wrap gap-1">
        @foreach ([
            'packages' => '1. Daftar Paket Belajar',
            'student-packages' => '2. Paket Siswa & Kuota',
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

    @if ($tab === 'packages')
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <form wire:submit="savePackage" class="rounded-xl border border-border bg-surface p-5 space-y-4 self-start">
                <div class="flex items-center justify-between border-b border-border pb-3">
                    <h3 class="text-sm font-semibold text-text">
                        {{ $editingPackageId ? 'Ubah Paket Belajar' : 'Buat Paket Belajar Baru' }}
                    </h3>
                    @if ($editingPackageId)
                        <button type="button" wire:click="resetPackageForm" class="text-xs text-muted hover:text-text cursor-pointer">
                            Batal
                        </button>
                    @endif
                </div>

                <div>
                    <label for="pkg-name" class="block text-xs font-medium text-text mb-1">Nama Paket <span class="text-danger">*</span></label>
                    <input id="pkg-name" type="text" wire:model="packageName" placeholder="Contoh: Paket Matematika 8 Sesi" required class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none">
                    @error('packageName') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <x-ui.searchable-select
                            id="pkg-subject"
                            label="Mata Pelajaran"
                            wire:model="packageSubjectId"
                            placeholder="Umum / Semua"
                            search-placeholder="Cari mata pelajaran..."
                            :options="$subjects->map(fn ($s) => ['value' => $s->id, 'label' => $s->name])->all()"
                        />
                    </div>
                    <div>
                        <x-ui.searchable-select
                            id="pkg-level"
                            label="Jenjang"
                            wire:model="packageEducationLevel"
                            placeholder="Semua Jenjang"
                            search-placeholder="Cari jenjang..."
                            empty-value=""
                            :options="collect($educationLevels)->map(fn ($level) => ['value' => $level->value, 'label' => $level->label()])->all()"
                        />
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <x-ui.searchable-select
                            id="pkg-mode"
                            label="Mode"
                            wire:model="packageLearningMode"
                            placeholder="Pilih mode"
                            search-placeholder="Cari mode..."
                            :required="true"
                            :options="collect($learningModes)->map(fn ($mode) => ['value' => $mode->value, 'label' => $mode->shortLabel()])->all()"
                        />
                    </div>
                    <div>
                        <x-ui.searchable-select
                            id="pkg-billing"
                            label="Tipe Tagihan"
                            wire:model.live="packageBillingType"
                            placeholder="Pilih tipe"
                            search-placeholder="Cari tipe..."
                            :required="true"
                            :options="collect($billingTypes)->map(fn ($type) => ['value' => $type->value, 'label' => $type->label()])->all()"
                        />
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    @if ($packageBillingType === 'package_quota')
                        <div>
                            <label for="pkg-sessions" class="block text-xs font-medium text-text mb-1">Jumlah Sesi <span class="text-danger">*</span></label>
                            <input id="pkg-sessions" type="number" min="1" max="100" wire:model="packageSessionCount" required class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none">
                            @error('packageSessionCount') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                        </div>
                    @endif
                    <div>
                        <label for="pkg-duration" class="block text-xs font-medium text-text mb-1">Durasi (Menit)</label>
                        <input id="pkg-duration" type="number" min="30" max="360" step="1" wire:model="packageDurationMinutes" required class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="pkg-price" class="block text-xs font-medium text-text mb-1">Harga (IDR) <span class="text-danger">*</span></label>
                        <input id="pkg-price" type="number" min="0" step="1" wire:model="packagePrice" required class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none">
                        <p class="mt-1 text-[11px] text-muted">Rp{{ number_format((int) $packagePrice, 0, ',', '.') }}</p>
                    </div>
                    <div>
                        <label for="pkg-validity" class="block text-xs font-medium text-text mb-1">Masa Berlaku (Hari)</label>
                        <input id="pkg-validity" type="number" min="1" max="365" wire:model="packageValidityDays" placeholder="Opsional" class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none">
                    </div>
                </div>

                <div>
                    <label for="pkg-desc" class="block text-xs font-medium text-text mb-1">Keterangan</label>
                    <textarea id="pkg-desc" rows="2" wire:model="packageDescription" class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none"></textarea>
                </div>

                <x-ui.button type="submit" variant="primary" class="w-full" wire:loading.attr="disabled">
                    {{ $editingPackageId ? 'Simpan Perubahan' : 'Simpan Paket' }}
                </x-ui.button>
            </form>

            <div class="lg:col-span-2 space-y-3">
                @if ($packages->isEmpty())
                    <x-ui.empty-state
                        icon="fa-solid fa-box-open"
                        title="Belum ada paket belajar"
                        description="Buat paket kuota pertemuan atau tarif per sesi untuk memudahkan pemberian paket dan penagihan kepada wali murid."
                    />
                @else
                    @foreach ($packages as $pkg)
                        <div class="rounded-xl border border-border bg-surface p-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h4 class="text-sm font-bold text-text">{{ $pkg->name }}</h4>
                                    <x-ui.badge :variant="$pkg->is_active ? 'success' : 'neutral'">
                                        {{ $pkg->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </x-ui.badge>
                                    <x-ui.badge variant="brand">{{ $pkg->learning_mode->shortLabel() }}</x-ui.badge>
                                </div>
                                <p class="text-xs text-muted">
                                    {{ $pkg->billing_type->label() }}
                                    @if ($pkg->session_count)
                                        &middot; {{ $pkg->session_count }} sesi
                                    @endif
                                    &middot; {{ $pkg->duration_minutes }} menit/sesi
                                    @if ($pkg->education_level)
                                        &middot; {{ $pkg->education_level->label() }}
                                    @endif
                                    @if ($pkg->subject)
                                        &middot; {{ $pkg->subject->name }}
                                    @endif
                                </p>
                                <p class="text-base font-bold text-brand-800">Rp{{ number_format($pkg->price, 0, ',', '.') }}</p>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <x-ui.button type="button" variant="outline" size="sm" wire:click="editPackage({{ $pkg->id }})">
                                    Ubah
                                </x-ui.button>
                                <x-ui.button type="button" variant="ghost" size="sm" wire:click="togglePackageActive({{ $pkg->id }})">
                                    {{ $pkg->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </x-ui.button>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>
        </div>
    @elseif ($tab === 'student-packages')
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <form wire:submit="assignPackage" class="rounded-xl border border-border bg-surface p-5 space-y-4 self-start">
                <h3 class="text-sm font-semibold text-text border-b border-border pb-3">Berikan Paket ke Siswa</h3>

                <div>
                    <x-ui.searchable-select
                        id="assign-student"
                        label="Siswa Aktif"
                        wire:model="assignStudentId"
                        placeholder="-- Pilih Siswa --"
                        search-placeholder="Cari nama siswa..."
                        :required="true"
                        :options="$activeStudents->map(fn ($s) => ['value' => $s->id, 'label' => $s->name, 'sublabel' => $s->education_level->label().' · '.$s->grade])->all()"
                    />
                </div>

                <div>
                    <x-ui.searchable-select
                        id="assign-pkg"
                        label="Paket Belajar"
                        wire:model="assignPackageId"
                        placeholder="-- Pilih Paket --"
                        search-placeholder="Cari paket belajar..."
                        :required="true"
                        :options="$packages->where('is_active', true)->map(fn ($p) => ['value' => $p->id, 'label' => $p->name, 'sublabel' => 'Rp'.number_format($p->price, 0, ',', '.')])->values()->all()"
                    />
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="assign-start" class="block text-xs font-medium text-text mb-1">Tanggal Mulai</label>
                        <input id="assign-start" type="date" wire:model="assignStartsAt" required class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none">
                    </div>
                    @if ($assignAutoInvoice)
                        <div>
                            <label for="assign-due" class="block text-xs font-medium text-text mb-1">Jatuh Tempo Tagihan</label>
                            <input id="assign-due" type="date" wire:model="assignDueDate" class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none">
                        </div>
                    @endif
                </div>

                <label class="flex items-start gap-2 rounded-lg border border-border bg-background/50 p-3 text-xs text-text cursor-pointer">
                    <input type="checkbox" wire:model.live="assignAutoInvoice" class="mt-0.5 h-4 w-4 rounded border-border text-brand-600">
                    <span>
                        <strong class="block">Terbitkan tagihan otomatis</strong>
                        <span class="text-muted">Untuk paket kuota, tagihan langsung dibuat di menu Tagihan &amp; Pembayaran agar wali murid bisa langsung bayar.</span>
                    </span>
                </label>

                <div>
                    <label for="assign-notes" class="block text-xs font-medium text-text mb-1">Catatan (Opsional)</label>
                    <input id="assign-notes" type="text" wire:model="assignNotes" class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none">
                </div>

                <x-ui.button type="submit" variant="primary" class="w-full">Tetapkan Paket</x-ui.button>
            </form>

            <div class="lg:col-span-2 space-y-4">
                @if ($studentPackages->isEmpty())
                    <x-ui.empty-state
                        icon="fa-solid fa-ticket"
                        title="Belum ada paket siswa"
                        description="Tetapkan paket belajar ke siswa aktif untuk melacak sisa kuota sesi secara otomatis melalui ledger."
                    />
                @else
                    <div class="rounded-xl border border-border bg-surface divide-y divide-border">
                        @foreach ($studentPackages as $sp)
                            @php
                                $isLowQuota = $sp->isQuotaBased() && $sp->remaining_sessions <= 1;
                            @endphp
                            <div class="p-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between {{ $isLowQuota ? 'border-l-4 border-l-warning bg-warning/5' : '' }}">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm font-semibold text-text">{{ $sp->student->name }}</span>
                                        <x-ui.badge :variant="$sp->status->badgeVariant()">{{ $sp->status->label() }}</x-ui.badge>
                                        @if ($isLowQuota)
                                            <x-ui.badge variant="warning" icon="fa-solid fa-triangle-exclamation">
                                                {{ $sp->remaining_sessions === 0 ? 'Kuota Habis' : 'Kuota Hampir Habis' }}
                                            </x-ui.badge>
                                        @endif
                                    </div>
                                    <p class="mt-0.5 text-xs text-muted">
                                        {{ $sp->package_name_snapshot }} &middot; Rp{{ number_format($sp->price_snapshot, 0, ',', '.') }}
                                        @if ($sp->isQuotaBased())
                                            &middot; Sisa Kuota: <strong class="{{ $isLowQuota ? 'text-warning' : 'text-text' }}">{{ $sp->remaining_sessions }} / {{ $sp->session_count_snapshot }} sesi</strong>
                                        @else
                                            &middot; Bayar per Sesi
                                        @endif
                                    </p>
                                    <p class="mt-0.5 text-[11px] text-muted">
                                        Mulai {{ $sp->starts_at->translatedFormat('j M Y') }}
                                        @if ($sp->expires_at)
                                            &middot; Berlaku s.d. {{ $sp->expires_at->translatedFormat('j M Y') }}
                                        @endif
                                    </p>
                                </div>
                                <div class="flex flex-wrap items-center gap-2 shrink-0">
                                    @if ($isLowQuota)
                                        <x-ui.button
                                            type="button"
                                            variant="primary"
                                            size="sm"
                                            @click="window.sibelConfirm({ title: 'Perpanjang Paket {{ $sp->student->name }}?', text: 'Paket {{ $sp->package_name_snapshot }} akan disalin ulang dan tagihan baru akan diterbitkan otomatis.', confirmText: 'Ya, Perpanjang', icon: 'question', danger: false }).then(ok => { if (ok) $wire.renewPackage({{ $sp->id }}); })"
                                        >
                                            <i class="fa-solid fa-rotate" aria-hidden="true"></i>
                                            <span>Perpanjang Paket</span>
                                        </x-ui.button>
                                    @endif
                                    @if ($sp->isQuotaBased())
                                        <x-ui.button type="button" variant="outline" size="sm" wire:click="selectStudentPackage({{ $sp->id }})">
                                            Ledger Kuota
                                        </x-ui.button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="pt-2">{{ $studentPackages->links() }}</div>
                @endif

                @if ($selectedStudentPackage)
                    <div class="rounded-xl border border-brand-500/40 bg-surface p-5 space-y-4">
                        <div class="flex items-center justify-between border-b border-border pb-3">
                            <div>
                                <h4 class="text-sm font-bold text-text">
                                    Ledger Kuota — {{ $selectedStudentPackage->student->name }}
                                </h4>
                                <p class="text-xs text-muted">
                                    {{ $selectedStudentPackage->package_name_snapshot }} &middot; Saldo saat ini: <strong>{{ $selectedStudentPackage->remaining_sessions }} sesi</strong>
                                </p>
                            </div>
                            <button type="button" wire:click="$set('selectedStudentPackageId', null)" class="text-xs text-muted hover:text-text cursor-pointer">
                                Tutup
                            </button>
                        </div>

                        <form wire:submit="submitQuotaAdjustment" class="grid grid-cols-1 gap-3 sm:grid-cols-4 items-end">
                            <div>
                                <label for="adj-delta" class="block text-xs font-medium text-text mb-1">Perubahan (+/-)</label>
                                <input id="adj-delta" type="number" wire:model="adjustDelta" required class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none">
                                @error('adjustDelta') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                            </div>
                            <div class="sm:col-span-2">
                                <label for="adj-reason" class="block text-xs font-medium text-text mb-1">Alasan Penyesuaian <span class="text-danger">*</span></label>
                                <input id="adj-reason" type="text" wire:model="adjustReason" placeholder="Contoh: Bonus 1 sesi / Koreksi" required class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none">
                                @error('adjustReason') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                            </div>
                            <x-ui.button type="submit" variant="primary" size="md">Catat</x-ui.button>
                        </form>

                        <div class="divide-y divide-border border-t border-border pt-2 text-xs">
                            @foreach ($selectedStudentPackage->quotaLedger as $entry)
                                <div class="flex items-center justify-between py-2.5">
                                    <div>
                                        <span class="font-semibold text-text">{{ $entry->entry_type->label() }}</span>
                                        <span class="text-muted"> — {{ $entry->reason ?: '-' }}</span>
                                        <p class="text-[11px] text-muted">{{ $entry->created_at->translatedFormat('j M Y H:i') }}</p>
                                    </div>
                                    <div class="text-right">
                                        <span class="font-bold {{ $entry->delta > 0 ? 'text-success' : 'text-danger' }}">
                                            {{ $entry->delta > 0 ? '+'.$entry->delta : $entry->delta }}
                                        </span>
                                        <p class="text-[11px] text-muted">Saldo: {{ $entry->balance_after }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
