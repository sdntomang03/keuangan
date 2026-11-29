<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 25px 30px 48px; }
        body { font-family: DejaVu Sans, sans-serif; color: #172033; font-size: 8px; }
        .header { text-align: center; border-bottom: 2px solid #26364a; margin-bottom: 14px; padding-bottom: 8px; }
        .school { font-size: 14px; font-weight: bold; text-transform: uppercase; margin: 0 0 3px; }
        .meta { font-size: 8px; color: #475467; margin: 2px 0; }
        .title { font-size: 11px; font-weight: bold; text-transform: uppercase; margin: 5px 0; }
        .summary { width: 100%; margin-bottom: 13px; }
        .summary td { width: 25%; border: 1px solid #b8c2ce; background: #f3f6f9; padding: 7px 9px; }
        .label { font-size: 7px; color: #475467; text-transform: uppercase; font-weight: bold; }
        .value { font-size: 10px; color: #18324f; font-weight: bold; margin-top: 3px; }
        table.report { width: 100%; border-collapse: collapse; }
        thead { display: table-header-group; }
        th { background: #e8edf3; font-weight: bold; color: #26364a; }
        th, td { border: 1px solid #aeb8c4; padding: 5px; vertical-align: top; }
        .right { text-align: right; white-space: nowrap; }
        .center { text-align: center; }
        .activity td { background: #dce5ef; color: #18324f; font-weight: bold; }
        .account td { background: #f0f3f7; font-weight: bold; }
        .grand td { background: #26364a; color: #fff; font-weight: bold; }
        .empty { color: #667085; text-align: center; padding: 16px; }
        tr { page-break-inside: avoid; }
        .signature { width: 100%; margin-top: 26px; page-break-inside: avoid; text-align: center; }
        .signature td { width: 50%; border: 0; padding: 2px; }
        .sign-space { height: 38px; }
        .footer { position: fixed; bottom: -28px; left: 0; right: 0; border-top: 1px solid #b8c2ce; padding-top: 5px; color: #667085; font-size: 7px; }
    </style>
</head>
<body>
    @php
        $allItems = $dataRkas->flatten(2);
        $totalPagu = $allItems->sum('total_anggaran');
        $totalRealisasi = $allItems->sum('total_realisasi');
        $totalSisa = $totalPagu - $totalRealisasi;
        $totalPersen = $totalPagu > 0 ? ($totalRealisasi / $totalPagu) * 100 : 0;
    @endphp
    <div class="header">
        <p class="school">{{ $sekolah->nama_sekolah ?? 'Nama Sekolah' }}</p>
        <p class="meta">@if($sekolah->npsn) NPSN {{ $sekolah->npsn }} @endif @if($sekolah->alamat) &nbsp;|&nbsp; {{ $sekolah->alamat }}{{ $sekolah->kota ? ', '.$sekolah->kota : '' }} @endif</p>
        <p class="title">Laporan Realisasi Per Kode Rekening</p>
        <p class="meta">{{ $anggaran->nama_anggaran }} &nbsp;|&nbsp; Tahun Anggaran {{ $anggaran->tahun }} &nbsp;|&nbsp; {{ $periodeText }}</p>
        <p class="meta">Perhitungan realisasi mengikuti pengaturan PPN {{ number_format($persenPpn, 2, ',', '.') }}%.</p>
    </div>
    <table class="summary">
        <tr>
            <td><div class="label">Total Pagu</div><div class="value">Rp {{ number_format($totalPagu, 0, ',', '.') }}</div></td>
            <td><div class="label">Total Realisasi</div><div class="value">Rp {{ number_format($totalRealisasi, 0, ',', '.') }}</div></td>
            <td><div class="label">Sisa Pagu</div><div class="value">Rp {{ number_format($totalSisa, 0, ',', '.') }}</div></td>
            <td><div class="label">Serapan</div><div class="value">{{ number_format($totalPersen, 1, ',', '.') }}%</div></td>
        </tr>
    </table>
    <table class="report">
        <thead><tr><th>Uraian Kegiatan / Kode Rekening</th><th class="right" style="width:17%">Pagu (Rp)</th><th class="right" style="width:17%">Realisasi (Rp)</th><th class="right" style="width:17%">Sisa (Rp)</th><th class="center" style="width:9%">Serapan</th></tr></thead>
        <tbody>
            @forelse($dataRkas as $idbl => $accounts)
                @php
                    $activityItems = $accounts->flatten();
                    $activityPagu = $activityItems->sum('total_anggaran');
                    $activityRealisasi = $activityItems->sum('total_realisasi');
                    $activitySisa = $activityPagu - $activityRealisasi;
                @endphp
                <tr class="activity"><td>{{ $activityItems->first()->kegiatan->namagiat ?? 'Kegiatan '.$idbl }}</td><td class="right">{{ number_format($activityPagu, 0, ',', '.') }}</td><td class="right">{{ number_format($activityRealisasi, 0, ',', '.') }}</td><td class="right">{{ number_format($activitySisa, 0, ',', '.') }}</td><td class="center">{{ number_format($activityPagu > 0 ? ($activityRealisasi / $activityPagu) * 100 : 0, 1, ',', '.') }}%</td></tr>
                @foreach($accounts as $kodeakun => $items)
                    @php
                        $account = $items->first()->korek;
                        $pagu = $items->sum('total_anggaran');
                        $realisasi = $items->sum('total_realisasi');
                    @endphp
                    <tr class="account"><td>{{ $account?->kode ?? $kodeakun }} - {{ $account?->ket ?? 'Rekening tidak ditemukan' }}</td><td class="right">{{ number_format($pagu, 0, ',', '.') }}</td><td class="right">{{ number_format($realisasi, 0, ',', '.') }}</td><td class="right">{{ number_format($pagu - $realisasi, 0, ',', '.') }}</td><td class="center">{{ number_format($pagu > 0 ? ($realisasi / $pagu) * 100 : 0, 1, ',', '.') }}%</td></tr>
                @endforeach
            @empty
                <tr><td colspan="5" class="empty">Tidak ada data realisasi untuk periode terpilih.</td></tr>
            @endforelse
            @if($allItems->isNotEmpty())
                <tr class="grand"><td>TOTAL KESELURUHAN</td><td class="right">{{ number_format($totalPagu, 0, ',', '.') }}</td><td class="right">{{ number_format($totalRealisasi, 0, ',', '.') }}</td><td class="right">{{ number_format($totalSisa, 0, ',', '.') }}</td><td class="center">{{ number_format($totalPersen, 1, ',', '.') }}%</td></tr>
            @endif
        </tbody>
    </table>
    <table class="signature"><tr><td>Mengetahui,<br>Kepala Sekolah<div class="sign-space"></div><strong>{{ $sekolah->nama_kepala_sekolah ?? '........................................' }}</strong><br>NIP. {{ $sekolah->nip_kepala_sekolah ?? '-' }}</td><td>{{ $sekolah->kota ?? '........................' }}, {{ now()->format('d-m-Y') }}<br>Bendahara<div class="sign-space"></div><strong>{{ $sekolah->nama_bendahara ?? '........................................' }}</strong><br>NIP. {{ $sekolah->nip_bendahara ?? '-' }}</td></tr></table>
    <div class="footer">Dokumen laporan realisasi sekolah &nbsp;|&nbsp; Dicetak {{ now()->format('d-m-Y H:i') }}</div>
</body>
</html>
