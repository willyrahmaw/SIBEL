<div class="space-y-6">
    <x-ui.card accent="brand">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-lg font-bold text-brand-950">Selamat datang, {{ auth()->user()->name }}</h2>
                <p class="mt-1 text-sm text-muted">
                    Pantau jadwal les, kehadiran, materi, tugas, dan perkembangan belajar anak Anda.
                </p>
            </div>
            <x-ui.badge :variant="auth()->user()->status->badgeVariant()" icon="fa-solid fa-circle-check">
                Akun {{ auth()->user()->status->label() }}
            </x-ui.badge>
        </div>

        @if ($children->count() > 1)
            <div class="mt-5 border-t border-border pt-4">
                <p class="text-xs font-medium text-muted mb-2">Pilih anak untuk melihat ringkasan terpadu:</p>
                <div class="flex flex-wrap gap-2">
                    @foreach ($children as $child)
                        <button
                            type="button"
                            wire:click="selectStudent({{ $child->id }})"
                            class="inline-flex items-center gap-2 rounded-lg border px-3.5 py-2 text-sm font-medium transition-colors cursor-pointer {{ $selectedStudent?->id === $child->id ? 'border-brand-600 bg-brand-600 text-white shadow-xs' : 'border-border bg-surface text-text hover:bg-background' }}"
                        >
                            <i class="fa-solid fa-user-graduate text-xs" aria-hidden="true"></i>
                            <span>{{ $child->name }}</span>
                            <span class="text-xs opacity-80">({{ $child->education_level->label() }})</span>
                        </button>
                    @endforeach
                </div>
            </div>
        @endif
    </x-ui.card>

    @if (! $selectedStudent)
        <x-ui.empty-state
            icon="fa-solid fa-child-reaching"
            title="Belum ada data anak yang terhubung"
            description="Setelah tutor menghubungkan data anak Anda, jadwal les terdekat, kehadiran, laporan perkembangan, dan tagihan akan tampil di sini."
        />
    @else
        {{-- Low Quota Alert (A4) --}}
        @if ($lowQuotaPackages->isNotEmpty())
            <x-ui.alert variant="warning" title="Kuota Pertemuan {{ $selectedStudent->name }} Hampir Habis">
                @foreach ($lowQuotaPackages as $lq)
                    <span class="block">
                        Paket <strong>{{ $lq->package_name_snapshot }}</strong> tersisa <strong>{{ $lq->remaining_sessions }} sesi</strong>. Hubungi tutor di menu <a href="{{ route('parent.messages') }}" class="font-semibold underline">Pesan</a> untuk perpanjangan paket.
                    </span>
                @endforeach
            </x-ui.alert>
        @endif

        {{-- Unified Per-Child KPIs (B3) --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-ui.stat-card
                label="Sisa Kuota Sesi"
                :value="$childStats['remaining_quota'].' sesi'"
                :hint="$selectedStudent->name"
                icon="fa-solid fa-ticket"
                :variant="$childStats['remaining_quota'] <= 1 ? 'warning' : 'brand'"
            />
            <x-ui.stat-card
                label="Sesi Selesai"
                :value="$childStats['completed_sessions']"
                hint="Riwayat pertemuan"
                icon="fa-solid fa-chalkboard-user"
                variant="success"
                :href="route('parent.sessions', ['anak' => $selectedStudent->id])"
                link-label="Lihat riwayat"
            />
            <x-ui.stat-card
                label="Rata-rata Nilai"
                :value="$childStats['avg_score'] !== null ? number_format($childStats['avg_score'], 1) : '-'"
                hint="Kuis & evaluasi"
                icon="fa-solid fa-chart-line"
                variant="navy"
                :href="route('parent.progress', ['anak' => $selectedStudent->id])"
                link-label="Lihat perkembangan"
            />
            <x-ui.stat-card
                label="Tagihan Belum Lunas"
                :value="'Rp'.number_format($childStats['unpaid_amount'], 0, ',', '.')"
                hint="Total sisa tagihan"
                icon="fa-solid fa-file-invoice"
                :variant="$childStats['unpaid_amount'] > 0 ? 'danger' : 'success'"
                :href="route('parent.invoices')"
                link-label="Bayar / lihat tagihan"
            />
        </div>

        {{-- Quick Navigation Shortcuts for Selected Child (B3) --}}
        <div class="flex flex-wrap items-center gap-2 rounded-xl border border-border bg-surface p-3 text-xs">
            <span class="font-semibold text-muted px-2">Akses Cepat {{ $selectedStudent->name }}:</span>
            <a href="{{ route('parent.schedules', ['anak' => $selectedStudent->id]) }}" class="rounded-lg border border-border bg-background px-3 py-1.5 font-medium text-text hover:border-brand-600/40 hover:text-brand-700">
                <i class="fa-regular fa-calendar mr-1" aria-hidden="true"></i>Jadwal
            </a>
            <a href="{{ route('parent.sessions', ['anak' => $selectedStudent->id]) }}" class="rounded-lg border border-border bg-background px-3 py-1.5 font-medium text-text hover:border-brand-600/40 hover:text-brand-700">
                <i class="fa-solid fa-chalkboard-user mr-1" aria-hidden="true"></i>Pembelajaran &amp; Reschedule
            </a>
            <a href="{{ route('parent.materials-assignments', ['anak' => $selectedStudent->id]) }}" class="rounded-lg border border-border bg-background px-3 py-1.5 font-medium text-text hover:border-brand-600/40 hover:text-brand-700">
                <i class="fa-solid fa-book-open mr-1" aria-hidden="true"></i>Materi &amp; Tugas
            </a>
            <a href="{{ route('parent.progress', ['anak' => $selectedStudent->id]) }}" class="rounded-lg border border-border bg-background px-3 py-1.5 font-medium text-text hover:border-brand-600/40 hover:text-brand-700">
                <i class="fa-solid fa-chart-line mr-1" aria-hidden="true"></i>Perkembangan
            </a>
            <a href="{{ route('parent.invoices') }}" class="rounded-lg border border-border bg-background px-3 py-1.5 font-medium text-text hover:border-brand-600/40 hover:text-brand-700">
                <i class="fa-solid fa-file-invoice mr-1" aria-hidden="true"></i>Tagihan
            </a>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            {{-- Sesi Terjadwal Mendatang --}}
            <x-ui.card title="Sesi Mendatang — {{ $selectedStudent->name }}" icon="fa-regular fa-calendar-check" accent="brand" :flush="true">
                <x-slot:actions>
                    <a href="{{ route('parent.sessions', ['anak' => $selectedStudent->id]) }}" class="text-xs font-semibold text-brand-600 hover:underline">Lihat semua &rarr;</a>
                </x-slot:actions>
                @if ($upcomingSessions->isEmpty())
                    <div class="p-6 text-center text-xs text-muted">Belum ada sesi terjadwal mendatang.</div>
                @else
                    <div class="divide-y divide-border">
                        @foreach ($upcomingSessions as $ses)
                            <div class="p-4 border-l-4 border-l-brand-600 flex items-center justify-between gap-3">
                                <div>
                                    <p class="text-xs font-bold text-brand-700">{{ $ses->session_date->translatedFormat('l, j M Y') }} &middot; {{ $ses->formattedTimeRange() }}</p>
                                    <p class="mt-0.5 text-sm font-semibold text-text">{{ $ses->topic ?: 'Sesi Les Privat' }}</p>
                                    <p class="text-xs text-muted">Tutor: {{ $ses->tutor->name }} &middot; {{ $ses->learning_mode->shortLabel() }}</p>
                                </div>
                                <x-ui.button :href="route('parent.sessions', ['anak' => $selectedStudent->id])" variant="outline" size="sm">Detail</x-ui.button>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-ui.card>

            {{-- Tagihan Menunggu Pembayaran --}}
            <x-ui.card title="Tagihan Menunggu Pembayaran" icon="fa-solid fa-file-invoice-dollar" accent="warning" :flush="true">
                <x-slot:actions>
                    <a href="{{ route('parent.invoices') }}" class="text-xs font-semibold text-brand-600 hover:underline">Semua tagihan &rarr;</a>
                </x-slot:actions>
                @if ($unpaidInvoices->isEmpty())
                    <div class="p-6 text-center text-xs text-muted">Tidak ada tagihan yang perlu dibayar untuk {{ $selectedStudent->name }}.</div>
                @else
                    <div class="divide-y divide-border">
                        @foreach ($unpaidInvoices as $inv)
                            <div class="p-4 border-l-4 {{ $inv->status === \App\Enums\InvoiceStatus::Overdue ? 'border-l-danger' : 'border-l-warning' }} flex items-center justify-between gap-3">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="text-sm font-bold text-text">{{ $inv->invoice_number }}</span>
                                        <x-ui.badge :variant="$inv->status->badgeVariant()">{{ $inv->status->label() }}</x-ui.badge>
                                    </div>
                                    <p class="text-xs text-muted mt-0.5">Jatuh tempo: {{ $inv->due_date->translatedFormat('j M Y') }}</p>
                                    <p class="text-sm font-bold text-brand-900 mt-0.5">Rp{{ number_format($inv->remaining_amount, 0, ',', '.') }}</p>
                                </div>
                                <x-ui.button :href="route('parent.invoices')" variant="primary" size="sm">Bayar</x-ui.button>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-ui.card>
        </div>

        <div class="rounded-xl border border-border bg-surface p-6 space-y-5">
            <div class="flex flex-col gap-2 border-b border-border pb-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <span class="text-xs font-medium uppercase tracking-wider text-brand-700">Profil Anak &amp; Paket Belajar</span>
                    <h3 class="mt-0.5 text-lg font-bold text-text">{{ $selectedStudent->name }}</h3>
                    <p class="text-sm text-muted">
                        {{ $selectedStudent->education_level->label() }} &middot; {{ $selectedStudent->grade }}
                        @if ($selectedStudent->school_name)
                            &middot; {{ $selectedStudent->school_name }}
                        @endif
                    </p>
                </div>
                <x-ui.button :href="route('parent.children')" variant="outline" size="sm">
                    Lihat Semua Anak
                </x-ui.button>
            </div>

            <div>
                <h4 class="text-sm font-semibold text-text mb-3">Tutor yang Mengajar</h4>
                @if ($selectedStudent->tutorRelations->isEmpty())
                    <p class="text-sm text-muted">Belum ada tutor yang terhubung.</p>
                @else
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        @foreach ($selectedStudent->tutorRelations as $rel)
                            <div class="rounded-lg border border-border bg-background/40 p-4">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <p class="text-sm font-semibold text-text">{{ $rel->tutor->name }}</p>
                                        <p class="text-xs text-muted mt-0.5">{{ $rel->subject_summary ?: 'Les Privat' }}</p>
                                    </div>
                                    <x-ui.badge :variant="$rel->status->badgeVariant()">{{ $rel->status->label() }}</x-ui.badge>
                                </div>
                                <div class="mt-3 flex flex-wrap items-center gap-3 text-xs text-muted">
                                    <span><i class="fa-solid fa-laptop-file mr-1" aria-hidden="true"></i>{{ $rel->learning_mode->shortLabel() }}</span>
                                    @if ($rel->tutor->phone)
                                        <span><i class="fa-solid fa-phone mr-1" aria-hidden="true"></i>{{ $rel->tutor->phone }}</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div>
                <h4 class="text-sm font-semibold text-text mb-3">Paket Belajar &amp; Sisa Pertemuan</h4>
                @if ($selectedStudent->studentPackages->isEmpty())
                    <p class="text-sm text-muted">Belum ada paket belajar aktif untuk anak ini.</p>
                @else
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        @foreach ($selectedStudent->studentPackages as $sp)
                            @php $isLow = $sp->isQuotaBased() && $sp->remaining_sessions <= 1; @endphp
                            <div class="rounded-lg border border-border {{ $isLow ? 'border-l-4 border-l-warning bg-warning/5' : 'bg-background/40' }} p-4">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <p class="text-sm font-semibold text-text">{{ $sp->package_name_snapshot }}</p>
                                        <p class="text-xs text-muted mt-0.5">Tutor: {{ $sp->tutor->name }}</p>
                                    </div>
                                    <x-ui.badge :variant="$sp->status->badgeVariant()">{{ $sp->status->label() }}</x-ui.badge>
                                </div>
                                <div class="mt-2.5 text-xs text-muted">
                                    @if ($sp->isQuotaBased())
                                        Sisa pertemuan: <strong class="{{ $isLow ? 'text-warning' : 'text-text' }}">{{ $sp->remaining_sessions }} / {{ $sp->session_count_snapshot }} sesi</strong>
                                    @else
                                        Skema: <strong class="text-text">Bayar per Sesi</strong>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
