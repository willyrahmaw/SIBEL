<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $report->title }} — {{ $report->student->name }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            line-height: 1.55;
            color: #172033;
            margin: 0;
            padding: 24px 28px;
        }
        .header {
            border-bottom: 2px solid #172A4A;
            padding-bottom: 14px;
            margin-bottom: 18px;
        }
        .brand {
            font-size: 11px;
            font-weight: bold;
            letter-spacing: 1px;
            color: #2D67B2;
            text-transform: uppercase;
        }
        .title {
            font-size: 18px;
            font-weight: bold;
            color: #101D36;
            margin: 4px 0 2px 0;
        }
        .subtitle {
            font-size: 11px;
            color: #687386;
            margin: 0;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
            background-color: #F6F8FB;
            border: 1px solid #E4E9F0;
        }
        .meta-table td {
            padding: 8px 12px;
            vertical-align: top;
            width: 50%;
            border-bottom: 1px solid #E4E9F0;
        }
        .meta-label {
            font-size: 9px;
            text-transform: uppercase;
            color: #687386;
            display: block;
            margin-bottom: 2px;
        }
        .meta-value {
            font-size: 11px;
            font-weight: bold;
            color: #172033;
        }
        .section-title {
            font-size: 12px;
            font-weight: bold;
            color: #172A4A;
            border-bottom: 1px solid #E4E9F0;
            padding-bottom: 4px;
            margin: 16px 0 8px 0;
        }
        .box {
            border: 1px solid #E4E9F0;
            border-radius: 4px;
            padding: 10px 12px;
            margin-bottom: 10px;
            background-color: #FFFFFF;
        }
        .box-success {
            border-color: #BBF7D0;
            background-color: #F0FDF4;
        }
        .box-info {
            border-color: #BFDBFE;
            background-color: #EAF2FC;
        }
        .box-title {
            font-size: 10px;
            font-weight: bold;
            color: #172A4A;
            margin-bottom: 4px;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
            margin-bottom: 14px;
        }
        .data-table th {
            background-color: #172A4A;
            color: #FFFFFF;
            text-align: left;
            padding: 7px 9px;
            font-size: 10px;
        }
        .data-table td {
            padding: 7px 9px;
            border-bottom: 1px solid #E4E9F0;
            font-size: 10px;
        }
        .text-right { text-align: right; }
        .stats-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .stats-table td {
            width: 25%;
            border: 1px solid #E4E9F0;
            background-color: #F6F8FB;
            padding: 8px;
            text-align: center;
        }
        .stat-num {
            font-size: 15px;
            font-weight: bold;
            color: #1E3A63;
            display: block;
        }
        .stat-label {
            font-size: 9px;
            color: #687386;
        }
        .footer {
            margin-top: 28px;
            padding-top: 12px;
            border-top: 1px solid #E4E9F0;
            font-size: 9px;
            color: #687386;
        }
        .signature {
            margin-top: 24px;
            text-align: right;
        }
        .signature-name {
            margin-top: 36px;
            font-weight: bold;
            color: #172033;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">SIBEL &mdash; Laporan Perkembangan Belajar</div>
        <div class="title">{{ $report->title }}</div>
        <p class="subtitle">
            Periode {{ $report->period_start->translatedFormat('j F Y') }} &ndash; {{ $report->period_end->translatedFormat('j F Y') }}
        </p>
    </div>

    <table class="meta-table">
        <tr>
            <td>
                <span class="meta-label">Nama Siswa</span>
                <span class="meta-value">{{ $report->student->name }}</span>
            </td>
            <td>
                <span class="meta-label">Jenjang / Kelas</span>
                <span class="meta-value">{{ $report->student->education_level->label() }} &middot; {{ $report->student->grade }}</span>
            </td>
        </tr>
        <tr>
            <td>
                <span class="meta-label">Wali Murid</span>
                <span class="meta-value">{{ $report->student->parents->pluck('name')->join(', ') ?: '-' }}</span>
            </td>
            <td>
                <span class="meta-label">Tutor Pengajar</span>
                <span class="meta-value">{{ $report->tutor->name }}</span>
            </td>
        </tr>
    </table>

    <div class="section-title">Ringkasan Kehadiran Periode Ini</div>
    <table class="stats-table">
        <tr>
            <td>
                <span class="stat-num">{{ $attendanceSummary['total'] }}</span>
                <span class="stat-label">Total Pertemuan</span>
            </td>
            <td>
                <span class="stat-num">{{ $attendanceSummary['present'] }}</span>
                <span class="stat-label">Hadir</span>
            </td>
            <td>
                <span class="stat-num">{{ $attendanceSummary['late'] }}</span>
                <span class="stat-label">Terlambat</span>
            </td>
            <td>
                <span class="stat-num">{{ $attendanceSummary['excused'] + $attendanceSummary['absent'] }}</span>
                <span class="stat-label">Izin / Tidak Hadir</span>
            </td>
        </tr>
    </table>

    <div class="section-title">Ringkasan Perkembangan</div>
    <div class="box">
        {!! nl2br(e($report->summary)) !!}
    </div>

    @if ($report->strengths)
        <div class="box box-success">
            <div class="box-title">Hal yang Sudah Berkembang Baik</div>
            {!! nl2br(e($report->strengths)) !!}
        </div>
    @endif

    @if ($report->areas_for_improvement)
        <div class="box">
            <div class="box-title">Fokus Pendampingan Berikutnya</div>
            {!! nl2br(e($report->areas_for_improvement)) !!}
        </div>
    @endif

    @if ($report->recommendations)
        <div class="box box-info">
            <div class="box-title">Saran Tindak Lanjut</div>
            {!! nl2br(e($report->recommendations)) !!}
        </div>
    @endif

    @if ($assessments->isNotEmpty())
        <div class="section-title">Rekap Nilai Evaluasi Periode Ini</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Evaluasi</th>
                    <th>Kategori</th>
                    <th>Mapel</th>
                    <th class="text-right">Nilai</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($assessments as $ass)
                    <tr>
                        <td>{{ $ass->assessed_at->translatedFormat('j M Y') }}</td>
                        <td>{{ $ass->title }}</td>
                        <td>{{ $ass->category->label() }}</td>
                        <td>{{ $ass->subject?->name ?: '-' }}</td>
                        <td class="text-right"><strong>{{ $ass->score }}</strong> / {{ $ass->max_score }} ({{ $ass->percentage() }}%)</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="signature">
        <div>Dicetak pada {{ now()->translatedFormat('j F Y') }}</div>
        <div class="signature-name">{{ $report->tutor->name }}</div>
        <div style="font-size: 10px; color: #687386;">Tutor Privat</div>
    </div>

    <div class="footer">
        Dokumen ini diterbitkan melalui SIBEL &mdash; Sistem Manajemen Les Privat Mandiri.
    </div>
</body>
</html>
