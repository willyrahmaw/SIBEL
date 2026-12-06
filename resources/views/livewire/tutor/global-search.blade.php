<div
    x-data="{
        open: false,
        openModal() {
            this.open = true;
            this.$nextTick(() => this.$refs.searchInput?.focus());
        },
        closeModal() {
            this.open = false;
        }
    }"
    @keydown.window.ctrl.k.prevent="openModal()"
    @keydown.window.meta.k.prevent="openModal()"
    @keydown.escape.window="closeModal()"
    class="relative"
>
    <button
        type="button"
        @click="openModal()"
        class="inline-flex items-center gap-2 rounded-lg border border-border bg-background px-3 py-1.5 text-xs text-muted hover:border-brand-600/40 hover:text-text cursor-pointer"
        title="Pencarian cepat (Ctrl+K)"
    >
        <i class="fa-solid fa-magnifying-glass text-[11px]" aria-hidden="true"></i>
        <span class="hidden sm:inline">Cari siswa, wali, tagihan...</span>
        <kbd class="hidden md:inline rounded border border-border bg-surface px-1.5 py-0.5 text-[10px] font-semibold text-muted">Ctrl K</kbd>
    </button>

    <div
        x-show="open"
        x-cloak
        class="fixed inset-0 z-50 flex items-start justify-center bg-brand-950/50 p-4 pt-16 sm:pt-24"
        @click.self="closeModal()"
    >
        <div class="w-full max-w-lg rounded-xl border border-border bg-surface shadow-xl overflow-hidden">
            <div class="flex items-center gap-2.5 border-b border-border px-4 py-3">
                <i class="fa-solid fa-magnifying-glass text-sm text-muted" aria-hidden="true"></i>
                <input
                    x-ref="searchInput"
                    type="text"
                    wire:model.live.debounce.250ms="query"
                    placeholder="Ketik nama siswa, wali murid, atau nomor tagihan..."
                    class="w-full bg-transparent text-sm text-text placeholder:text-muted focus:outline-none"
                >
                <button type="button" @click="closeModal()" class="rounded px-1.5 py-0.5 text-[11px] font-medium text-muted hover:bg-background cursor-pointer">
                    ESC
                </button>
            </div>

            <div class="max-h-96 overflow-y-auto p-3 space-y-4">
                @if (mb_strlen($term) < 2)
                    <div>
                        <p class="px-2 pb-1.5 text-[11px] font-bold uppercase tracking-wider text-muted">Pintasan Cepat</p>
                        <div class="grid grid-cols-2 gap-1.5 text-xs">
                            <a href="{{ route('tutor.onboard') }}" class="flex items-center gap-2 rounded-lg px-2.5 py-2 text-text hover:bg-brand-100/60">
                                <i class="fa-solid fa-user-plus text-brand-600 w-4 text-center" aria-hidden="true"></i>
                                <span>Tambah Wali &amp; Siswa</span>
                            </a>
                            <a href="{{ route('tutor.schedules', ['viewMode' => 'calendar']) }}" class="flex items-center gap-2 rounded-lg px-2.5 py-2 text-text hover:bg-brand-100/60">
                                <i class="fa-regular fa-calendar-days text-brand-600 w-4 text-center" aria-hidden="true"></i>
                                <span>Kalender Mingguan</span>
                            </a>
                            <a href="{{ route('tutor.sessions') }}" class="flex items-center gap-2 rounded-lg px-2.5 py-2 text-text hover:bg-brand-100/60">
                                <i class="fa-solid fa-chalkboard-user text-brand-600 w-4 text-center" aria-hidden="true"></i>
                                <span>Sesi Pembelajaran</span>
                            </a>
                            <a href="{{ route('tutor.invoices') }}" class="flex items-center gap-2 rounded-lg px-2.5 py-2 text-text hover:bg-brand-100/60">
                                <i class="fa-solid fa-file-invoice-dollar text-brand-600 w-4 text-center" aria-hidden="true"></i>
                                <span>Tagihan &amp; Pembayaran</span>
                            </a>
                        </div>
                    </div>
                @elseif ($students->isEmpty() && $parents->isEmpty() && $invoices->isEmpty())
                    <p class="py-8 text-center text-xs text-muted">Tidak ada hasil untuk "{{ $term }}".</p>
                @else
                    @if ($students->isNotEmpty())
                        <div>
                            <p class="px-2 pb-1 text-[11px] font-bold uppercase tracking-wider text-muted">Siswa</p>
                            <div class="space-y-0.5">
                                @foreach ($students as $student)
                                    <a href="{{ route('tutor.students.show', $student) }}" class="flex items-center justify-between rounded-lg px-2.5 py-2 text-xs hover:bg-brand-100/60">
                                        <span class="font-semibold text-text">{{ $student->name }}</span>
                                        <span class="text-muted">{{ $student->education_level->label() }} &middot; {{ $student->grade }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if ($parents->isNotEmpty())
                        <div>
                            <p class="px-2 pb-1 text-[11px] font-bold uppercase tracking-wider text-muted">Wali Murid</p>
                            <div class="space-y-0.5">
                                @foreach ($parents as $parent)
                                    <a href="{{ route('tutor.parents.show', $parent) }}" class="flex items-center justify-between rounded-lg px-2.5 py-2 text-xs hover:bg-brand-100/60">
                                        <span class="font-semibold text-text">{{ $parent->name }}</span>
                                        <span class="text-muted">{{ $parent->phone ?: $parent->email }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if ($invoices->isNotEmpty())
                        <div>
                            <p class="px-2 pb-1 text-[11px] font-bold uppercase tracking-wider text-muted">Tagihan</p>
                            <div class="space-y-0.5">
                                @foreach ($invoices as $inv)
                                    <a href="{{ route('tutor.invoices') }}" class="flex items-center justify-between rounded-lg px-2.5 py-2 text-xs hover:bg-brand-100/60">
                                        <div>
                                            <span class="font-semibold text-text">{{ $inv->invoice_number }}</span>
                                            <span class="text-muted"> — {{ $inv->student?->name }}</span>
                                        </div>
                                        <span class="font-semibold text-brand-700">Rp{{ number_format($inv->total_amount, 0, ',', '.') }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>
</div>
