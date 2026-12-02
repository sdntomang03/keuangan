<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Laporan SPJ dan Pajak</title>
    <style>
        @page {
            margin: 18mm 12mm 22mm;
        }

        body {
            color: #1f2937;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 9px;
            line-height: 1.35;
            margin: 0;
        }

        .report-heading {
            border-bottom: 2px solid #17365d;
            margin: 0 0 10px;
            padding: 5px 0 8px;
            text-align: center;
        }

        .report-heading h1 {
            color: #17365d;
            font-size: 14px;
            letter-spacing: 0.4px;
            margin: 0 0 3px;
            text-transform: uppercase;
        }

        .report-heading p {
            color: #4b5563;
            font-size: 9px;
            margin: 0;
        }

        .report-meta,
        .summary-table,
        .report-table,
        .signature-table {
            border-collapse: collapse;
            width: 100%;
        }

        .report-meta {
            margin: 0 0 9px;
        }

        .report-meta td {
            background: #f3f6fa;
            border: 1px solid #d5dde7;
            padding: 5px 7px;
            width: 25%;
        }

        .meta-label {
            color: #64748b;
            display: block;
            font-size: 7px;
            font-weight: bold;
            margin-bottom: 2px;
            text-transform: uppercase;
        }

        .meta-value {
            color: #1f2937;
            font-weight: bold;
        }

        .summary-table {
            margin-bottom: 10px;
        }

        .summary-table td {
            background: #eaf0f6;
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            text-align: right;
            width: 33.33%;
        }

        .summary-label {
            color: #475569;
            display: block;
            font-size: 7px;
            font-weight: bold;
            margin-bottom: 2px;
            text-align: left;
            text-transform: uppercase;
        }

        .summary-value {
            color: #17365d;
            font-size: 10px;
            font-weight: bold;
        }

        .report-table {
            font-size: 8px;
            margin-bottom: 12px;
        }

        .report-table thead {
            display: table-header-group;
        }

        .report-table th {
            background: #365f91;
            border: 1px solid #24476b;
            color: #fff;
            font-size: 7.5px;
            font-weight: bold;
            padding: 5px 4px;
            text-align: center;
            vertical-align: middle;
        }

        .report-table td {
            border: 1px solid #d5dde7;
            padding: 4px;
            vertical-align: top;
        }

        .report-table tbody tr:nth-child(even) td {
            background: #f7f9fc;
        }

        .report-table .col-no {
            text-align: center;
            width: 22px;
        }

        .report-table .col-date {
            text-align: center;
            white-space: nowrap;
            width: 58px;
        }

        .report-table .col-proof {
            width: 78px;
        }

        .report-table .col-vendor {
            width: 100px;
        }

        .report-table .col-description {
            width: auto;
        }

        .report-table .col-money {
            text-align: right;
            white-space: nowrap;
            width: 78px;
        }

        .proof-number {
            font-weight: bold;
        }

        .account-code {
            color: #64748b;
            display: block;
            font-size: 7px;
            margin-top: 2px;
        }

        .report-table .empty-row td {
            color: #64748b;
            font-style: italic;
            padding: 14px;
            text-align: center;
        }

        .report-table tfoot td {
            background: #dce6f1;
            border-bottom: 2px solid #17365d;
            border-top: 2px solid #17365d;
            color: #17365d;
            font-weight: bold;
        }

        .total-label {
            text-align: right;
            text-transform: uppercase;
        }

        .signature-wrap {
            page-break-inside: avoid;
            margin: 18px 0 0;
        }

        .signature-table td {
            padding: 0 16px;
            text-align: center;
            vertical-align: top;
            width: 50%;
        }

        .signature-title {
            margin: 0;
        }

        .signature-space {
            height: 48px;
        }

        .signature-name {
            font-weight: bold;
            text-decoration: underline;
        }

        .signature-table p {
            margin: 2px 0;
        }

        .page-footer {
            border-top: 1px solid #cbd5e1;
            bottom: -13mm;
            color: #64748b;
            font-size: 7px;
            left: 0;
            position: fixed;
            right: 0;
            text-align: right;
        }

        .page-number:after {
            content: "Halaman " counter(page);
        }
    </style>
</head>

