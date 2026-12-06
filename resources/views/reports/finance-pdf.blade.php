<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Keuangan Tutor — SIBEL</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #172033; line-height: 1.45; }
        .header { background: #101D36; color: #FFFFFF; padding: 18px 22px; margin-bottom: 16px; }
        .header h1 { margin: 0; font-size: 17px; }
        .header p { margin: 4px 0 0; font-size: 10px; color: #CBD5E1; }
        .kpi { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        .kpi td { width: 25%; border: 1px solid #E4E9F0; background: #F6F8FB; padding: 10px; }
        .kpi-label { font-size: 9px; text-transform: uppercase; color: #687386; }
        .kpi-value { font-size: 13px; font-weight: bold; color: #101D36; margin-top: 4px; }
        h2 { font-size: 13px; color: #172A4A; border-bottom: 2px solid #172A4A; padding-bottom: 4px; margin-top: 18px; margin-bottom: 8px; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #F6F8FB; border-bottom: 1px solid #CBD5E1; padding: 6px 8px; text-align: left; font-size: 9px; text-transform: uppercase; color: #172A4A; }
        table.data td { border-bottom: 1px solid #E4E9F0; padding: 6px 8px; font-size: 10px; }
        .text-right { text-align: right; }
        .footer { margin-top: 24px; font-size: 9px; color: #687386; text-align: center; border-top: 1px solid #E4E9F0; padding-top: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>LAPORAN KEUANGAN PRIBADI TUTOR</h1>
        <p>{{ $tutor->name }} • Periode {{ $from->translatedFormat('d M Y') }} – {{ $to->translatedFormat('d M Y') }}</p>
    </div>

    <table class="kpi">
        <tr>
            <td>
                <div class="kpi-label">Pemasukan</div>
                <div class="kpi-value" style="color: #16834A;">Rp{{ number_format($summary['income'], 0, ',', '.') }}</div>
            </td>
            <td>
                <div class="kpi-label">Pengeluaran</div>
                <div class="kpi-value" style="color: #C43D3D;">Rp{{ number_format($summary['expenses'], 0, ',', '.') }}</div>
            </td>
            <td>
                <div class="kpi-label">Laba Bersih</div>
                <div class="kpi-value">Rp{{ number_format($summary['net_profit'], 0, ',', '.') }}</div>
            </td>
            <td>
                <div class="kpi-label">Total Piutang Aktif</div>
                <div class="kpi-value" style="color: #B7791F;">Rp{{ number_format($summary['receivables'], 0, ',', '.') }}</div>
            </td>
        </tr>
    </table>

    <h2>Rincian Pemasukan ({{ $payments->count() }} transaksi)</h2>
    <table class="data">
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>No. Tagihan</th>
                <th>Siswa / Wali Murid</th>
                <th>Metode</th>
                <th class="text-right">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($payments as $p)
                <tr>
                    <td>{{ $p->payment_date?->translatedFormat('d M Y') }}</td>
                    <td>{{ $p->payment_number ?? '-' }}</td>
                    <td>{{ $p->student?->name ?? '-' }} ({{ $p->parent?->name ?? '-' }})</td>
                    <td>{{ $p->method?->label() ?? '-' }}</td>
                    <td class="text-right">Rp{{ number_format($p->amount, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="5" style="text-align: center; color: #687386;">Belum ada pemasukan pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Rincian Pengeluaran ({{ $expenses->count() }} catatan)</h2>
    <table class="data">
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Kategori</th>
                <th>Keterangan</th>
                <th>Metode</th>
                <th class="text-right">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($expenses as $e)
                <tr>
                    <td>{{ $e->expense_date?->translatedFormat('d M Y') }}</td>
                    <td>{{ $e->category?->label() ?? '-' }}</td>
                    <td>{{ $e->description }}</td>
                    <td>{{ $e->payment_method?->label() ?? '-' }}</td>
                    <td class="text-right">Rp{{ number_format($e->amount, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="5" style="text-align: center; color: #687386;">Belum ada pengeluaran pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Laporan pribadi khusus {{ $tutor->name }} • Dicetak dari SIBEL pada {{ now()->translatedFormat('d M Y, H:i') }} WIB.
    </div>
</body>
</html>
