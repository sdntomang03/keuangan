<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 24px 25px 42px; }
        body { font-family: DejaVu Sans, sans-serif; color: #172033; font-size: 7.5px; }
        .header { text-align: center; border-bottom: 2px solid #26364a; padding-bottom: 8px; margin-bottom: 12px; }
        .school { font-size: 13px; font-weight: bold; text-transform: uppercase; margin: 0 0 3px; }
        .title { font-size: 11px; font-weight: bold; text-transform: uppercase; margin: 4px 0; }
        .meta { color: #4b5563; font-size: 8px; margin: 2px 0; }
        table { width: 100%; border-collapse: collapse; }
        thead { display: table-header-group; }
        th { background: #e8edf3; color: #172033; font-weight: bold; }
        th, td { border: 1px solid #aeb8c4; padding: 3px 2px; vertical-align: top; }
        .center { text-align: center; }
        .right { text-align: right; white-space: nowrap; }
        .activity td { background: #dce5ef; color: #18324f; font-weight: bold; }
        .account td { background: #f0f3f7; color: #344054; font-weight: bold; }
        .subtotal td { background: #e8eef5; font-weight: bold; }
        .grand td { background: #26364a; color: #fff; font-weight: bold; }
        .component { font-weight: bold; }
        .spec { color: #667085; font-size: 6.5px; font-style: italic; margin-top: 2px; }
        .empty { text-align: center; padding: 18px; color: #667085; }
        tr { page-break-inside: avoid; }
        .footer { position: fixed; bottom: -25px; left: 0; right: 0; border-top: 1px solid #aeb8c4; padding-top: 5px; color: #667085; font-size: 7px; }
    </style>
</head>
<body>
    @php
        $monthsByQuarter = [1 => [1, 2, 3], 2 => [4, 5, 6], 3 => [7, 8, 9], 4 => [10, 11, 12]];
        $targetMonths = $filterTw ? $monthsByQuarter[$filterTw] : range(1, 12);
        $targetQuarters = $filterTw ? [$filterTw] : [1, 2, 3, 4];
        $precision = $jenisNilai === 'volume' ? 2 : 0;
        $labelValue = $jenisNilai === 'volume' ? 'Volume AKB' : 'Nominal AKB';
        $filteredRkas = $dataRkas->filter(fn ($item) => $item->akbrincis->contains(fn ($rinci) => in_array($rinci->bulan, $targetMonths)));
        $groupedRkas = $filteredRkas->groupBy('idbl');
        $columns = 4 + ($tampilan === 'triwulan' ? count($targetQuarters) : count($targetMonths));
    @endphp
    <div class="header">
        <p class="school">{{ $sekolah->nama_sekolah ?? 'Nama Sekolah' }}</p>
        @if($sekolah?->npsn || $sekolah?->alamat)
            <p class="meta">
                @if($sekolah->npsn) NPSN {{ $sekolah->npsn }} @endif
                @if($sekolah->alamat) &nbsp;|&nbsp; {{ $sekolah->alamat }}{{ $sekolah->kota ? ', '.$sekolah->kota : '' }} @endif
            </p>
        @endif
        <p class="title">Rincian Per Komponen Anggaran Kas</p>
        <p class="meta">Tahun Anggaran {{ $anggaran->tahun }} &nbsp;|&nbsp; {{ $anggaran->nama_anggaran }} &nbsp;|&nbsp; {{ $labelValue }} &nbsp;|&nbsp; {{ $filterTw ? 'Triwulan '.$filterTw : 'Setahun Penuh' }}</p>
    </div>
    <table>
        <thead>
            <tr>
                <th rowspan="2" style="width:28%">Komponen dan Spesifikasi</th>
                <th rowspan="2" style="width:6%">Satuan</th>
                <th rowspan="2" class="right" style="width:9%">Harga Satuan (Rp)</th>
                <th rowspan="2" class="right" style="width:9%">{{ $labelValue }} Setahun</th>
                <th colspan="{{ $tampilan === 'triwulan' ? count($targetQuarters) : count($targetMonths) }}" class="center">
                    {{ $tampilan === 'triwulan' ? 'Alokasi Per Triwulan' : 'Alokasi Per Bulan' }}
                </th>
            </tr>
            <tr>
                @if($tampilan === 'triwulan')
                    @foreach($targetQuarters as $quarter)<th class="center">TW {{ $quarter }}</th>@endforeach
                @else
                    @foreach($targetMonths as $month)
                        <th class="center">{{ \Carbon\Carbon::create()->month($month)->translatedFormat('M') }}</th>
                    @endforeach
                @endif
            </tr>
        </thead>
        <tbody>
            @forelse($groupedRkas as $idbl => $itemsByActivity)
                @php
                    $activityName = $itemsByActivity->first()->kegiatan->namagiat ?? 'Kegiatan Tidak Terdefinisi';
                    $groupedByAccount = $itemsByActivity->groupBy(fn ($item) => $item->korek->kode ?? '-');
                @endphp
                <tr class="activity"><td colspan="{{ $columns }}">KEGIATAN: {{ $activityName }}</td></tr>
                @foreach($groupedByAccount as $accountCode => $itemsByAccount)
                    @php $accountName = $itemsByAccount->first()->korek->ket ?? 'Rekening Tidak Terdefinisi'; @endphp
                    <tr class="account"><td colspan="{{ $columns }}">REKENING: {{ $accountCode }} - {{ $accountName }}</td></tr>
                    @foreach($itemsByAccount as $item)
                        <tr>
                            <td><div class="component">{{ $item->namakomponen }}</div><div class="spec">Spesifikasi: {{ $item->spek ?: '-' }}</div></td>
                            <td class="center">{{ $item->satuan ?: '-' }}</td>
                            <td class="right">{{ number_format($item->hargasatuan, 0, ',', '.') }}</td>
                            <td class="right"><strong>{{ number_format($item->total_akb_setahun, $precision, ',', '.') }}</strong></td>
                            @if($tampilan === 'triwulan')
                                @foreach($targetQuarters as $quarter)
                                    @php $value = $item->{'tw_'.$quarter}; @endphp
                                    <td class="right">{{ $value > 0 ? number_format($value, $precision, ',', '.') : '-' }}</td>
                                @endforeach
                            @else
                                @foreach($targetMonths as $month)
                                    @php $value = $item->{'bln_'.$month}; @endphp
                                    <td class="right">{{ $value > 0 ? number_format($value, $precision, ',', '.') : '-' }}</td>
                                @endforeach
                            @endif
                        </tr>
                    @endforeach
                @endforeach
                @if($jenisNilai !== 'volume')
                    <tr class="subtotal">
                        <td colspan="3" class="right">Subtotal Kegiatan</td>
                        <td class="right">{{ number_format($itemsByActivity->sum('total_akb_setahun'), $precision, ',', '.') }}</td>
                        @if($tampilan === 'triwulan')
                            @foreach($targetQuarters as $quarter)<td class="right">{{ number_format($itemsByActivity->sum('tw_'.$quarter), $precision, ',', '.') }}</td>@endforeach
                        @else
                            @foreach($targetMonths as $month)<td class="right">{{ number_format($itemsByActivity->sum('bln_'.$month), $precision, ',', '.') }}</td>@endforeach
                        @endif
                    </tr>
                @endif
            @empty
                <tr><td colspan="{{ $columns }}" class="empty">Tidak ada data untuk periode terpilih.</td></tr>
            @endforelse
            @if($filteredRkas->isNotEmpty() && $jenisNilai !== 'volume')
                <tr class="grand">
                    <td colspan="3" class="right">Grand Total Keseluruhan</td>
                    <td class="right">{{ number_format($filteredRkas->sum('total_akb_setahun'), $precision, ',', '.') }}</td>
                    @if($tampilan === 'triwulan')
                        @foreach($targetQuarters as $quarter)<td class="right">{{ number_format($filteredRkas->sum('tw_'.$quarter), $precision, ',', '.') }}</td>@endforeach
                    @else
                        @foreach($targetMonths as $month)<td class="right">{{ number_format($filteredRkas->sum('bln_'.$month), $precision, ',', '.') }}</td>@endforeach
                    @endif
                </tr>
            @endif
        </tbody>
    </table>
    <div class="footer">Dicetak {{ now()->format('d-m-Y H:i') }} &nbsp;|&nbsp; Anggaran Kas {{ $anggaran->tahun }}</div>
</body>
</html>
