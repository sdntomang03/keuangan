<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 24px 27px 48px; }
        body { font-family: DejaVu Sans, sans-serif; color: #172033; font-size: 7.5px; }
        .header { text-align: center; border-bottom: 2px solid #26364a; margin-bottom: 12px; padding-bottom: 8px; }
        .school { font-size: 14px; font-weight: bold; text-transform: uppercase; margin: 0 0 3px; }
        .meta { font-size: 8px; color: #475467; margin: 2px 0; }
        .title { font-size: 11px; font-weight: bold; text-transform: uppercase; margin: 5px 0; }
        h3 { font-size: 9px; color: #18324f; text-transform: uppercase; border-bottom: 1px solid #cbd5e1; padding-bottom: 4px; margin: 12px 0 5px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        thead { display: table-header-group; }
        th { background: #e8edf3; font-weight: bold; color: #26364a; }
        th, td { border: 1px solid #aeb8c4; padding: 4px 3px; vertical-align: top; }
        .right { text-align: right; white-space: nowrap; }
        .center { text-align: center; }
        .summary-total td { background: #26364a; color: #fff; font-weight: bold; }
        .type td { background: #dce5ef; color: #18324f; font-weight: bold; }
        .account td { background: #f0f3f7; font-weight: bold; }
        .subtotal td { background: #edf2f7; font-weight: bold; }
        .empty { color: #667085; text-align: center; padding: 12px; }
        tr { page-break-inside: avoid; }
        .signature { margin-top: 20px; page-break-inside: avoid; text-align: center; }
        .signature td { width: 50%; border: 0; padding: 2px; }
        .sign-space { height: 34px; }
        .footer { position: fixed; bottom: -28px; left: 0; right: 0; border-top: 1px solid #b8c2ce; padding-top: 5px; color: #667085; font-size: 7px; }
    </style>
</head>
<body>
    <div class="header">
        <p class="school">{{ $sekolah->nama_sekolah ?? 'Nama Sekolah' }}</p>
        <p class="meta">@if($sekolah?->npsn) NPSN {{ $sekolah->npsn }} @endif @if($sekolah?->alamat) &nbsp;|&nbsp; {{ $sekolah->alamat }}{{ $sekolah->kota ? ', '.$sekolah->kota : '' }} @endif</p>
        <p class="title">Laporan Realisasi Per Jenis Belanja</p>
        <p class="meta">{{ $anggaran->nama_anggaran }} &nbsp;|&nbsp; Tahun Anggaran {{ $anggaran->tahun }} &nbsp;|&nbsp; Periode {{ $periodeText }}</p>
    </div>

    <h3>Ringkasan Realisasi Per Jenis Belanja</h3>
    <table>
        <thead><tr><th>Jenis Belanja</th><th class="right">Pagu Anggaran (Rp)</th><th class="right">Realisasi (Rp)</th><th class="right">Sisa (Rp)</th><th class="right">Realisasi (%)</th></tr></thead>
        <tbody>
            @forelse($rekapJenisBelanja as $item)
                <tr><td>{{ $item['jenis_belanja'] }}</td><td class="right">{{ number_format($item['total_anggaran'], 0, ',', '.') }}</td><td class="right">{{ number_format($item['total_realisasi'], 0, ',', '.') }}</td><td class="right">{{ number_format($item['total_sisa'], 0, ',', '.') }}</td><td class="right">{{ number_format($item['persen_realisasi'], 1, ',', '.') }}%</td></tr>
            @empty
                <tr><td colspan="5" class="empty">Belum ada data rekap untuk periode ini.</td></tr>
            @endforelse
        </tbody>
        @if(count($rekapJenisBelanja))
            <tfoot><tr class="summary-total"><td>GRAND TOTAL</td><td class="right">{{ number_format($grandTotalAnggaran, 0, ',', '.') }}</td><td class="right">{{ number_format($grandTotalRealisasi, 0, ',', '.') }}</td><td class="right">{{ number_format($grandTotalSisa, 0, ',', '.') }}</td><td class="right">{{ number_format($grandPersen, 1, ',', '.') }}%</td></tr></tfoot>
        @endif
    </table>

    <h3>Rincian Komponen Menurut Jenis Belanja</h3>
    <table>
        <thead><tr><th style="width:25%">Komponen / Spesifikasi</th><th class="center" style="width:7%">Satuan</th><th class="center" style="width:10%">Vol. Real / Angg</th><th class="right" style="width:9%">Harga Satuan</th><th class="right" style="width:12%">Pagu (Rp)</th><th class="right" style="width:12%">Realisasi (Rp)</th><th class="right" style="width:12%">Sisa (Rp)</th><th class="center" style="width:8%">Serapan</th></tr></thead>
        <tbody>
            @forelse($dataRkas as $jenisBelanja => $accounts)
                @php
                    $typeItems = $accounts->flatten();
                    $typePagu = $typeItems->sum('total_anggaran');
                    $typeRealisasi = $typeItems->sum('total_realisasi');
                    $typeSisa = $typePagu - $typeRealisasi;
                @endphp
                <tr class="type"><td colspan="4">JENIS BELANJA: {{ $jenisBelanja }}</td><td class="right">{{ number_format($typePagu, 0, ',', '.') }}</td><td class="right">{{ number_format($typeRealisasi, 0, ',', '.') }}</td><td class="right">{{ number_format($typeSisa, 0, ',', '.') }}</td><td class="center">{{ number_format($typePagu > 0 ? ($typeRealisasi / $typePagu) * 100 : 0, 1, ',', '.') }}%</td></tr>
                @foreach($accounts as $kodeakun => $items)
                    @php
                        $first = $items->first();
                        $paguAkun = $items->sum('total_anggaran');
                        $realisasiAkun = $items->sum('total_realisasi');
                    @endphp
                    <tr class="account"><td colspan="8">REKENING: {{ $first->korek->kode ?? $kodeakun }} - {{ $first->korek->uraian_singkat ?? $first->korek->ket ?? 'Tanpa rekening' }}</td></tr>
                    @foreach($items as $item)
                        @php
                            $pagu = $item->total_anggaran ?? 0;
                            $realisasi = $item->total_realisasi ?? 0;
                        @endphp
                        <tr>
                            <td><strong>{{ $item->namakomponen }}</strong><div style="font-size:6.5px;color:#667085">Spesifikasi: {{ $item->spek ?: '-' }}</div></td>
                            <td class="center">{{ $item->satuan ?: '-' }}</td>
                            <td class="center">{{ number_format($item->volume_realisasi ?? 0, 2, ',', '.') }} / {{ number_format($item->total_volume_anggaran ?? 0, 2, ',', '.') }}</td>
                            <td class="right">{{ number_format($item->hargasatuan, 0, ',', '.') }}</td>
                            <td class="right">{{ number_format($pagu, 0, ',', '.') }}</td>
                            <td class="right">{{ number_format($realisasi, 0, ',', '.') }}</td>
                            <td class="right">{{ number_format($pagu - $realisasi, 0, ',', '.') }}</td>
                            <td class="center">{{ number_format($pagu > 0 ? ($realisasi / $pagu) * 100 : 0, 1, ',', '.') }}%</td>
                        </tr>
                    @endforeach
                    <tr class="subtotal"><td colspan="4" class="right">Subtotal Rekening</td><td class="right">{{ number_format($paguAkun, 0, ',', '.') }}</td><td class="right">{{ number_format($realisasiAkun, 0, ',', '.') }}</td><td class="right">{{ number_format($paguAkun - $realisasiAkun, 0, ',', '.') }}</td><td class="center">{{ number_format($paguAkun > 0 ? ($realisasiAkun / $paguAkun) * 100 : 0, 1, ',', '.') }}%</td></tr>
                @endforeach
                @empty
                    <tr><td colspan="8" class="empty">Tidak ada rincian untuk periode terpilih.</td></tr>
                @endforelse
        </tbody>
        @if($dataRkas->isNotEmpty())
            <tfoot><tr class="summary-total"><td colspan="4" class="right">TOTAL KESELURUHAN</td><td class="right">{{ number_format($grandTotalAnggaran, 0, ',', '.') }}</td><td class="right">{{ number_format($grandTotalRealisasi, 0, ',', '.') }}</td><td class="right">{{ number_format($grandTotalSisa, 0, ',', '.') }}</td><td class="center">{{ number_format($grandPersen, 1, ',', '.') }}%</td></tr></tfoot>
        @endif
    </table>
    <table class="signature"><tr><td>Mengetahui,<br>Kepala Sekolah<div class="sign-space"></div><strong>{{ $sekolah->nama_kepala_sekolah ?? '........................................' }}</strong><br>NIP. {{ $sekolah->nip_kepala_sekolah ?? '-' }}</td><td>{{ $sekolah->kota ?? '........................' }}, {{ now()->format('d-m-Y') }}<br>Bendahara<div class="sign-space"></div><strong>{{ $sekolah->nama_bendahara ?? '........................................' }}</strong><br>NIP. {{ $sekolah->nip_bendahara ?? '-' }}</td></tr></table>
    <div class="footer">Dokumen laporan realisasi sekolah &nbsp;|&nbsp; Dicetak {{ now()->format('d-m-Y H:i') }}</div>
</body>
</html>
