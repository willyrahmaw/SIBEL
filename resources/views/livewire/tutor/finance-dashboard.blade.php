<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-lg font-bold text-brand-950">Keuangan Pribadi Tutor</h2>
            <p class="text-sm text-muted">
                Rekap pemasukan, pengeluaran operasional, piutang, dan laba bersih ({{ $fromDate->translatedFormat('j M Y') }} – {{ $toDate->translatedFormat('j M Y') }}).
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <x-ui.searchable-select
                id="fin-period"
                wire:model.live="period"
                placeholder="Pilih Periode"
                search-placeholder="Cari periode..."
                :required="true"
                size="sm"
                class="w-44"
                :options="[
                    ['value' => 'this_month', 'label' => 'Bulan Ini'],
                    ['value' => 'last_month', 'label' => 'Bulan Lalu'],
                    ['value' => 'last_3_months', 'label' => '3 Bulan Terakhir'],
                    ['value' => 'this_year', 'label' => 'Tahun Ini'],
                ]"
            />
            <a
                href="{{ route('tutor.finance.pdf', ['from' => $fromDate->toDateString(), 'to' => $toDate->toDateString()]) }}"
                class="inline-flex items-center gap-1.5 rounded-lg border border-border bg-surface px-3 py-1.5 text-xs font-medium text-text hover:bg-background"
            >
                <i class="fa-regular fa-file-pdf text-danger" aria-hidden="true"></i>
                <span>Export PDF</span>
            </a>
            <x-ui.button type="button" variant="primary" size="sm" wire:click="$set('showExpenseModal', true)">
                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                <span>Catat Pengeluaran</span>
            </x-ui.button>
        </div>
    </div>

    {{-- Ringkasan Laba/Rugi & Arus Kas --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-ui.stat-card
            label="Pemasukan"
            :value="'Rp'.number_format($summary['income'], 0, ',', '.')"
            hint="Pembayaran diterima"
            icon="fa-solid fa-arrow-trend-up"
            variant="success"
        />
        <x-ui.stat-card
            label="Pengeluaran"
            :value="'Rp'.number_format($summary['expenses'], 0, ',', '.')"
            hint="Biaya operasional"
            icon="fa-solid fa-arrow-trend-down"
            variant="danger"
        />
        <x-ui.stat-card
            label="Laba Bersih"
            :value="'Rp'.number_format($summary['net_profit'], 0, ',', '.')"
            hint="Pemasukan − pengeluaran"
            icon="fa-solid fa-wallet"
            :variant="$summary['net_profit'] >= 0 ? 'brand' : 'danger'"
        />
        <x-ui.stat-card
            label="Piutang Aktif"
            :value="'Rp'.number_format($summary['receivables'], 0, ',', '.')"
            hint="Tagihan belum lunas"
            icon="fa-solid fa-file-invoice"
            variant="warning"
            :href="route('tutor.invoices')"
            link-label="Lihat tagihan"
        />
    </div>

    {{-- Grafik Arus Kas 6 Bulan --}}
    <x-ui.card title="Arus Kas 6 Bulan Terakhir" subtitle="Perbandingan pemasukan dan pengeluaran operasional bulanan" icon="fa-solid fa-chart-column" accent="brand">
        <div
            wire:key="cashflow-chart-{{ $period }}-{{ $summary['income'] }}-{{ $summary['expenses'] }}"
            x-data="{
                chart: null,
                draw() {
                    if (!window.Chart || !this.$refs.canvas) return;
                    if (this.chart) this.chart.destroy();
                    this.chart = new window.Chart(this.$refs.canvas, {
                        type: 'bar',
                        data: {
                            labels: @js($summary['monthly_cashflow']['labels']),
                            datasets: [
                                {
                                    label: 'Pemasukan (IDR)',
                                    data: @js($summary['monthly_cashflow']['income']),
                                    backgroundColor: '#2D67B2',
                                    borderRadius: 4,
                                },
                                {
                                    label: 'Pengeluaran (IDR)',
                                    data: @js($summary['monthly_cashflow']['expenses']),
                                    backgroundColor: '#C43D3D',
                                    borderRadius: 4,
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: {
                                        callback: (val) => 'Rp' + Number(val).toLocaleString('id-ID')
                                    }
                                }
                            },
                            plugins: {
                                tooltip: {
                                    callbacks: {
                                        label: (ctx) => ctx.dataset.label + ': Rp' + Number(ctx.parsed.y).toLocaleString('id-ID')
                                    }
                                }
                            }
                        }
                    });
                },
                init() {
                    if (window.Chart) {
                        this.draw();
                    } else {
                        window.addEventListener('sibel:assets-ready', () => this.draw(), { once: true });
                    }
                }
            }"
            class="h-64"
        >
            <canvas x-ref="canvas"></canvas>
        </div>
    </x-ui.card>

    {{-- Daftar Pengeluaran & Pemasukan (Full-width & Lapang) --}}
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        <x-ui.card title="Pengeluaran Periode Ini" icon="fa-solid fa-receipt" accent="danger" :flush="true">
            @if ($recentExpenses->isEmpty())
                <div class="p-8 text-center text-xs text-muted">Belum ada pengeluaran tercatat pada periode ini.</div>
            @else
                <div class="overflow-x-auto">
                    <table class="sibel-table">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Deskripsi &amp; Kategori</th>
                                <th class="text-right">Nominal</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentExpenses as $exp)
                                <tr>
                                    <td class="whitespace-nowrap text-xs text-muted">{{ $exp->expense_date->translatedFormat('j M Y') }}</td>
                                    <td>
                                        <p class="font-medium text-text">{{ $exp->description }}</p>
                                        <div class="mt-0.5 flex items-center gap-1.5">
                                            <x-ui.badge variant="neutral">{{ $exp->category->label() }}</x-ui.badge>
                                            <span class="text-[11px] text-muted">{{ $exp->payment_method->label() }}</span>
                                        </div>
                                    </td>
                                    <td class="text-right font-bold tabular-nums text-danger whitespace-nowrap">-Rp{{ number_format($exp->amount, 0, ',', '.') }}</td>
                                    <td class="text-right">
                                        <button
                                            type="button"
                                            @click="window.sibelConfirm({ title: 'Hapus Pengeluaran?', text: 'Catatan pengeluaran ini akan dihapus permanen.', confirmText: 'Ya, Hapus' }).then(ok => { if (ok) $wire.deleteExpense({{ $exp->id }}); })"
                                            class="text-xs text-muted hover:text-danger cursor-pointer"
                                        >
                                            Hapus
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($recentExpenses->hasPages())
                    <div class="border-t border-border bg-background/40 px-4 py-3">
                        {{ $recentExpenses->links() }}
                    </div>
                @endif
            @endif
        </x-ui.card>

        <x-ui.card title="Pemasukan Terbaru Periode Ini" icon="fa-solid fa-money-bill-trend-up" accent="success" :flush="true">
            @if ($recentPayments->isEmpty())
                <div class="p-8 text-center text-xs text-muted">Belum ada pembayaran masuk pada periode ini.</div>
            @else
                <div class="overflow-x-auto p-2 md:p-0">
                    <table class="sibel-table sibel-table-stack">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Siswa / Wali Murid</th>
                                <th>Metode</th>
                                <th class="text-right">Nominal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentPayments as $pay)
                                <tr>
                                    <td data-label="Tanggal" class="whitespace-nowrap text-xs text-muted">{{ $pay->payment_date->translatedFormat('j M Y') }}</td>
                                    <td data-label="Siswa / Wali">
                                        <p class="font-medium text-text">{{ $pay->student->name }}</p>
                                        <p class="text-[11px] text-muted">{{ $pay->payment_number }} &middot; {{ $pay->parent->name }}</p>
                                    </td>
                                    <td data-label="Metode"><x-ui.badge variant="brand">{{ $pay->method->label() }}</x-ui.badge></td>
                                    <td data-label="Nominal" class="text-right font-bold tabular-nums text-success whitespace-nowrap">+Rp{{ number_format($pay->amount, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($recentPayments->hasPages())
                    <div class="border-t border-border bg-background/40 px-4 py-3">
                        {{ $recentPayments->links() }}
                    </div>
                @endif
            @endif
        </x-ui.card>
    </div>

    {{-- Modal Catat Pengeluaran Operasional --}}
    @if ($showExpenseModal)
        <div
            x-data
            @keydown.escape.window="$wire.set('showExpenseModal', false)"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="modal-expense-title"
        >
            <div
                wire:click="$set('showExpenseModal', false)"
                class="fixed inset-0 bg-brand-950/50"
                aria-hidden="true"
            ></div>

            <div class="relative z-10 w-full max-w-lg rounded-xl border border-border border-t-[3px] border-t-brand-600 bg-surface shadow-lg">
                <div class="flex items-center justify-between border-b border-border bg-background/50 px-5 py-4 rounded-t-xl">
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-7 w-7 items-center justify-center rounded-md bg-brand-100 text-brand-700 text-xs">
                            <i class="fa-solid fa-receipt" aria-hidden="true"></i>
                        </span>
                        <h3 id="modal-expense-title" class="text-sm font-bold text-brand-950">Catat Pengeluaran Operasional</h3>
                    </div>
                    <button
                        type="button"
                        wire:click="$set('showExpenseModal', false)"
                        class="rounded-lg p-1.5 text-muted hover:bg-background hover:text-text cursor-pointer"
                        aria-label="Tutup modal"
                    >
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>

                <form wire:submit="saveExpense" class="p-5 space-y-4">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="exp-date" class="block text-xs font-medium text-text mb-1">Tanggal <span class="text-danger">*</span></label>
                            <input id="exp-date" type="date" wire:model="expenseDate" required class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none">
                        </div>

                        <div>
                            <x-ui.searchable-select
                                id="exp-cat"
                                label="Kategori"
                                wire:model="expenseCategory"
                                placeholder="Pilih kategori"
                                search-placeholder="Cari kategori..."
                                :required="true"
                                :options="collect($expenseCategories)->map(fn ($cat) => ['value' => $cat->value, 'label' => $cat->label()])->all()"
                            />
                        </div>
                    </div>

                    <div>
                        <label for="exp-desc" class="block text-xs font-medium text-text mb-1">Deskripsi <span class="text-danger">*</span></label>
                        <input id="exp-desc" type="text" wire:model="expenseDescription" required placeholder="Contoh: Fotokopi modul latihan / Bensin mengajar" class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none">
                        @error('expenseDescription') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="exp-amt" class="block text-xs font-medium text-text mb-1">Nominal (IDR) <span class="text-danger">*</span></label>
                            <input id="exp-amt" type="number" min="1" step="1" wire:model="expenseAmount" required class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none">
                            @error('expenseAmount') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <x-ui.searchable-select
                                id="exp-method"
                                label="Metode"
                                wire:model="expensePaymentMethod"
                                placeholder="Pilih metode"
                                search-placeholder="Cari metode..."
                                :required="true"
                                :options="collect($paymentMethods)->map(fn ($m) => ['value' => $m->value, 'label' => $m->label()])->all()"
                            />
                        </div>
                    </div>

                    <div>
                        <label for="exp-notes" class="block text-xs font-medium text-text mb-1">Catatan (Opsional)</label>
                        <input id="exp-notes" type="text" wire:model="expenseNotes" placeholder="Keterangan tambahan jika perlu" class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text focus:border-brand-600 focus:outline-none">
                    </div>

                    <div class="flex items-center justify-end gap-2 border-t border-border pt-4">
                        <x-ui.button type="button" variant="outline" size="sm" wire:click="$set('showExpenseModal', false)">Batal</x-ui.button>
                        <x-ui.button type="submit" variant="primary" size="sm" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="saveExpense">Simpan Pengeluaran</span>
                            <span wire:loading wire:target="saveExpense">Menyimpan...</span>
                        </x-ui.button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
