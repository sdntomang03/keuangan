<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 34px 42px 52px; }
        body { font-family: DejaVu Sans, sans-serif; color: #172033; font-size: 10px; }
        .header { text-align: center; border-bottom: 2px solid #26364a; margin-bottom: 20px; padding-bottom: 10px; }
        .school { font-size: 15px; font-weight: bold; text-transform: uppercase; margin: 0 0 4px; }
        .meta { font-size: 9px; color: #475467; margin: 3px 0; }
        .title { font-size: 12px; font-weight: bold; text-transform: uppercase; margin: 6px 0; }
        .summary { width: 100%; margin-bottom: 16px; }
        .summary td { width: 33.3%; border: 1px solid #b8c2ce; background: #f3f6f9; padding: 9px 10px; }
        .label { font-size: 8px; color: #475467; text-transform: uppercase; font-weight: bold; }
        .value { font-size: 12px; color: #18324f; font-weight: bold; margin-top: 4px; }
        table.report { width: 100%; border-collapse: collapse; }
        thead { display: table-header-group; }
        th { background: #e8edf3; font-weight: bold; color: #26364a; text-transform: uppercase; }
        th, td { border: 1px solid #aeb8c4; padding: 8px 7px; vertical-align: top; }
        .right { text-align: right; white-space: nowrap; }
        .center { text-align: center; }
        tfoot td { background: #26364a; color: #fff; font-weight: bold; }
        .empty { text-align: center; color: #667085; padding: 18px; }
        tr { page-break-inside: avoid; }
        .signature { width: 100%; margin-top: 40px; page-break-inside: avoid; text-align: center; }
        .signature td { width: 50%; border: 0; padding: 2px; }
        .sign-space { height: 50px; }
        .footer { position: fixed; bottom: -30px; left: 0; right: 0; border-top: 1px solid #b8c2ce; padding-top: 6px; color: #667085; font-size: 8px; }
    </style>
</head>
<body>
    @php
        $totalDipungut = collect($rekap)->sum('dipungut');
        $totalDisetor = collect($rekap)->sum('disetor');
        $totalSisa = collect($rekap)->sum('sisa');
    @endphp
    <div class="header">
        <p class="school">{{ $sekolah->nama_sekolah ?? 'Nama Sekolah' }}</p>
        <p class="meta">@if($sekolah?->npsn) NPSN {{ $sekolah->npsn }} @endif @if($sekolah?->alamat) &nbsp;|&nbsp; {{ $sekolah->alamat }}{{ $sekolah->kota ? ', '.$sekolah->kota : '' }} @endif</p>
        <p class="title">Rekapitulasi Penerimaan dan Penyetoran Pajak</p>
        <p class="meta">{{ $anggaran->nama_anggaran }} &nbsp;|&nbsp; Tahun Anggaran {{ $anggaran->tahun }}</p>
        <p class="meta">Periode: {{ $periodeText }}</p>
    </div>
    <table class="summary">
        <tr>
            <td><div class="label">Total Pajak Dipungut</div><div class="value">Rp {{ number_format($totalDipungut, 0, ',', '.') }}</div></td>
            <td><div class="label">Total Pajak Disetor</div><div class="value">Rp {{ number_format($totalDisetor, 0, ',', '.') }}</div></td>
            <td><div class="label">Sisa Belum Disetor</div><div class="value">Rp {{ number_format($totalSisa, 0, ',', '.') }}</div></td>
        </tr>
    </table>
    <table class="report">
        <thead><tr><th class="center" style="width:8%">No.</th><th>Jenis Pajak</th><th class="right">Total Dipungut (Rp)</th><th class="right">Total Disetor (Rp)</th><th class="right">Sisa Belum Disetor (Rp)</th></tr></thead>
        <tbody>
            @forelse($rekap as $item)
                <tr><td class="center">{{ $loop->iteration }}</td><td><strong>{{ $item['nama_pajak'] }}</strong></td><td class="right">{{ number_format($item['dipungut'], 0, ',', '.') }}</td><td class="right">{{ number_format($item['disetor'], 0, ',', '.') }}</td><td class="right">{{ number_format($item['sisa'], 0, ',', '.') }}</td></tr>
            @empty
                <tr><td colspan="5" class="empty">Belum ada data rekap pajak pada periode ini.</td></tr>
            @endforelse
        </tbody>
        @if(count($rekap))
            <tfoot><tr><td colspan="2" class="center">TOTAL KESELURUHAN</td><td class="right">{{ number_format($totalDipungut, 0, ',', '.') }}</td><td class="right">{{ number_format($totalDisetor, 0, ',', '.') }}</td><td class="right">{{ number_format($totalSisa, 0, ',', '.') }}</td></tr></tfoot>
        @endif
    </table>
    <table class="signature"><tr><td>Mengetahui,<br>Kepala Sekolah<div class="sign-space"></div><strong>{{ $sekolah->nama_kepala_sekolah ?? '........................................' }}</strong><br>NIP. {{ $sekolah->nip_kepala_sekolah ?? '-' }}</td><td>{{ $sekolah->kota ?? '........................' }}, {{ now()->format('d-m-Y') }}<br>Bendahara<div class="sign-space"></div><strong>{{ $sekolah->nama_bendahara ?? '........................................' }}</strong><br>NIP. {{ $sekolah->nip_bendahara ?? '-' }}</td></tr></table>
    <div class="footer">Dokumen rekapitulasi pajak sekolah &nbsp;|&nbsp; Dicetak {{ now()->format('d-m-Y H:i') }}</div>
</body>
</html>
