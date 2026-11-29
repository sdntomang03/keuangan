<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 24px 28px 42px; }
        body { font-family: DejaVu Sans, sans-serif; color: #172033; font-size: 8px; }
        .header { text-align: center; border-bottom: 2px solid #26364a; padding-bottom: 9px; margin-bottom: 14px; }
        .school { font-size: 14px; font-weight: bold; text-transform: uppercase; margin: 0 0 3px; }
        .report { font-size: 11px; font-weight: bold; text-transform: uppercase; margin: 4px 0; }
        .meta { color: #4b5563; font-size: 8px; margin: 2px 0; }
        table { width: 100%; border-collapse: collapse; }
        thead { display: table-header-group; }
        th { background: #e8edf3; color: #172033; font-weight: bold; }
        th, td { border: 1px solid #aeb8c4; padding: 4px 3px; vertical-align: top; }
        .center { text-align: center; }
        .right { text-align: right; white-space: nowrap; }
        .activity td { background: #dce5ef; font-weight: bold; color: #18324f; }
        .subtotal td { background: #edf2f7; font-weight: bold; }
        .grand td { background: #26364a; color: #fff; font-weight: bold; }
        .muted { color: #667085; font-size: 7px; }
        tr { page-break-inside: avoid; }
        .empty { text-align: center; padding: 18px; color: #667085; }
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
        <p class="report">Rincian Anggaran Per Kode Rekening</p>
        <p class="meta">Tahun Anggaran {{ $anggaran->tahun }} &nbsp;|&nbsp; {{ $anggaran->nama_anggaran }} &nbsp;|&nbsp; Tampilan {{ $tampilan === 'triwulan' ? 'Triwulan' : 'Bulanan' }}</p>
    </div>

    @php
        $columns = $tampilan === 'triwulan' ? 6 : 14;
        $monthsByQuarter = [1 => [1, 2, 3], 2 => [4, 5, 6], 3 => [7, 8, 9], 4 => [10, 11, 12]];
        $allItems = $dataRkas->flatten(2);
    @endphp
    <table>
        <thead>
            <tr>
                <th rowspan="2">Kegiatan / Kode Rekening</th>
                <th rowspan="2" class="right">Total Anggaran (Rp)</th>
                <th colspan="{{ $tampilan === 'triwulan' ? 4 : 12 }}" class="center">
                    {{ $tampilan === 'triwulan' ? 'Realisasi AKB Per Triwulan' : 'Realisasi AKB Per Bulan' }}
                </th>
            </tr>
            <tr>
                @if($tampilan === 'triwulan')
                    @foreach(['TW 1', 'TW 2', 'TW 3', 'TW 4'] as $label)
                        <th class="center">{{ $label }}</th>
                    @endforeach
                @else
                    @foreach(['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'] as $label)
                        <th class="center">{{ $label }}</th>
                    @endforeach
                @endif
            </tr>
        </thead>
        <tbody>
            @forelse($dataRkas as $idbl => $groupsByKorek)
                @php $itemsInActivity = $groupsByKorek->flatten(); @endphp
                <tr class="activity">
                    <td colspan="{{ $columns }}">KEGIATAN: {{ $itemsInActivity->first()->kegiatan->namagiat ?? 'Kegiatan #'.$idbl }}</td>
                </tr>
                @foreach($groupsByKorek as $kodeakun => $items)
                    @php
                        $first = $items->first();
                        $monthly = $tampilan === 'triwulan'
                            ? collect($monthsByQuarter)->map(fn ($months) => $items->flatMap->akbrincis->whereIn('bulan', $months)->sum('nominal'))->all()
                            : collect(range(1, 12))->map(fn ($month) => $items->flatMap->akbrincis->where('bulan', $month)->sum('nominal'))->all();
                    @endphp
                    <tr>
                        <td>{{ $first->korek->kode ?? $kodeakun }} - {{ $first->korek->ket ?? ($first->namaakun ?? 'Rekening Tidak Terdefinisi') }}</td>
                        <td class="right">{{ number_format($items->sum('totalharga'), 0, ',', '.') }}</td>
                        @foreach($monthly as $amount)
                            <td class="right">{{ $amount > 0 ? number_format($amount, 0, ',', '.') : '-' }}</td>
                        @endforeach
                    </tr>
                @endforeach
                <tr class="subtotal">
                    <td>Jumlah Per Kegiatan</td>
                    <td class="right">{{ number_format($itemsInActivity->sum('totalharga'), 0, ',', '.') }}</td>
                    @if($tampilan === 'triwulan')
                        @foreach($monthsByQuarter as $months)
                            <td class="right">{{ number_format($itemsInActivity->flatMap->akbrincis->whereIn('bulan', $months)->sum('nominal'), 0, ',', '.') }}</td>
                        @endforeach
                    @else
                        @foreach(range(1, 12) as $month)
                            <td class="right">{{ number_format($itemsInActivity->flatMap->akbrincis->where('bulan', $month)->sum('nominal'), 0, ',', '.') }}</td>
                        @endforeach
                    @endif
                </tr>
            @empty
                <tr><td colspan="{{ $columns }}" class="empty">Data anggaran tidak tersedia.</td></tr>
            @endforelse
            @if($allItems->isNotEmpty())
                <tr class="grand">
                    <td>Grand Total</td>
                    <td class="right">{{ number_format($allItems->sum('totalharga'), 0, ',', '.') }}</td>
                    @if($tampilan === 'triwulan')
                        @foreach($monthsByQuarter as $months)
                            <td class="right">{{ number_format($allItems->flatMap->akbrincis->whereIn('bulan', $months)->sum('nominal'), 0, ',', '.') }}</td>
                        @endforeach
                    @else
                        @foreach(range(1, 12) as $month)
                            <td class="right">{{ number_format($allItems->flatMap->akbrincis->where('bulan', $month)->sum('nominal'), 0, ',', '.') }}</td>
                        @endforeach
                    @endif
                </tr>
            @endif
        </tbody>
    </table>
    <div class="footer">Dicetak {{ now()->format('d-m-Y H:i') }} &nbsp;|&nbsp; RKAS {{ $anggaran->tahun }}</div>
</body>
</html>