<body>
    <x-kop :sekolah="$sekolah" />

    <div class="report-heading">
        <h1>Rekapitulasi Realisasi Belanja dan Pemotongan Pajak</h1>
    </div>

    <table class="report-meta">
        <tr>
            <td>
                <span class="meta-label">Satuan Pendidikan</span>
                <span class="meta-value">{{ $sekolah->nama_sekolah }}</span>
            </td>
            <td>
                <span class="meta-label">NPSN</span>
                <span class="meta-value">{{ $sekolah->npsn ?: '-' }}</span>
            </td>
            <td>
                <span class="meta-label">Tahun Anggaran</span>
                <span class="meta-value">{{ $anggaran->tahun }}</span>
            </td>
            <td>
                <span class="meta-label">Sumber Dana / Periode</span>
                <span class="meta-value">{{ strtoupper($anggaran->singkatan) }} / Triwulan {{ $sekolah->triwulan_aktif
                    }}</span>
            </td>
        </tr>
        <tr>
            <td colspan="4">
                <span class="meta-label">Filter Kode Rekening</span>
                <span class="meta-value">
                    @forelse($kodeRekeningTerpilih as $korek)
                    {{ $korek->kode }} — {{ $korek->singkat ?: $korek->ket }}@if(!$loop->last), @endif
                    @empty
                    Semua kode rekening
                    @endforelse
                </span>
            </td>
        </tr>
    </table>

    <table class="summary-table">
        <tr>
            <td>
                <span class="summary-label">Total SPJ (Bruto)</span>
                <span class="summary-value">Rp {{ number_format($totals['bruto'], 0, ',', '.') }}</span>
            </td>
            <td>
                <span class="summary-label">Total Potongan Pajak</span>
                <span class="summary-value">Rp {{ number_format(array_sum($totals['pajak']), 0, ',', '.') }}</span>
            </td>
            <td>
                <span class="summary-label">Total Bersih (Netto)</span>
                <span class="summary-value">Rp {{ number_format($totals['netto'], 0, ',', '.') }}</span>
            </td>
        </tr>
    </table>

    <table class="report-table">
        <thead>
            <tr>
                <th class="col-no">No.</th>
                <th class="col-date">Tanggal</th>
                <th class="col-proof">No. Bukti / Rekening</th>
                <th class="col-vendor">Nama Rekanan</th>
                <th class="col-description">Uraian Belanja</th>
                <th class="col-money">SPJ Bruto<br>(Rp)</th>

                @foreach($pajakUnik as $pajak)
                <th class="col-money">{{ $pajak }}<br>(Rp)</th>
                @endforeach

                <th class="col-money">SPJ Netto<br>(Rp)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($mappedData as $index => $row)
            <tr>
                <td class="col-no">{{ $index + 1 }}</td>
                <td class="col-date">{{ \Carbon\Carbon::parse($row['tanggal'])->format('d/m/Y') }}</td>
                <td class="col-proof">
                    <span class="proof-number">{{ $row['no_bukti'] ?? '-' }}</span>
                    <span class="account-code">{{ $row['korek'] }}</span>
                </td>
                <td>{{ $row['rekanan'] }}</td>
                <td>{{ $row['uraian'] }}</td>
                <td class="col-money">{{ number_format($row['bruto'], 0, ',', '.') }}</td>

                @foreach($pajakUnik as $pajak)
                <td class="col-money">
                    {{ $row['pajak'][$pajak] > 0 ? number_format($row['pajak'][$pajak], 0, ',', '.') : '-' }}
                </td>
                @endforeach

                <td class="col-money">{{ number_format($row['netto'], 0, ',', '.') }}</td>
            </tr>
            @empty
            <tr class="empty-row">
                <td colspan="{{ 7 + count($pajakUnik) }}">Tidak ada transaksi SPJ pada periode ini.</td>
            </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="5" class="total-label">Grand Total</td>
                <td class="col-money">{{ number_format($totals['bruto'], 0, ',', '.') }}</td>

                @foreach($pajakUnik as $pajak)
                <td class="col-money">{{ number_format($totals['pajak'][$pajak], 0, ',', '.') }}</td>
                @endforeach

                <td class="col-money">{{ number_format($totals['netto'], 0, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>

    <div class="signature-wrap">
        <table class="signature-table">
            <tr>
                <td>
                    <p class="signature-title">Mengetahui,</p>
                    <p>Kepala Sekolah</p>
                    <div class="signature-space"></div>
                    <p class="signature-name">{{ $sekolah->nama_kepala_sekolah }}</p>
                    <p>NIP. {{ $sekolah->nip_kepala_sekolah }}</p>
                </td>
                <td>
                    <p>{{ $sekolah->kota ?: 'Jakarta' }}, {{ now()->translatedFormat('d F Y') }}</p>
                    <p>Bendahara Sekolah</p>
                    <div class="signature-space"></div>
                    <p class="signature-name">{{ $sekolah->nama_bendahara ?: $sekolah->nama_pengurus_barang }}</p>
                    <p>NIP. {{ $sekolah->nip_bendahara ?: $sekolah->nip_pengurus_barang }}</p>
                </td>
            </tr>
        </table>
    </div>

    <div class="page-footer">Laporan SPJ dan Pajak &nbsp;|&nbsp; <span class="page-number"></span></div>
</body>

</html>