<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 25px 28px 48px; }
        body { font-family: DejaVu Sans, sans-serif; color: #172033; font-size: 8px; }
        .header { text-align: center; border-bottom: 2px solid #26364a; margin-bottom: 12px; padding-bottom: 8px; }
        .school { font-size: 14px; font-weight: bold; text-transform: uppercase; margin: 0 0 3px; }
        .meta { font-size: 8px; color: #475467; margin: 2px 0; }
        .title { font-size: 11px; font-weight: bold; text-transform: uppercase; margin: 5px 0; }
        .summary { width: 100%; margin-bottom: 12px; }
        .summary td { width: 33.3%; border: 1px solid #b8c2ce; background: #f3f6f9; padding: 7px 9px; }
        .label { font-size: 7px; color: #475467; text-transform: uppercase; font-weight: bold; }
        .value { font-size: 11px; color: #18324f; font-weight: bold; margin-top: 3px; }
        table.report { width: 100%; border-collapse: collapse; }
        table.report thead { display: table-header-group; }
        th { background: #e8edf3; font-weight: bold; color: #26364a; }
        th, td { border: 1px solid #aeb8c4; padding: 4px; vertical-align: top; }
        .right { text-align: right; white-space: nowrap; }
        .center { text-align: center; }
        .activity td { background: #dce5ef; color: #18324f; font-weight: bold; }
        .account td { background: #f0f3f7; font-weight: bold; }
        .subtotal td { background: #edf2f7; font-weight: bold; }
        .grand td { background: #26364a; color: #fff; font-weight: bold; }
        .small { color: #667085; font-size: 7px; font-style: italic; margin-top: 2px; }
        .empty { color: #667085; text-align: center; padding: 16px; }
        tr { page-break-inside: avoid; }
        .signature { width: 100%; margin-top: 24px; page-break-inside: avoid; text-align: center; }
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
        <p class="title">Laporan Realisasi Anggaran Per Komponen</p>
        <p class="meta">{{ $anggaran->nama_anggaran }} &nbsp;|&nbsp; Tahun Anggaran {{ $anggaran->tahun }} &nbsp;|&nbsp; Periode {{ $periodeText }}</p>
    </div>
    <table class="summary">
        <tr>
            <td><div class="label">Pagu</div><div class="value">Rp {{ number_format($totalPagu, 0, ',', '.') }}</div></td>
            <td><div class="label">Realisasi</div><div class="value">Rp {{ number_format($totalRealisasi, 0, ',', '.') }}</div></td>
            <td><div class="label">Sisa / Serapan</div><div class="value">Rp {{ number_format($totalSisa, 0, ',', '.') }} &nbsp; ({{ number_format($totalPersen, 1, ',', '.') }}%)</div></td>
        </tr>
    </table>
    <table class="report">
        <thead>
            <tr>
                <th style="width:29%">Komponen / Spesifikasi</th>
                <th class="right" style="width:8%">Harga Satuan</th>
                <th class="center" style="width:8%">Vol. Real / Angg</th>
                <th class="right" style="width:12%">Pagu (Rp)</th>
                <th class="right" style="width:12%">Realisasi (Rp)</th>
                <th class="right" style="width:12%">Sisa (Rp)</th>
                <th class="center" style="width:7%">Serapan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($dataRkas as $idbl => $accounts)
                @php
                    $activityItems = $accounts->flatten();
                    $activityPagu = $activityItems->sum('total_anggaran');
                    $activityRealisasi = $activityItems->sum('total_realisasi');
                    $activitySisa = $activityPagu - $activityRealisasi;
                    $activityPercent = $activityPagu > 0 ? ($activityRealisasi / $activityPagu) * 100 : 0;
                @endphp
                <tr class="activity"><td colspan="3">KEGIATAN: {{ $activityItems->first()->kegiatan->namagiat ?? 'Kegiatan '.$idbl }}</td><td class="right">{{ number_format($activityPagu, 0, ',', '.') }}</td><td class="right">{{ number_format($activityRealisasi, 0, ',', '.') }}</td><td class="right">{{ number_format($activitySisa, 0, ',', '.') }}</td><td class="center">{{ number_format($activityPercent, 1, ',', '.') }}%</td></tr>
                @foreach($accounts as $kodeakun => $items)
                    @php
                        $first = $items->first();
                        $accountPagu = $items->sum('total_anggaran');
                        $accountRealisasi = $items->sum('total_realisasi');
                    @endphp
                    <tr class="account"><td colspan="7">REKENING: {{ $first->korek->kode ?? $kodeakun }} - {{ $first->korek->ket ?? 'Rekening tidak ditemukan' }}</td></tr>
                    @foreach($items as $item)
                        @php
                            $pagu = $item->total_anggaran ?? 0;
                            $realisasi = $item->total_realisasi ?? 0;
                            $sisa = $pagu - $realisasi;
                            $persen = $pagu > 0 ? ($realisasi / $pagu) * 100 : 0;
                        @endphp
                        <tr>
                            <td><strong>{{ $item->namakomponen }}</strong><div class="small">Spesifikasi: {{ $item->spek ?: '-' }}{{ $item->satuan ? ' | '.$item->satuan : '' }}</div></td>
                            <td class="right">{{ number_format($item->hargasatuan, 0, ',', '.') }}</td>
                            <td class="center">{{ number_format($item->volume_realisasi ?? 0, 2, ',', '.') }} / {{ number_format($item->total_volume_anggaran ?? 0, 2, ',', '.') }}</td>
                            <td class="right">{{ number_format($pagu, 0, ',', '.') }}</td>
                            <td class="right">{{ number_format($realisasi, 0, ',', '.') }}</td>
                            <td class="right">{{ number_format($sisa, 0, ',', '.') }}</td>
                            <td class="center">{{ number_format($persen, 1, ',', '.') }}%</td>
                        </tr>
                    @endforeach
                    <tr class="subtotal"><td colspan="3" class="right">Subtotal Rekening</td><td class="right">{{ number_format($accountPagu, 0, ',', '.') }}</td><td class="right">{{ number_format($accountRealisasi, 0, ',', '.') }}</td><td class="right">{{ number_format($accountPagu - $accountRealisasi, 0, ',', '.') }}</td><td class="center">{{ number_format($accountPagu > 0 ? ($accountRealisasi / $accountPagu) * 100 : 0, 1, ',', '.') }}%</td></tr>
                @endforeach
            @empty
                <tr><td colspan="7" class="empty">Tidak ada data realisasi untuk periode terpilih.</td></tr>
            @endforelse
            @if($allItems->isNotEmpty())
                <tr class="grand"><td colspan="3" class="right">TOTAL KESELURUHAN</td><td class="right">{{ number_format($totalPagu, 0, ',', '.') }}</td><td class="right">{{ number_format($totalRealisasi, 0, ',', '.') }}</td><td class="right">{{ number_format($totalSisa, 0, ',', '.') }}</td><td class="center">{{ number_format($totalPersen, 1, ',', '.') }}%</td></tr>
            @endif
        </tbody>
    </table>
    <table class="signature"><tr><td>Mengetahui,<br>Kepala Sekolah<div class="sign-space"></div><strong>{{ $sekolah->nama_kepala_sekolah ?? '........................................' }}</strong><br>NIP. {{ $sekolah->nip_kepala_sekolah ?? '-' }}</td><td>{{ $sekolah->kota ?? '........................' }}, {{ now()->format('d-m-Y') }}<br>Bendahara<div class="sign-space"></div><strong>{{ $sekolah->nama_bendahara ?? '........................................' }}</strong><br>NIP. {{ $sekolah->nip_bendahara ?? '-' }}</td></tr></table>
    <div class="footer">Dokumen laporan realisasi sekolah &nbsp;|&nbsp; Dicetak {{ now()->format('d-m-Y H:i') }}</div>
</body>
</html>
