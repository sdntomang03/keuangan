<?php

namespace App\Exports;

use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class SingleBelanjaSheet implements FromCollection, WithColumnWidths, WithEvents, WithHeadings, WithMapping, WithTitle
{
    protected $belanja;

    protected $sumberDana;

    protected $rowNumber = 0;

    public function __construct($belanja, $sumberDana = null)
    {
        $this->belanja = $belanja;
        $this->sumberDana = $sumberDana ?? $belanja->anggaran?->singkatan ?? '-';
        $this->rowNumber = 0;
    }

    public function collection()
    {
        return $this->belanja->rincis;
    }

    public function title(): string
    {
        $rekananName = $this->belanja->rekanan->nama_rekanan ?? '-';
        $name = $rekananName.'-'.$this->belanja->korek->singkat.'-'.$this->belanja->no_bukti;

        // 2. Bersihkan karakter yang dilarang oleh Excel
        $cleanName = str_replace(['/', '\\', '*', ':', '?', '[', ']'], '-', $name);

        // 3. Potong maksimal 31 karakter agar tidak error
        return substr($cleanName, 0, 31);
    }

    public function headings(): array
    {
        return [
            ['URAIAN RINCIAN BELANJA (URK)'],
            ['', 'Nomor Bukti', $this->belanja->no_bukti],
            ['', 'Tanggal', Carbon::parse($this->belanja->tanggal)->translatedFormat('d F Y')],
            ['', 'Rekanan', $this->belanja->rekanan->nama_rekanan ?? '-'],
            ['', 'Kode Rekening', $this->belanja->korek->ket ?? '-'],
            ['', 'Keterangan', $this->belanja->uraian ?? '-'],
            ['SUMBER DANA : '.strtoupper($this->sumberDana)],
            [],
            [],
            ['NO', 'KOMPONEN', 'SPESIFIKASI', 'QTY', 'SATUAN', 'HARGA SATUAN', 'TOTAL HARGA', 'HARGA PENAWARAN'],
        ];
    }

    public function map($rinci): array
    {
        $this->rowNumber++;
        $currentContentRow = 10 + $this->rowNumber;

        return [
            $this->rowNumber,
            $rinci->namakomponen,
            $rinci->spek,
            $rinci->volume,
            $rinci->rkas->satuan ?? $rinci->satuan ?? '-', // Ambil dari RKAS
            $rinci->harga_satuan,
            "=D{$currentContentRow}*F{$currentContentRow}",
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 5,  // No (Kecil)
            'B' => 45, // KOMPONEN (Lebar agar muat banyak teks)
            'C' => 50, // SPESIFIKASI (Lebar)
            'D' => 10, // Qty
            'E' => 15, // Satuan
            'F' => 18, // Harga Satuan
            'G' => 18, // Total Harga
            'H' => 18, // Harga Penawaran
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                // --- 1. CONFIG BARIS ---
                $startDataRow = 11;
                $countData = $this->belanja->rincis->count();
                $lastDataRow = $startDataRow + $countData - 1;
                $currentRow = $lastDataRow + 1;

                // --- 2. STYLE JUDUL ---
                $sheet->mergeCells('A1:H1');
                $sheet->getRowDimension('1')->setRowHeight(35);
                $sheet->getStyle('A1:H1')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 18, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F4E78']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);

                // A. DEFINISI DATA
                $rekanan = $this->belanja->rekanan;
                $namaBank = $rekanan->nama_bank ?? '-';
                $noRekening = $rekanan->nomor_rekening ?? $rekanan->no_rekening ?? '-';
                $npwp = $rekanan->npwp ?? '-';

                $sheet->setCellValueExplicit('C2', (string) $this->belanja->no_bukti, DataType::TYPE_STRING);
                $sheet->setCellValueExplicit('C3', Carbon::parse($this->belanja->tanggal)->translatedFormat('d F Y'), DataType::TYPE_STRING);
                $sheet->setCellValueExplicit('C4', (string) ($rekanan->nama_rekanan ?? '-'), DataType::TYPE_STRING);
                $sheet->setCellValueExplicit('C5', (string) ($this->belanja->korek->ket ?? '-'), DataType::TYPE_STRING);
                $sheet->setCellValueExplicit('C6', (string) ($this->belanja->uraian ?? '-'), DataType::TYPE_STRING);
                $sheet->setCellValueExplicit('C7', strtoupper((string) $this->sumberDana), DataType::TYPE_STRING);

                // B. SET LABEL (KOLOM G)
                $sheet->setCellValue('G2', 'Nama Bank :');
                $sheet->setCellValue('G3', 'No. Rekening :');
                $sheet->setCellValue('G4', 'NPWP :');

                // C. SET DATA SEBAGAI STRING (KOLOM H)
                // Menggunakan setCellValueExplicit agar Excel membacanya sebagai Teks (cegah 0 di depan hilang/ubah jadi e+...)
                $sheet->setCellValueExplicit('H2', $namaBank, DataType::TYPE_STRING);
                $sheet->setCellValueExplicit('H3', $noRekening, DataType::TYPE_STRING);
                $sheet->setCellValueExplicit('H4', $npwp, DataType::TYPE_STRING);

                // D. ATUR ALIGNMENT
                // Kolom G (Label) -> Rata Kanan
                $sheet->getStyle('G2:G4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                // Kolom H (Data) -> Rata Kiri
                $sheet->getStyle('H2:H4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

                // E. ATUR WARNA BACKGROUND (KUNING) & BORDER
                $sheet->getStyle('G2:H4')->applyFromArray([
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'FFFF00'], // Kode Warna Kuning
                    ],
                    // Opsional: Tambah border agar rapi
                    'borders' => [
                        'allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN],
                    ],
                ]);

                $sheet->getStyle('B2:C7')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                $sheet->getStyle('B2:B7')->getNumberFormat()->setFormatCode('@ * ":"');

                // --- 3. FOOTER KALKULASI ---

                // SUBTOTAL
                $sheet->setCellValue("F{$currentRow}", 'Subtotal Belanja');
                $sheet->setCellValue("G{$currentRow}", "=SUM(G{$startDataRow}:G{$lastDataRow})");
                $subtotalRow = $currentRow;
                $currentRow++;

                // PPN
                $sheet->setCellValue("F{$currentRow}", 'PPN');
                $sheet->setCellValue("G{$currentRow}", $this->belanja->ppn ?? 0);
                $ppnRow = $currentRow;
                $currentRow++;

                // NILAI BRUTO (Sesuai Box Biru di Web)
                $brutoRow = $currentRow;
                $sheet->setCellValue("F{$brutoRow}", 'Nilai SPJ (Kwitansi)');
                $sheet->setCellValue("G{$brutoRow}", "=G{$subtotalRow}+G{$ppnRow}");
                $sheet->getStyle("F{$brutoRow}:G{$brutoRow}")->getFont()->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('0000FF'));
                $currentRow++;

                // --- LOOPING RINCIAN POTONGAN PAJAK (PPh) ---
                $firstPphRow = $currentRow;
                $listPajak = $this->belanja->pajaks; // Data dari relasi pajaks.masterPajak
                $pphcek = false;
                if ($listPajak && $listPajak->count() > 0) {
                    foreach ($listPajak as $pajak) {
                        // Mengambil nama dari relasi masterPajak sesuai tampilan web
                        $namaPajak = $pajak->masterPajak->nama_pajak ?? 'Potongan Pajak';
                        if (strtoupper($namaPajak) === 'PPN') {
                            continue;
                        }
                        $sheet->setCellValue("F{$currentRow}", $namaPajak);
                        $sheet->setCellValue("G{$currentRow}", $pajak->nominal);
                        $currentRow++;
                        $pphcek = true;
                    }
                } else {
                    // Jika tidak ada pajak, tampilkan satu baris PPh 0
                    $sheet->setCellValue("F{$currentRow}", 'Total PPh');
                    $sheet->setCellValue("G{$currentRow}", 0);
                    $pphcek = false;
                    $currentRow++;
                }
                $lastPphRow = $currentRow - 1;

                // NETTO / TRANSFER (Sesuai Emerald di Web)
                $transferRow = $currentRow;
                $sheet->setCellValue("F{$transferRow}", 'Transfer Rekanan');
                // Rumus: Bruto dikurangi jumlah seluruh baris pajak di atasnya
                if ($pphcek) {
                    $sheet->setCellValue("G{$transferRow}", "=G{$brutoRow}-SUM(G{$firstPphRow}:G{$lastPphRow})-G{$ppnRow}");
                } else {
                    // Jika hanya ada PPN, langsung kurangi saja tanpa SUM
                    $sheet->setCellValue("G{$transferRow}", "=G{$brutoRow}-G{$ppnRow}");
                }

                // --- 4. FINAL STYLING ---

                // Area Hitam (A-E) mengikuti tinggi footer secara dinamis
                $sheet->mergeCells("A{$subtotalRow}:E{$transferRow}");
                $sheet->getStyle("A{$subtotalRow}:E{$transferRow}")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '000000']],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
                ]);

                // Header Tabel
                $sheet->getStyle('A10:H10')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '333333']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                ]);

                // Pastikan Anda sudah import class Alignment di paling atas file:
                // use PhpOffice\PhpSpreadsheet\Style\Alignment;

                $sheet->getStyle("A10:G{$transferRow}")->applyFromArray([
                    // 1. Setting Border (Kode Lama Anda)
                    'borders' => [
                        'allBorders' => ['borderStyle' => Border::BORDER_THIN],
                    ],

                    // 2. Setting Vertical Align Middle (Baru)
                    'alignment' => [
                        'vertical' => Alignment::VERTICAL_CENTER,
                        // Opsional: Jika ingin teks panjang otomatis turun ke bawah (Wrap Text)
                        'wrapText' => true,
                    ],
                ]);

                $sheet->getStyle("H10:H{$lastDataRow}")->applyFromArray([
                    // 1. Setting Border (Kode Lama Anda)
                    'borders' => [
                        'allBorders' => ['borderStyle' => Border::BORDER_THIN],
                    ],

                    // 2. Setting Vertical Align Middle (Baru)
                    'alignment' => [
                        'vertical' => Alignment::VERTICAL_CENTER,
                        // Opsional: Jika ingin teks panjang otomatis turun ke bawah (Wrap Text)
                        'wrapText' => true,
                    ],
                ]);

                // Format Rupiah & Alignment
                $sheet->getStyle("F10:G{$transferRow}")->getNumberFormat()->setFormatCode('#,##0');
                $sheet->getStyle("F{$subtotalRow}:F{$transferRow}")->getFont()->setBold(true);
                $sheet->getStyle("G{$subtotalRow}:G{$transferRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                // Highlight baris TRANSFER
                $sheet->getStyle("F{$transferRow}:G{$transferRow}")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 12],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D9EAD3']],
                ]);
                // Ambil data surat dari relasi
                $surats = $this->belanja->surats->sortBy('tanggal_surat');

                if ($surats && $surats->count() > 0) {

                    // Beri jarak 2 baris dari tabel transfer
                    $currentRow = $transferRow + 3;
                    $startSuratHeader = $currentRow;

                    // Header Bagian Surat
                    $sheet->setCellValue("A{$currentRow}", 'DAFTAR SURAT DARI SEKOLAH');
                    $sheet->mergeCells("A{$currentRow}:G{$currentRow}");
                    $sheet->getStyle("A{$currentRow}")->applyFromArray([
                        'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '5B5B5B']], // Warna Abu Gelap
                        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                    ]);
                    $currentRow++;

                    // Header Tabel Surat
                    $sheet->setCellValue("A{$currentRow}", 'NO');
                    $sheet->setCellValue("B{$currentRow}", 'JENIS SURAT');

                    $sheet->setCellValue("C{$currentRow}", 'NOMOR SURAT');
                    $sheet->mergeCells("C{$currentRow}:E{$currentRow}"); // Merge kolom Nomor agar lebar

                    $sheet->setCellValue("F{$currentRow}", 'TANGGAL SURAT');
                    $sheet->mergeCells("F{$currentRow}:G{$currentRow}"); // Merge kolom Tanggal

                    // Style Header Tabel Surat
                    $sheet->getStyle("A{$currentRow}:G{$currentRow}")->applyFromArray([
                        'font' => ['bold' => true],
                        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'EFEFEF']],
                    ]);

                    $startSuratRow = $currentRow;
                    $currentRow++;

                    // Mapping Nama Surat
                    $mapJenis = [
                        'PH' => 'Surat Permintaan Harga',
                        'NH' => 'Surat Negosiasi Harga',
                        'SP' => 'Surat Pesanan',
                        'BAPB' => 'Berita Acara Penerimaan Barang',
                        'BAST' => 'Berita Acara Serah Terima',
                    ];
                    $no = 1;
                    // LOOPING SURAT
                    foreach ($surats as $index => $surat) {
                        // --- 1. CETAK BARIS UTAMA SURAT ---
                        $sheet->setCellValue("A{$currentRow}", $no);

                        $kode = $surat->jenis_surat;
                        $jenisLabel = $mapJenis[$kode] ?? $kode;
                        $sheet->setCellValue("B{$currentRow}", $jenisLabel);

                        $sheet->setCellValue("C{$currentRow}", $surat->nomor_surat);
                        $sheet->mergeCells("C{$currentRow}:E{$currentRow}");

                        $tgl = $surat->tanggal_surat ? Carbon::parse($surat->tanggal_surat)->translatedFormat('d F Y') : '-';
                        $sheet->setCellValue("F{$currentRow}", $tgl);
                        $sheet->mergeCells("F{$currentRow}:G{$currentRow}");

                        // Styling Baris Surat Utama (Tebal jika BAPB agar kontras dengan isinya)
                        if ($kode === 'BAPB') {
                            $sheet->getStyle("A{$currentRow}:G{$currentRow}")->getFont()->setBold(true);
                        }

                        // --- 2. LOGIKA KHUSUS BAPB: TAMPILKAN RINCIAN ITEM ---
                        if ($kode === 'BAPB' && $surat->rincis->isNotEmpty()) {

                            foreach ($surat->rincis as $rinci) {
                                $currentRow++; // Turun baris untuk menulis item

                                // Ambil Volume: Prioritas dari Pivot (Parsial), fallback ke Master Belanja
                                $vol = $rinci->pivot->volume ?? $rinci->volume;
                                $sat = $rinci->rkas->satuan ?? $rinci->satuan;
                                $namaBarang = $rinci->namakomponen;

                                // Kosongkan Kolom No & Jenis (A & B) agar terlihat menjorok
                                $sheet->setCellValue("B{$currentRow}", '↳'); // Simbol panah kecil (Opsional)
                                $sheet->getStyle("B{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                                // Tulis Barang di Kolom C (Gabung sampai E)
                                $detailText = "  {$namaBarang}";
                                $sheet->setCellValue("C{$currentRow}", $detailText);
                                $sheet->mergeCells("C{$currentRow}:E{$currentRow}");

                                // Tulis Volume di Kolom F (Gabung sampai G)
                                $sheet->setCellValue("F{$currentRow}", "{$vol} {$sat}");
                                $sheet->mergeCells("F{$currentRow}:G{$currentRow}");

                                // Styling Item (Miring & Warna Abu)
                                $sheet->getStyle("B{$currentRow}:G{$currentRow}")->applyFromArray([
                                    'font' => [
                                        'italic' => true,
                                        'size' => 10,
                                        'color' => ['rgb' => '555555'], // Abu-abu gelap
                                    ],
                                ]);

                                // Rata Kiri untuk Nama Barang
                                $sheet->getStyle("C{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                                // Rata Tengah untuk Volume
                                $sheet->getStyle("F{$currentRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                            }
                        }
                        $no++;
                        $currentRow++; // Lanjut ke row berikutnya untuk surat selanjutnya
                    }

                    $lastSuratRow = $currentRow - 1;

                    // Border Tabel Surat
                    $sheet->getStyle("A{$startSuratRow}:G{$lastSuratRow}")->applyFromArray([
                        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                        'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                    ]);

                    // Rata Tengah untuk No, Jenis, dan Tanggal
                    $sheet->getStyle("A{$startSuratRow}:B{$lastSuratRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("F{$startSuratRow}:G{$lastSuratRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                    // Rata Kiri untuk Nomor Surat
                    $sheet->getStyle("C{$startSuratRow}:E{$lastSuratRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                }

            },
        ];
    }
}
