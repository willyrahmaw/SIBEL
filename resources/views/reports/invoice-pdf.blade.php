<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoice->invoice_number }} — SIBEL</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #172033; line-height: 1.45; }
        .header { background: #101D36; color: #FFFFFF; padding: 18px 22px; margin-bottom: 18px; }
        .header h1 { margin: 0; font-size: 18px; letter-spacing: 0.5px; }
        .header p { margin: 4px 0 0; font-size: 10px; color: #CBD5E1; }
        .grid { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .grid td { vertical-align: top; padding: 4px 0; }
        .label { color: #687386; font-size: 9px; text-transform: uppercase; letter-spacing: 0.5px; }
        .value { font-weight: bold; color: #172033; font-size: 11px; }
        .badge { display: inline-block; padding: 3px 8px; border-radius: 3px; font-size: 10px; font-weight: bold; background: #EAF2FC; color: #172A4A; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.items th { background: #F6F8FB; border-bottom: 2px solid #172A4A; text-align: left; padding: 8px; font-size: 10px; text-transform: uppercase; color: #172A4A; }
        table.items td { border-bottom: 1px solid #E4E9F0; padding: 8px; }
        .text-right { text-align: right; }
        .totals { width: 260px; margin-left: auto; margin-top: 12px; border-collapse: collapse; }
        .totals td { padding: 5px 8px; }
        .totals .grand { background: #EAF2FC; font-weight: bold; font-size: 12px; color: #101D36; border-top: 2px solid #172A4A; }
        .box { border: 1px solid #E4E9F0; background: #F6F8FB; padding: 12px; margin-top: 16px; }
        .box h3 { margin: 0 0 6px; font-size: 11px; color: #172A4A; }
        .footer { margin-top: 24px; font-size: 9px; color: #687386; text-align: center; border-top: 1px solid #E4E9F0; padding-top: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td>
                    <h1>INVOICE TAGIHAN LES PRIVAT</h1>
                    <p>SIBEL — Sistem Informasi Bimbingan Belajar Privat</p>
                </td>
                <td class="text-right">
                    <div style="font-size: 14px; font-weight: bold;">{{ $invoice->invoice_number }}</div>
                    <div style="font-size: 10px; color: #CBD5E1;">Status: {{ $invoice->status->label() }}</div>
                </td>
            </tr>
        </table>
    </div>

    <table class="grid">
        <tr>
            <td style="width: 50%;">
                <div class="label">Ditagihkan Kepada</div>
                <div class="value">{{ $invoice->parent?->name ?? '-' }}</div>
                <div>Siswa: <strong>{{ $invoice->student?->name ?? '-' }}</strong></div>
                @if ($invoice->parent?->phone)
                    <div>Telepon: {{ $invoice->parent->phone }}</div>
                @endif
                @if ($invoice->parent?->email)
                    <div>Email: {{ $invoice->parent->email }}</div>
                @endif
            </td>
            <td style="width: 50%;" class="text-right">
                <div class="label">Tutor Pengajar</div>
                <div class="value">{{ $invoice->tutor?->name ?? '-' }}</div>
                @if ($invoice->tutor?->phone)
                    <div>Telepon: {{ $invoice->tutor->phone }}</div>
                @endif
                <div style="margin-top: 8px;">Tanggal Terbit: <strong>{{ $invoice->issue_date?->translatedFormat('d M Y') ?? '-' }}</strong></div>
                <div>Jatuh Tempo: <strong>{{ $invoice->due_date?->translatedFormat('d M Y') ?? '-' }}</strong></div>
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>Deskripsi Layanan</th>
                <th class="text-right" style="width: 60px;">Qty</th>
                <th class="text-right" style="width: 110px;">Harga Satuan</th>
                <th class="text-right" style="width: 120px;">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->items as $item)
                <tr>
                    <td>{{ $item->description }}</td>
                    <td class="text-right">{{ $item->quantity }}</td>
                    <td class="text-right">Rp{{ number_format($item->unit_price_snapshot, 0, ',', '.') }}</td>
                    <td class="text-right">Rp{{ number_format($item->line_total, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td>Total Tagihan</td>
            <td class="text-right">Rp{{ number_format($invoice->total_amount, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td>Sudah Dibayar</td>
            <td class="text-right">Rp{{ number_format($invoice->paid_amount, 0, ',', '.') }}</td>
        </tr>
        <tr class="grand">
            <td>Sisa Tagihan</td>
            <td class="text-right">Rp{{ number_format($invoice->remaining_amount, 0, ',', '.') }}</td>
        </tr>
    </table>

    @php $tp = $invoice->tutor?->tutorProfile; @endphp
    @if ($tp && ($tp->bank_name || $tp->bank_account_number || $tp->ewallet_info))
        <div class="box">
            <h3>Informasi Pembayaran Transfer</h3>
            @if ($tp->bank_name || $tp->bank_account_number)
                <div><strong>{{ $tp->bank_name ?: 'Rekening Bank' }}</strong>: {{ $tp->bank_account_number ?: '-' }} {{ $tp->bank_account_holder ? 'a.n. '.$tp->bank_account_holder : '' }}</div>
            @endif
            @if ($tp->ewallet_info)
                <div><strong>E-Wallet</strong>: {{ $tp->ewallet_info }}</div>
            @endif
            @if ($tp->payment_instructions)
                <div style="margin-top: 4px; color: #687386;">{{ $tp->payment_instructions }}</div>
            @endif
        </div>
    @endif

    @if ($invoice->notes)
        <div class="box">
            <h3>Catatan</h3>
            <div>{{ $invoice->notes }}</div>
        </div>
    @endif

    <div class="footer">
        Dokumen ini diterbitkan secara elektronik oleh SIBEL pada {{ now()->translatedFormat('d M Y, H:i') }} WIB.
    </div>
</body>
</html>
