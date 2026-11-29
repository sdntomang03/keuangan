<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 24px 32px 42px; }
        body { font-family: DejaVu Sans, sans-serif; color: #172033; font-size: 9px; }
        .header { text-align: center; border-bottom: 2px solid #26364a; padding-bottom: 9px; margin-bottom: 16px; }
        .school { font-size: 14px; font-weight: bold; text-transform: uppercase; margin: 0 0 3px; }
        .title { font-size: 12px; font-weight: bold; text-transform: uppercase; margin: 4px 0; }
        .meta { color: #4b5563; font-size: 8px; margin: 2px 0; }
        .total-box { border: 1px solid #26364a; background: #edf2f7; padding: 8px 11px; margin-bottom: 14px; }
        .total-label { color: #475467; font-size: 8px; text-transform: uppercase; font-weight: bold; }
        .total-value { color: #18324f; font-size: 15px; font-weight: bold; margin-top: 3px; }
        h3 { font-size: 10px; text-transform: uppercase; color: #18324f; margin: 14px 0 5px; border-bottom: 1px solid #cbd5e1; padding-bottom: 4px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 9px; }
        thead { display: table-header-group; }
        th { background: #e8edf3; font-weight: bold; text-transform: uppercase; color: #344054; }
        th, td { border: 1px solid #b8c2ce; padding: 5px 6px; vertical-align: top; }
        .center { text-align: center; }
        .right { text-align: right; white-space: nowrap; }
        tfoot td { background: #edf2f7; font-weight: bold; }
        tr { page-break-inside: avoid; }
        .empty { color: #667085; text-align: center; padding: 12px; }
        .footer { position: fixed; bottom: -25px; left: 0; right: 0; border-top: 1px solid #aeb8c4; padding-top: 5px; color: #667085; font-size: 7px; }
    </style>
</head>
<body>
    <div class="header">
        <p class="school">{{ $sekolah->nama_sekolah ?? 'Nama Sekolah' }}</p>
        @if($sekolah?->npsn || $sekolah?->alamat)
            <p class="meta">
                @if($sekolah->npsn) NPSN {{ $sekolah->npsn }} @endif
                @if($sekolah->alamat) &nbsp;|&nbsp; {{ $sekolah->alamat }}{{ $sekolah->kota ? ', '.$sekolah->kota : '' }} @endif
            </p>
        @endif
        <p class="title">Rekapitulasi Rencana Kegiatan dan Anggaran Sekolah</p>
        <p class="meta">Tahun Anggaran {{ $anggaran->tahun }} &nbsp;|&nbsp; {{ $anggaran->nama_anggaran }} &nbsp;|&nbsp; Periode {{ $periodeText }}</p>
    </div>
    <div class="total-box">
        <div class="total-label">Total Pagu Periode Terpilih</div>
        <div class="total-value">Rp {{ number_format($grandTotalAnggaran, 0, ',', '.') }}</div>
    </div>

    <h3>Rekapitulasi Per Standar Nasional Pendidikan</h3>
    <table>
        <thead><tr><th class="center" style="width:5%">No</th><th>Standar Nasional Pendidikan</th><th class="center" style="width:12%">Jumlah Item</th><th class="right" style="width:22%">Total Pagu (Rp)</th><th class="right" style="width:12%">Proporsi</th></tr></thead>
        <tbody>
            @forelse($rekapSnp as $item)
                @php $percentage = $grandTotalAnggaran > 0 ? ($item->total_anggaran / $grandTotalAnggaran) * 100 : 0; @endphp
                <tr><td class="center">{{ $loop->iteration }}</td><td>{{ $item->uraian }}</td><td class="center">{{ $item->jumlah_item }}</td><td class="right">{{ number_format($item->total_anggaran, 0, ',', '.') }}</td><td class="right">{{ number_format($percentage, 1, ',', '.') }}%</td></tr>
            @empty
                <tr><td colspan="5" class="empty">Data SNP belum tersedia.</td></tr>
            @endforelse
        </tbody>
        @if($rekapSnp->isNotEmpty())
            <tfoot><tr><td colspan="2" class="right">Total</td><td class="center">{{ $rekapSnp->sum('jumlah_item') }}</td><td class="right">{{ number_format($rekapSnp->sum('total_anggaran'), 0, ',', '.') }}</td><td></td></tr></tfoot>
        @endif
    </table>

    <h3>Rekapitulasi Per Kegiatan</h3>
    <table>
        <thead><tr><th class="center" style="width:5%">No</th><th>Uraian Kegiatan</th><th class="center" style="width:12%">Jumlah Item</th><th class="right" style="width:22%">Total Pagu (Rp)</th><th class="right" style="width:12%">Proporsi</th></tr></thead>
        <tbody>
            @forelse($rekapKegiatan as $item)
                @php $percentage = $grandTotalAnggaran > 0 ? ($item->total_anggaran / $grandTotalAnggaran) * 100 : 0; @endphp
                <tr><td class="center">{{ $loop->iteration }}</td><td>{{ $item->uraian }}</td><td class="center">{{ $item->jumlah_item }}</td><td class="right">{{ number_format($item->total_anggaran, 0, ',', '.') }}</td><td class="right">{{ number_format($percentage, 1, ',', '.') }}%</td></tr>
            @empty
                <tr><td colspan="5" class="empty">Data kegiatan belum tersedia.</td></tr>
            @endforelse
        </tbody>
        @if($rekapKegiatan->isNotEmpty())
            <tfoot><tr><td colspan="2" class="right">Total</td><td class="center">{{ $rekapKegiatan->sum('jumlah_item') }}</td><td class="right">{{ number_format($rekapKegiatan->sum('total_anggaran'), 0, ',', '.') }}</td><td></td></tr></tfoot>
        @endif
    </table>

    <h3>Rekapitulasi Per Kode Rekening ({{ $periodeText }})</h3>
    <table>
        <thead><tr><th class="center" style="width:5%">No</th><th>Uraian Kode Rekening</th><th class="center" style="width:12%">Jumlah Item</th><th class="right" style="width:22%">Total Pagu (Rp)</th><th class="right" style="width:12%">Proporsi</th></tr></thead>
        <tbody>
            @forelse($rekapRekening as $item)
                @php $percentage = $grandTotalAnggaran > 0 ? ($item->total_anggaran / $grandTotalAnggaran) * 100 : 0; @endphp
                <tr><td class="center">{{ $loop->iteration }}</td><td>{{ $item->kode }} - {{ $item->uraian }}</td><td class="center">{{ $item->jumlah_item }}</td><td class="right">{{ number_format($item->total_anggaran, 0, ',', '.') }}</td><td class="right">{{ number_format($percentage, 1, ',', '.') }}%</td></tr>
            @empty
                <tr><td colspan="5" class="empty">Data kode rekening belum tersedia.</td></tr>
            @endforelse
        </tbody>
        @if($rekapRekening->isNotEmpty())
            <tfoot><tr><td colspan="2" class="right">Total</td><td class="center">{{ $rekapRekening->sum('jumlah_item') }}</td><td class="right">{{ number_format($rekapRekening->sum('total_anggaran'), 0, ',', '.') }}</td><td></td></tr></tfoot>
        @endif
    </table>

    <h3>Rekap Alokasi Kode Rekening Per Triwulan (Setahun)</h3>
    <table>
        <thead><tr><th class="center" style="width:5%">No</th><th>Uraian Kode Rekening</th><th class="right">TW 1 (Rp)</th><th class="right">TW 2 (Rp)</th><th class="right">TW 3 (Rp)</th><th class="right">TW 4 (Rp)</th><th class="right">Total Setahun (Rp)</th></tr></thead>
        <tbody>
            @forelse($rekapRekeningSemuaTw as $item)
                <tr><td class="center">{{ $loop->iteration }}</td><td>{{ $item->kode }} - {{ $item->uraian }}</td><td class="right">{{ number_format($item->tw1, 0, ',', '.') }}</td><td class="right">{{ number_format($item->tw2, 0, ',', '.') }}</td><td class="right">{{ number_format($item->tw3, 0, ',', '.') }}</td><td class="right">{{ number_format($item->tw4, 0, ',', '.') }}</td><td class="right">{{ number_format($item->total_anggaran, 0, ',', '.') }}</td></tr>
            @empty
                <tr><td colspan="7" class="empty">Data alokasi per triwulan belum tersedia.</td></tr>
            @endforelse
        </tbody>
        @if($rekapRekeningSemuaTw->isNotEmpty())
            <tfoot><tr><td colspan="2" class="right">Grand Total</td><td class="right">{{ number_format($rekapRekeningSemuaTw->sum('tw1'), 0, ',', '.') }}</td><td class="right">{{ number_format($rekapRekeningSemuaTw->sum('tw2'), 0, ',', '.') }}</td><td class="right">{{ number_format($rekapRekeningSemuaTw->sum('tw3'), 0, ',', '.') }}</td><td class="right">{{ number_format($rekapRekeningSemuaTw->sum('tw4'), 0, ',', '.') }}</td><td class="right">{{ number_format($rekapRekeningSemuaTw->sum('total_anggaran'), 0, ',', '.') }}</td></tr></tfoot>
        @endif
    </table>
    <div class="footer">Dicetak {{ now()->format('d-m-Y H:i') }} &nbsp;|&nbsp; RKAS {{ $anggaran->tahun }}</div>
</body>
</html>
