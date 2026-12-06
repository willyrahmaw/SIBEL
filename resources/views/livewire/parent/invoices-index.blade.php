<div class="space-y-6">
    <div>
        <h2 class="text-lg font-bold text-text">Tagihan &amp; Pembayaran</h2>
        <p class="text-sm text-muted">Bayar tagihan les secara otomatis melalui Doit.id (QRIS / Virtual Account) atau unggah bukti transfer manual.</p>
    </div>

    @error('gateway')
        <x-ui.alert variant="danger">{{ $message }}</x-ui.alert>
    @enderror

    @if ($invoices->isEmpty())
        <x-ui.empty-state icon="fa-solid fa-file-invoice" title="Belum ada tagihan" description="Tagihan les yang diterbitkan oleh tutor akan tampil di halaman ini." />
    @else
        <div class="space-y-4">
            @foreach ($invoices as $inv)
                @php
                    $doitAvailable = $doitGloballyEnabled && ($inv->tutor?->tutorProfile?->doit_enabled ?? true);
                    $pendingGateway = $doitAvailable
                        ? $inv->gatewayTransactions
                            ->where('status', \App\Enums\GatewayTransactionStatus::Pending)
                            ->first(fn ($tx) => ! $tx->expires_at || $tx->expires_at->isFuture())
                        : null;
                    $invBorder = match ($inv->status) {
                        \App\Enums\InvoiceStatus::Paid => 'border-l-success',
                        \App\Enums\InvoiceStatus::Overdue => 'border-l-danger',
                        \App\Enums\InvoiceStatus::Unpaid, \App\Enums\InvoiceStatus::PartiallyPaid, \App\Enums\InvoiceStatus::AwaitingVerification => 'border-l-warning',
                        default => 'border-l-border',
                    };
                @endphp
                <div class="rounded-xl border border-border border-l-4 {{ $invBorder }} bg-surface p-6 space-y-4">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-sm font-bold text-text">{{ $inv->invoice_number }}</span>
                                <x-ui.badge :variant="$inv->status->badgeVariant()">{{ $inv->status->label() }}</x-ui.badge>
                            </div>
                            <p class="mt-1 text-xs text-muted">
                                Anak: <strong class="text-text">{{ $inv->student->name }}</strong> &middot; Tutor: {{ $inv->tutor->name }}
                                &middot; Jatuh tempo: {{ $inv->due_date->translatedFormat('j F Y') }}
                            </p>
                        </div>
                        <div class="sm:text-right">
                            <p class="text-lg font-bold text-brand-900">Rp{{ number_format($inv->total_amount, 0, ',', '.') }}</p>
                            @if ($inv->remaining_amount > 0)
                                <p class="text-xs text-muted">Sisa tagihan: <strong class="text-text">Rp{{ number_format($inv->remaining_amount, 0, ',', '.') }}</strong></p>
                            @endif
                        </div>
                    </div>

                    <div class="rounded-lg border border-border bg-background/40 p-3 text-xs space-y-1">
                        @foreach ($inv->items as $item)
                            <div class="flex items-center justify-between">
                                <span class="text-text">{{ $item->description }} (&times;{{ $item->quantity }})</span>
                                <span class="font-medium text-text">Rp{{ number_format($item->line_total, 0, ',', '.') }}</span>
                            </div>
                        @endforeach
                    </div>

                    {{-- Active Doit.id Payment Box --}}
                    @if ($pendingGateway && $inv->status->isPayable())
                        <div wire:poll.8s="refreshPendingPayments" class="rounded-xl border border-brand-500/30 bg-brand-100/35 p-5 space-y-4">
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                <div class="text-xs space-y-1.5 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm font-bold text-brand-900">Pembayaran Online Doit.id</span>
                                        <x-ui.badge variant="brand">{{ $pendingGateway->railLabel() }}</x-ui.badge>
                                        <x-ui.badge variant="warning">Menunggu Pembayaran</x-ui.badge>
                                    </div>
                                    <p class="text-sm text-text">
                                        Nominal: <strong class="text-brand-900">Rp{{ number_format($pendingGateway->amount, 0, ',', '.') }}</strong>
                                    </p>
                                    @if ($pendingGateway->va_number)
                                        <div class="rounded-lg border border-border bg-surface px-3.5 py-2.5 inline-block">
                                            <span class="block text-[11px] text-muted">Nomor Virtual Account</span>
                                            <span class="text-base font-bold tracking-wider text-brand-900 select-all">{{ $pendingGateway->va_number }}</span>
                                        </div>
                                    @endif
                                    @if ($pendingGateway->expires_at)
                                        <p class="text-[11px] text-muted">
                                            Berlaku hingga {{ $pendingGateway->expires_at->translatedFormat('j M Y, H:i') }} WIB
                                        </p>
                                    @endif
                                    <div class="pt-1 flex flex-wrap items-center gap-2">
                                        <x-ui.button type="button" variant="primary" size="sm" wire:click="checkGatewayStatus({{ $pendingGateway->id }})" wire:loading.attr="disabled">
                                            <i class="fa-solid fa-rotate" aria-hidden="true"></i>
                                            <span>Cek Status Pembayaran</span>
                                        </x-ui.button>
                                        @if ($pendingGateway->hosted_url)
                                            <x-ui.button :href="$pendingGateway->hosted_url" target="_blank" rel="noopener noreferrer" variant="outline" size="sm">
                                                <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
                                                <span>Buka Halaman Doit.id</span>
                                            </x-ui.button>
                                        @endif
                                    </div>
                                </div>

                                @if ($pendingGateway->qr_content)
                                    <div
                                        wire:key="qris-canvas-{{ $pendingGateway->id }}"
                                        x-data="{
                                            draw() {
                                                if (!window.QRCode || !this.$refs.qrCanvas) return;
                                                window.QRCode.toCanvas(this.$refs.qrCanvas, @js($pendingGateway->qr_content), {
                                                    width: 196,
                                                    margin: 2,
                                                    color: { dark: '#101D36', light: '#FFFFFF' }
                                                });
                                            },
                                            init() {
                                                if (window.QRCode) {
                                                    this.draw();
                                                } else {
                                                    window.addEventListener('sibel:assets-ready', () => this.draw(), { once: true });
                                                }
                                            }
                                        }"
                                        class="shrink-0 flex flex-col items-center rounded-xl border border-border bg-surface p-3.5 shadow-xs"
                                    >
                                        <span class="text-[11px] font-semibold uppercase tracking-wider text-brand-800 mb-2">Scan QRIS</span>
                                        <canvas x-ref="qrCanvas" class="rounded"></canvas>
                                        <span class="mt-2 text-[11px] text-muted">Bayar via E-Wallet / Mobile Banking</span>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif

                    <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <a href="{{ route('invoices.pdf', $inv) }}" class="inline-flex items-center gap-1 rounded-lg border border-border px-2.5 py-1.5 font-medium text-text hover:bg-background">
                                <i class="fa-regular fa-file-pdf text-danger" aria-hidden="true"></i>
                                <span>Unduh Invoice PDF</span>
                            </a>
                            @foreach ($inv->receipts as $rcp)
                                <a href="{{ route('receipts.show', $rcp) }}" target="_blank" class="inline-flex items-center gap-1 rounded-lg border border-border px-2.5 py-1.5 font-medium text-brand-700 hover:bg-background">
                                    <i class="fa-solid fa-receipt" aria-hidden="true"></i>
                                    <span>Kuitansi {{ $rcp->receipt_number }}</span>
                                </a>
                            @endforeach
                        </div>

                        @if ($inv->status->isPayable())
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($doitAvailable)
                                    <x-ui.button type="button" variant="primary" size="sm" wire:click="openGatewayForm({{ $inv->id }})">
                                        <i class="fa-solid fa-bolt" aria-hidden="true"></i>
                                        <span>Bayar Online (Doit.id)</span>
                                    </x-ui.button>
                                @endif
                                <x-ui.button type="button" :variant="$doitAvailable ? 'outline' : 'primary'" size="sm" wire:click="openConfirmationForm({{ $inv->id }})">
                                    Konfirmasi Transfer Manual
                                </x-ui.button>
                            </div>
                        @endif
                    </div>

                    {{-- Form Bayar Online Doit.id --}}
                    @if ($doitAvailable && $gatewayInvoiceId === $inv->id)
                        <form wire:submit="createGatewayPayment" class="border-t border-border pt-4 space-y-3">
                            <p class="text-xs font-semibold text-text">Pembayaran Otomatis via Doit.id (Status lunas otomatis setelah dibayar)</p>
                            @if (! $doitConfigured)
                                <x-ui.alert variant="warning">
                                    Payment gateway Doit.id belum dikonfigurasi pada server (`DOIT_API_KEY` kosong). Anda tetap dapat menggunakan konfirmasi transfer manual.
                                </x-ui.alert>
                            @endif
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <x-ui.searchable-select
                                        id="doit-rail-{{ $inv->id }}"
                                        label="Metode Pembayaran"
                                        wire:model="gatewayRail"
                                        placeholder="Pilih metode"
                                        search-placeholder="Cari QRIS atau Bank VA..."
                                        :required="true"
                                        size="sm"
                                        :options="collect($gatewayRails)->map(fn ($label, $val) => ['value' => $val, 'label' => $label])->values()->all()"
                                    />
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-text mb-1">Nominal Bayar (IDR)</label>
                                    <input type="number" min="1" max="{{ $inv->remaining_amount }}" wire:model="gatewayAmount" required class="block w-full rounded-lg border border-border bg-surface px-3 py-1.5 text-xs text-text">
                                    @error('amount') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                                </div>
                            </div>
                            <div class="flex justify-end gap-2">
                                <x-ui.button type="button" variant="ghost" size="sm" wire:click="$set('gatewayInvoiceId', null)">Batal</x-ui.button>
                                <x-ui.button type="submit" variant="primary" size="sm" wire:loading.attr="disabled">
                                    <span wire:loading.remove wire:target="createGatewayPayment">Buat Pembayaran Doit.id</span>
                                    <span wire:loading wire:target="createGatewayPayment">Menghubungkan...</span>
                                </x-ui.button>
                            </div>
                        </form>
                    @endif

                    {{-- Form Konfirmasi Transfer Manual --}}
                    @if ($confirmingInvoiceId === $inv->id)
                        @php $tutorProfile = $inv->tutor->tutorProfile; @endphp
                        <form wire:submit="submitConfirmation" class="border-t border-border pt-4 space-y-4">
                            <p class="text-xs font-semibold text-text">Unggah Bukti Pembayaran Manual (Akan diverifikasi oleh tutor)</p>

                            @if ($tutorProfile && $tutorProfile->hasManualPaymentInfo())
                                <div class="rounded-xl border border-border bg-background/60 p-4 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                    <div class="space-y-1.5 text-xs">
                                        <p class="font-bold text-brand-900">Tujuan Transfer — {{ $inv->tutor->name }}</p>
                                        @if ($tutorProfile->bank_account_number)
                                            <p class="text-text">
                                                <span class="font-semibold">{{ $tutorProfile->bank_name ?: 'Rekening Bank' }}:</span>
                                                <span class="font-bold text-brand-800 select-all">{{ $tutorProfile->bank_account_number }}</span>
                                                @if ($tutorProfile->bank_account_holder)
                                                    <span class="text-muted">a.n. {{ $tutorProfile->bank_account_holder }}</span>
                                                @endif
                                            </p>
                                        @endif
                                        @if ($tutorProfile->ewallet_info)
                                            <p class="text-text"><span class="font-semibold">E-Wallet:</span> {{ $tutorProfile->ewallet_info }}</p>
                                        @endif
                                        @if ($tutorProfile->payment_instructions)
                                            <p class="text-muted pt-0.5">{{ $tutorProfile->payment_instructions }}</p>
                                        @endif
                                    </div>

                                    @if ($tutorProfile->qris_image_path)
                                        <div class="shrink-0 flex flex-col items-center rounded-lg border border-border bg-surface p-2.5">
                                            <span class="text-[10px] font-semibold uppercase tracking-wider text-brand-800 mb-1.5">QRIS Tutor</span>
                                            <img src="{{ route('attachments.tutor-qris.show', $inv->tutor) }}?v={{ md5($tutorProfile->qris_image_path) }}" alt="QRIS {{ $inv->tutor->name }}" class="h-40 w-40 rounded object-contain bg-white">
                                        </div>
                                    @endif
                                </div>
                            @endif

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                <div>
                                    <label class="block text-xs font-medium text-text mb-1">Nominal Transfer (IDR)</label>
                                    <input type="number" min="1" max="{{ $inv->remaining_amount }}" wire:model="submittedAmount" required class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-xs text-text">
                                    @error('submitted_amount') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-text mb-1">Tanggal Bayar</label>
                                    <input type="date" wire:model="paymentDate" required class="block w-full rounded-lg border border-border bg-surface px-3 py-2 text-xs text-text">
                                </div>
                                <div>
                                    <x-ui.searchable-select
                                        id="parent-pay-method-{{ $inv->id }}"
                                        label="Metode"
                                        wire:model="method"
                                        placeholder="Pilih metode"
                                        search-placeholder="Cari metode..."
                                        :required="true"
                                        size="sm"
                                        :options="collect($paymentMethods)->map(fn ($m) => ['value' => $m->value, 'label' => $m->label()])->all()"
                                    />
                                </div>
                                <div class="sm:col-span-3">
                                    <label class="block text-xs font-medium text-text mb-1">Bukti Transfer (JPG/PNG/PDF, maks 5MB) <span class="text-danger">*</span></label>
                                    <input type="file" wire:model="proofFile" required class="block w-full text-xs text-muted file:mr-3 file:rounded-lg file:border-0 file:bg-brand-100 file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-brand-800">
                                    @error('proofFile') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                                </div>
                            </div>
                            <div class="flex justify-end gap-2">
                                <x-ui.button type="button" variant="ghost" size="sm" wire:click="$set('confirmingInvoiceId', null)">Batal</x-ui.button>
                                <x-ui.button type="submit" variant="primary" size="sm" wire:loading.attr="disabled">Kirim Bukti Pembayaran</x-ui.button>
                            </div>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
        <div class="pt-2">{{ $invoices->links() }}</div>
    @endif
</div>
