<div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="text-lg font-bold text-text">Tagihan &amp; Pembayaran</h2>
            <p class="text-sm text-muted">Terbitkan tagihan dengan rincian transparan, catat cicilan/pelunasan, dan verifikasi bukti bayar wali murid.</p>
        </div>
        <x-ui.button type="button" variant="primary" wire:click="$toggle('showCreateForm')">
            <i class="fa-solid fa-file-invoice" aria-hidden="true"></i>
            <span>Buat Tagihan</span>
        </x-ui.button>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-ui.stat-card
            label="Piutang Belum Lunas"
            :value="'Rp'.number_format($unpaidTotal, 0, ',', '.')"
            hint="Sisa tagihan aktif"
            icon="fa-solid fa-file-invoice-dollar"
            variant="brand"
        />
        <x-ui.stat-card
            label="Menunggu Verifikasi"
            :value="$pendingConfirmationsCount"
            hint="Bukti bayar wali murid"
            icon="fa-solid fa-clock-rotate-left"
            variant="warning"
        />
        <x-ui.stat-card
            label="Pembayaran Diterima"
            :value="'Rp'.number_format($paidTotal, 0, ',', '.')"
            hint="Total terverifikasi"
            icon="fa-solid fa-circle-check"
            variant="success"
        />
    </div>

    {{-- Form Buat Tagihan --}}
    @if ($showCreateForm)
        <form wire:submit="createInvoice" class="rounded-xl border border-brand-500/40 bg-surface p-6 space-y-4">
            <div class="flex items-center justify-between border-b border-border pb-3">
                <h3 class="text-sm font-semibold text-text">Buat Tagihan Baru</h3>
                <button type="button" wire:click="$set('showCreateForm', false)" class="text-xs text-muted cursor-pointer">Tutup</button>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <x-ui.searchable-select
                        id="inv-student"
                        label="Siswa"
                        wire:model.live="studentId"
                        placeholder="-- Pilih Siswa --"
                        search-placeholder="Cari nama siswa..."
                        :required="true"
                        :options="$students->map(fn ($s) => ['value' => $s->id, 'label' => $s->name])->all()"
                    />
                </div>
                <div wire:key="inv-pkg-wrap-{{ $studentId ?? 'none' }}">
                    <x-ui.searchable-select
                        id="inv-pkg"
                        label="Paket Siswa (Isi Otomatis)"
                        wire:model.live="studentPackageId"
                        placeholder="Pilih paket siswa..."
                        search-placeholder="Cari paket..."
                        :options="$studentPackagesForForm->map(fn ($sp) => ['value' => $sp->id, 'label' => $sp->package_name_snapshot, 'sublabel' => 'Rp'.number_format($sp->price_snapshot, 0, ',', '.').($sp->isQuotaBased() ? ' · Sisa '.$sp->remaining_sessions.' sesi' : ' · Per Sesi')])->all()"
                    />
                </div>
                <div>
                    <label for="inv-due" class="block text-xs font-medium text-text mb-1">Jatuh Tempo <span class="text-danger">*</span></label>
                    <input id="inv-due" type="date" wire:model="dueDate" required class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text">
                </div>
                <div>
                    <label for="inv-disc" class="block text-xs font-medium text-text mb-1">Diskon (IDR)</label>
                    <input id="inv-disc" type="number" min="0" step="1" wire:model="discountAmount" class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text">
                </div>
            </div>

            <div class="space-y-2.5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-text">Rincian Item Tagihan (Snapshot)</span>
                    <x-ui.button type="button" variant="secondary" size="sm" wire:click="addItemRow">+ Tambah Item</x-ui.button>
                </div>
                @foreach ($items as $idx => $item)
                    <div wire:key="inv-item-{{ $idx }}" class="grid grid-cols-1 gap-2 sm:grid-cols-12 items-end">
                        <div class="sm:col-span-6">
                            <input type="text" wire:model="items.{{ $idx }}.description" placeholder="Contoh: Paket Matematika 8 Sesi" required class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text">
                        </div>
                        <div class="sm:col-span-2">
                            <input type="number" min="1" wire:model="items.{{ $idx }}.quantity" required class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text" placeholder="Qty">
                        </div>
                        <div class="sm:col-span-3">
                            <input type="number" min="1" step="1" wire:model="items.{{ $idx }}.unit_price" required class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-sm text-text" placeholder="Harga (IDR)">
                        </div>
                        <div class="sm:col-span-1 text-right">
                            @if (count($items) > 1)
                                <button type="button" wire:click="removeItemRow({{ $idx }})" class="text-xs text-danger hover:underline cursor-pointer">Hapus</button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <label class="inline-flex items-center gap-2 text-xs text-text cursor-pointer">
                <input type="checkbox" wire:model="issueNow" class="h-4 w-4 rounded border-border text-brand-600">
                <span>Terbitkan langsung agar dapat dilihat wali murid</span>
            </label>

            <div class="flex justify-end gap-2 pt-2">
                <x-ui.button type="button" variant="outline" size="sm" wire:click="$set('showCreateForm', false)">Batal</x-ui.button>
                <x-ui.button type="submit" variant="primary" size="sm">Simpan Tagihan</x-ui.button>
            </div>
        </form>
    @endif

    {{-- Tabs --}}
    <div class="border-b border-border flex gap-1">
        <button type="button" wire:click="setTab('invoices')" class="border-b-2 px-4 py-2.5 text-sm font-medium cursor-pointer {{ $tab === 'invoices' ? 'border-brand-600 text-brand-700' : 'border-transparent text-muted' }}">
            Daftar Tagihan
        </button>
        <button type="button" wire:click="setTab('confirmations')" class="border-b-2 px-4 py-2.5 text-sm font-medium cursor-pointer {{ $tab === 'confirmations' ? 'border-brand-600 text-brand-700' : 'border-transparent text-muted' }}">
            Konfirmasi Pembayaran
            @if ($pendingConfirmationsCount > 0)
                <span class="ml-1.5 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-warning">{{ $pendingConfirmationsCount }}</span>
            @endif
        </button>
    </div>

    @if ($tab === 'invoices')
        @if ($invoices->isEmpty())
            <x-ui.empty-state icon="fa-solid fa-file-invoice" title="Belum ada tagihan" description="Klik Buat Tagihan untuk menerbitkan tagihan pertama kepada wali murid." />
        @else
            <div class="space-y-3">
                @foreach ($invoices as $inv)
                    <div class="rounded-xl border border-border bg-surface p-5 space-y-3">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-bold text-text">{{ $inv->invoice_number }}</span>
                                    <x-ui.badge :variant="$inv->status->badgeVariant()">{{ $inv->status->label() }}</x-ui.badge>
                                </div>
                                <p class="mt-1 text-xs text-muted">
                                    Siswa: <strong class="text-text">{{ $inv->student->name }}</strong> &middot; Wali: {{ $inv->parent->name }}
                                    &middot; Jatuh tempo {{ $inv->due_date->translatedFormat('j M Y') }}
                                </p>
                                <p class="mt-1 text-sm font-semibold text-brand-800">
                                    Total: Rp{{ number_format($inv->total_amount, 0, ',', '.') }}
                                    <span class="text-xs font-normal text-muted">
                                        (Dibayar: Rp{{ number_format($inv->paid_amount, 0, ',', '.') }} &middot; Sisa: Rp{{ number_format($inv->remaining_amount, 0, ',', '.') }})
                                    </span>
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <a
                                    href="{{ route('invoices.pdf', $inv) }}"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-border bg-surface px-2.5 py-1.5 text-xs font-medium text-text hover:bg-background"
                                    title="Unduh Invoice PDF"
                                >
                                    <i class="fa-regular fa-file-pdf text-danger" aria-hidden="true"></i>
                                    <span>PDF</span>
                                </a>
                                @if ($inv->status->isPayable())
                                    @php
                                        $waInv = \App\Support\WhatsAppLink::forInvoiceReminder($inv->parent?->phone, $inv->parent?->name ?? 'Wali Murid', $inv);
                                    @endphp
                                    @if ($waInv)
                                        <a
                                            href="{{ $waInv }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex items-center gap-1.5 rounded-lg border border-success/40 bg-success/10 px-2.5 py-1.5 text-xs font-medium text-success hover:bg-success/15"
                                            title="Kirim pengingat tagihan via WhatsApp"
                                        >
                                            <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
                                            <span>Ingatkan WA</span>
                                        </a>
                                    @endif
                                @endif
                                @if ($inv->status === \App\Enums\InvoiceStatus::Draft)
                                    <x-ui.button type="button" variant="primary" size="sm" wire:click="issueDraft({{ $inv->id }})">Terbitkan</x-ui.button>
                                @endif
                                @if ($inv->status->isPayable())
                                    <x-ui.button type="button" variant="outline" size="sm" wire:click="openPaymentForm({{ $inv->id }})">Catat Pembayaran</x-ui.button>
                                @endif
                                @if ($inv->paid_amount === 0 && $inv->status !== \App\Enums\InvoiceStatus::Cancelled)
                                    <x-ui.button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        @click="window.sibelConfirm({ title: 'Batalkan Tagihan?', text: 'Tagihan {{ $inv->invoice_number }} akan diubah statusnya menjadi Dibatalkan.', confirmText: 'Ya, Batalkan' }).then(ok => { if (ok) $wire.cancelInvoice({{ $inv->id }}); })"
                                    >
                                        Batalkan
                                    </x-ui.button>
                                @endif
                            </div>
                        </div>

                        @if ($inv->gatewayTransactions->isNotEmpty())
                            @php $latestTx = $inv->gatewayTransactions->first(); @endphp
                            <div class="flex flex-wrap items-center gap-2 border-t border-border pt-2.5 text-xs">
                                <span class="text-muted">Doit.id:</span>
                                <x-ui.badge :variant="$latestTx->status->badgeVariant()">
                                    {{ $latestTx->railLabel() }} — {{ $latestTx->status->label() }}
                                </x-ui.badge>
                                @if ($latestTx->hosted_url && $latestTx->status === \App\Enums\GatewayTransactionStatus::Pending)
                                    <a href="{{ $latestTx->hosted_url }}" target="_blank" rel="noopener noreferrer" class="font-medium text-brand-600 hover:underline">
                                        Buka Tautan Bayar
                                    </a>
                                @endif
                            </div>
                        @endif

                        @if ($inv->receipts->isNotEmpty())
                            <div class="flex flex-wrap items-center gap-2 border-t border-border pt-2.5 text-xs">
                                <span class="text-muted">Kuitansi:</span>
                                @foreach ($inv->receipts as $rcp)
                                    <a href="{{ route('receipts.show', $rcp) }}" target="_blank" class="font-medium text-brand-600 hover:underline">
                                        {{ $rcp->receipt_number }} (Rp{{ number_format($rcp->amount, 0, ',', '.') }})
                                    </a>
                                    @php
                                        $rcp->setRelation('invoice', $inv);
                                        $waRcp = \App\Support\WhatsAppLink::forReceipt($inv->parent?->phone, $inv->parent?->name ?? 'Wali Murid', $rcp);
                                    @endphp
                                    @if ($waRcp)
                                        <a href="{{ $waRcp }}" target="_blank" rel="noopener noreferrer" class="text-success hover:underline" title="Kirim info kuitansi via WhatsApp">
                                            <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
                                        </a>
                                    @endif
                                @endforeach
                            </div>
                        @endif

                        @if ($payingInvoiceId === $inv->id)
                            <form wire:submit="recordPayment" class="border-t border-border pt-4 grid grid-cols-1 gap-3 sm:grid-cols-4">
                                <div>
                                    <label class="block text-xs font-medium text-text mb-1">Nominal (IDR)</label>
                                    <input type="number" min="1" max="{{ $inv->remaining_amount }}" wire:model="paymentAmount" required class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-xs text-text">
                                    @error('amount') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-text mb-1">Tanggal Bayar</label>
                                    <input type="date" wire:model="paymentDate" required class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-xs text-text">
                                </div>
                                <div>
                                    <x-ui.searchable-select
                                        id="tutor-pay-method-{{ $inv->id }}"
                                        label="Metode"
                                        wire:model="paymentMethod"
                                        placeholder="Pilih metode"
                                        search-placeholder="Cari metode..."
                                        :required="true"
                                        size="sm"
                                        :options="collect($paymentMethods)->map(fn ($m) => ['value' => $m->value, 'label' => $m->label()])->all()"
                                    />
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-text mb-1">No. Referensi</label>
                                    <input type="text" wire:model="paymentReference" placeholder="Opsional" class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-xs text-text">
                                </div>
                                <div class="sm:col-span-4 flex justify-end gap-2">
                                    <x-ui.button type="button" variant="ghost" size="sm" wire:click="$set('payingInvoiceId', null)">Batal</x-ui.button>
                                    <x-ui.button type="submit" variant="primary" size="sm">Simpan Pembayaran</x-ui.button>
                                </div>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
            <div class="pt-2">{{ $invoices->links() }}</div>
        @endif
    @else
        @if ($confirmations->isEmpty())
            <x-ui.empty-state icon="fa-solid fa-receipt" title="Belum ada konfirmasi pembayaran" description="Bukti pembayaran yang diunggah wali murid akan tampil di sini untuk diverifikasi." />
        @else
            <div class="space-y-3">
                @foreach ($confirmations as $conf)
                    <div class="rounded-xl border border-border bg-surface p-5 space-y-3">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-bold text-text">{{ $conf->invoice->invoice_number }}</span>
                                    <x-ui.badge :variant="$conf->status->badgeVariant()">{{ $conf->status->label() }}</x-ui.badge>
                                </div>
                                <p class="mt-1 text-xs text-muted">
                                    Dari: <strong class="text-text">{{ $conf->parent->name }}</strong> (Siswa: {{ $conf->invoice->student->name }})
                                    &middot; {{ $conf->payment_date->translatedFormat('j M Y') }} &middot; {{ $conf->method->label() }}
                                </p>
                                <p class="mt-1 text-sm font-bold text-brand-800">Rp{{ number_format($conf->submitted_amount, 0, ',', '.') }}</p>
                                <a href="{{ route('attachments.payment-confirmations.download', $conf) }}" class="mt-1 inline-flex items-center gap-1 text-xs font-medium text-brand-600 hover:underline">
                                    <i class="fa-solid fa-download" aria-hidden="true"></i>
                                    <span>Unduh Bukti ({{ $conf->proof_name }})</span>
                                </a>
                            </div>

                            @if ($conf->status === \App\Enums\PaymentConfirmationStatus::Pending)
                                <div class="flex items-center gap-2 shrink-0">
                                    <x-ui.button type="button" variant="primary" size="sm" wire:click="approveConfirmation({{ $conf->id }})">Setujui</x-ui.button>
                                    <x-ui.button type="button" variant="outline" size="sm" wire:click="$set('rejectingConfirmationId', {{ $conf->id }})">Tolak</x-ui.button>
                                </div>
                            @endif
                        </div>

                        @if ($rejectingConfirmationId === $conf->id)
                            <form wire:submit="submitRejectConfirmation" class="border-t border-border pt-3 flex flex-col gap-2 sm:flex-row">
                                <input type="text" wire:model="rejectionReason" placeholder="Alasan penolakan (mis. bukti kurang jelas)" required class="flex-1 rounded-lg border border-border bg-surface px-3 py-2 text-xs text-text">
                                <x-ui.button type="submit" variant="danger" size="sm">Konfirmasi Tolak</x-ui.button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
            <div class="pt-2">{{ $confirmations->links() }}</div>
        @endif
    @endif
</div>
