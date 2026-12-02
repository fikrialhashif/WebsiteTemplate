<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Daftar periksa rilis</title>
    <style>
        @page { margin: 28px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #111827; }
        h1 { font-size: 18px; margin: 0 0 4px; }
        h2 { font-size: 12px; margin: 18px 0 6px; }
        p { margin: 0 0 6px; }
        .muted { color: #6b7280; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        th, td { border: 1px solid #d1d5db; padding: 5px 6px; text-align: left; vertical-align: top; }
        th { background: #f3f4f6; font-size: 9px; text-transform: uppercase; }
        .status { font-weight: bold; text-transform: uppercase; font-size: 8px; }
        .pass { color: #047857; }
        .fail { color: #b91c1c; }
        .warning { color: #b45309; }
        .manual { color: #1d4ed8; }
        .not_applicable { color: #6b7280; }
        .sign { margin-top: 28px; }
        .sign td { height: 54px; }
    </style>
</head>
<body>
    <h1>Daftar periksa rilis</h1>
    <p class="muted">
        Lingkungan: <strong>{{ $latest->environment }}</strong> &middot;
        Dijalankan: {{ $latest->created_at->translatedFormat('d M Y H:i:s') }} &middot;
        Oleh: {{ $latest->runner?->name ?? 'Sistem' }}
    </p>

    <h2>Ringkasan</h2>
    <table>
        <tr>
            @foreach (['pass' => 'Lulus', 'warning' => 'Peringatan', 'fail' => 'Gagal', 'not_applicable' => 'T/A', 'manual' => 'Manual'] as $key => $label)
                <th>{{ $label }}</th>
            @endforeach
        </tr>
        <tr>
            @foreach (['pass', 'warning', 'fail', 'not_applicable', 'manual'] as $key)
                <td>{{ $counts[$key] }}</td>
            @endforeach
        </tr>
    </table>

    <h2>Pemeriksaan otomatis</h2>
    @foreach ($results as $group => $items)
        <h3>{{ $group }}</h3>
        <table>
            <thead>
                <tr>
                    <th style="width: 26%">Item</th>
                    <th style="width: 12%">Status</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($items as $item)
                    <tr>
                        <td>{{ $item['label'] }}</td>
                        <td class="status {{ $item['status'] }}">{{ \App\Support\Label::status($item['status']) }}</td>
                        <td>{{ $item['message'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endforeach

    <h2>Pemeriksaan manual</h2>
    <table>
        <thead>
            <tr>
                <th style="width: 30%">Item</th>
                <th style="width: 12%">Status</th>
                <th>Catatan</th>
                <th style="width: 18%">Diperiksa</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($manualItems as $item)
                <tr>
                    <td>{{ $item['label'] }}</td>
                    <td class="status {{ $item['status'] }}">{{ \App\Support\Label::status($item['status']) }}</td>
                    <td>{{ $item['note'] ?? '-' }}</td>
                    <td>
                        {{ $item['checked_at']?->translatedFormat('d M Y H:i') ?? '-' }}
                        @if ($item['checked_by'])
                            <br>{{ $item['checked_by'] }}
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="sign">
        <table>
            <tr>
                <th style="width: 33%">Disiapkan oleh</th>
                <th style="width: 33%">Diperiksa oleh</th>
                <th>Disetujui oleh</th>
            </tr>
            <tr>
                <td>Nama:<br><br>Tanda tangan:<br><br>Tanggal:</td>
                <td>Nama:<br><br>Tanda tangan:<br><br>Tanggal:</td>
                <td>Nama:<br><br>Tanda tangan:<br><br>Tanggal:</td>
            </tr>
        </table>
        <p class="muted">
            Dokumen ini tidak memuat rahasia. Verifikasi bukti tambahan (cadangan, log, email uji) sebelum pengesahan.
        </p>
    </div>
</body>
</html>
