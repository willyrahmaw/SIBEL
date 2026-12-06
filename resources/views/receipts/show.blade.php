<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kuitansi {{ $receipt->receipt_number }} — SIBEL</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-background text-text antialiased p-4 sm:p-8">
    <div class="mx-auto max-w-2xl rounded-xl border border-border bg-surface p-6 sm:p-8 space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-border pb-5">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-brand-700">SIBEL — Kuitansi Pembayaran</p>
                <h1 class="mt-1 text-xl font-bold text-text">{{ $receipt->receipt_number }}</h1>
                <p class="text-xs text-muted mt-0.5">Diterbitkan {{ $receipt->issued_at->translatedFormat('j F Y, H:i') }} WIB</p>
            </div>
            <div class="text-right print:hidden">
                <button type="button" onclick="window.print()" class="rounded-lg bg-brand-600 px-4 py-2 text-xs font-medium text-white hover:bg-brand-700 cursor-pointer">
                    Cetak Kuitansi
                </button>
            </div>
        </div>

        <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2 text-sm">
            <div>
                <dt class="text-xs text-muted">Diterima Dari (Wali Murid)</dt>
                <dd class="mt-0.5 font-semibold text-text">{{ $receipt->parent->name }}</dd>
                <dd class="text-xs text-muted">{{ $receipt->parent->email }}</dd>
            </div>
            <div>
                <dt class="text-xs text-muted">Tutor</dt>
                <dd class="mt-0.5 font-semibold text-text">{{ $receipt->tutor->name }}</dd>
                <dd class="text-xs text-muted">{{ $receipt->tutor->email }}</dd>
            </div>
            <div>
                <dt class="text-xs text-muted">Untuk Siswa &amp; Nomor Tagihan</dt>
                <dd class="mt-0.5 font-medium text-text">
                    {{ $receipt->invoice->student->name }} ({{ $receipt->invoice->invoice_number }})
                </dd>
            </div>
            <div>
                <dt class="text-xs text-muted">Tanggal &amp; Metode Pembayaran</dt>
                <dd class="mt-0.5 font-medium text-text">
                    {{ $receipt->payment->payment_date->translatedFormat('j F Y') }} &middot; {{ $receipt->payment->method->label() }}
                </dd>
            </div>
        </dl>

        <div class="rounded-lg border border-border overflow-hidden">
            <table class="min-w-full divide-y divide-border text-sm">
                <thead class="bg-background">
                    <tr class="text-left text-xs font-semibold text-muted">
                        <th class="px-4 py-2.5">Rincian Tagihan</th>
                        <th class="px-4 py-2.5 text-right">Qty</th>
                        <th class="px-4 py-2.5 text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @foreach ($receipt->invoice->items as $item)
                        <tr>
                            <td class="px-4 py-2.5 text-text">{{ $item->description }}</td>
                            <td class="px-4 py-2.5 text-right text-muted">{{ $item->quantity }}</td>
                            <td class="px-4 py-2.5 text-right font-medium text-text">Rp{{ number_format($item->line_total, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="rounded-lg bg-brand-100/60 border border-brand-500/30 p-4 flex items-center justify-between">
            <div>
                <p class="text-xs font-medium text-brand-800">Nominal Pembayaran Diterima</p>
                <p class="text-xs text-muted">Sisa tagihan setelah pembayaran ini: Rp{{ number_format($receipt->invoice->remaining_amount, 0, ',', '.') }}</p>
            </div>
            <p class="text-xl font-bold text-brand-900">Rp{{ number_format($receipt->amount, 0, ',', '.') }}</p>
        </div>

        <p class="text-center text-xs text-muted pt-2">
            Kuitansi ini diterbitkan secara elektronik oleh sistem SIBEL dan sah tanpa tanda tangan basah.
        </p>
    </div>
</body>
</html>
