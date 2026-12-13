<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $report['title'] }} — GASPOL UNIMMA</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; margin: 18px; }
        .header { border-bottom: 2px solid #1e293b; padding-bottom: 8px; margin-bottom: 14px; }
        .header h1 { font-size: 14px; margin: 0 0 3px 0; color: #0f172a; }
        .header p { margin: 0; font-size: 9px; color: #475569; }
        .meta { margin-bottom: 10px; font-size: 9px; color: #475569; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th { background-color: #1e293b; color: #ffffff; text-align: left; padding: 6px; font-size: 9px; border: 1px solid #1e293b; }
        td { padding: 5px 6px; border: 1px solid #cbd5e1; vertical-align: top; }
        tr:nth-child(even) td { background-color: #f8fafc; }
        .disclaimer { margin-top: 12px; padding: 8px; background: #eef2ff; border: 1px solid #c7d2fe; font-size: 8.5px; color: #312e81; }
        .signature { margin-top: 22px; width: 100%; }
        .signature td { border: none; background: transparent !important; width: 50%; text-align: center; padding-top: 12px; }
    </style>
</head>
<body>
    <div class="header">
        <h1>SISTEM INFORMASI GASPOL — {{ strtoupper($report['title']) }}</h1>
        <p>{{ config('gaspol.study_program') }} · {{ config('gaspol.faculty') }} · {{ config('gaspol.institution') }}</p>
    </div>

    <div class="meta">
        <strong>Dicetak pada:</strong> {{ $generatedAt }} &nbsp;|&nbsp;
        <strong>Dicetak oleh:</strong> {{ $generatedBy }} &nbsp;|&nbsp;
        <strong>Total Baris:</strong> {{ count($report['rows']) }}
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 28px;">No</th>
                @foreach($report['headings'] as $heading)
                    <th>{{ $heading }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($report['rows'] as $index => $row)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    @foreach($row as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($report['headings']) + 1 }}" style="text-align: center; padding: 14px; color: #64748b;">
                        Tidak ada data untuk filter laporan yang dipilih.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="disclaimer">
        <strong>Catatan Batas Kewenangan:</strong> Laporan ini merupakan data operasional dan monitoring internal Program Studi Teknik Informatika S1 UNIMMA (acuan {{ config('gaspol.policy_reference') }}). Keputusan resmi penyetaraan akademik dan penerbitan SK merupakan kewenangan Universitas melalui {{ config('gaspol.mbkm_url') }}.
    </div>

    <table class="signature">
        <tr>
            <td></td>
            <td>
                Magelang, {{ $generatedDate }}<br>
                Ketua Program Studi Teknik Informatika S1<br><br><br><br>
                <strong>( ................................................ )</strong>
            </td>
        </tr>
    </table>
</body>
</html>
