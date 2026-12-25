<?php

namespace App\Http\Controllers;

use App\Exports\BelanjaExport;
use App\Exports\RealisasiJenisBelanjaExport;
use App\Exports\RealisasiKomponenExport;
use App\Exports\RekananMultipleSheetExport;
use App\Exports\SemuaRekananExport;
use App\Models\Belanja;
use App\Models\DasarPajak;
use App\Models\Korek;
use App\Models\Rekanan;
use App\Models\Sekolah;
use App\Services\RealisasiService;
use App\Traits\FinancialContextTrait;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;

class RealisasiController extends Controller
{
    use FinancialContextTrait;

    protected RealisasiService $realisasiService;

    public function __construct(RealisasiService $realisasiService)
    {
        $this->realisasiService = $realisasiService;
    }

    public function komponen(Request $request)
    {
        $anggaran = $request->anggaran_data;
        if (! $anggaran) {
            return redirect()->route('sekolah.index')->with('error', 'Pilih Anggaran Aktif.');
        }

        $sekolah = auth()->user()->sekolah;
        $periode = $request->get('periode', ['tahun']);

        // Parsing periode lewat Trait
        $parsed = $this->parsePeriodeFilter($periode);

        // Ambil data lewat Service
        $dataRkas = $this->realisasiService->getRekapRkas($anggaran->id, $parsed['bulanArray'])
            ->groupBy(['idbl', 'kodeakun']);

        $periodeText = $parsed['periodeText'];

        return view('realisasi.komponen', compact('dataRkas', 'anggaran', 'sekolah', 'periode', 'periodeText'));
    }

    public function pdfKomponen(Request $request)
    {
        $anggaran = $request->anggaran_data;
        if (! $anggaran) {
            return redirect()->route('sekolah.index')->with('error', 'Pilih Anggaran Aktif.');
        }

        $sekolah = auth()->user()->sekolah;
        $periode = $request->get('periode', ['tahun']);
        $parsed = $this->parsePeriodeFilter($periode);
        $dataRkas = $this->realisasiService->getRekapRkas($anggaran->id, $parsed['bulanArray'])
            ->groupBy(['idbl', 'kodeakun']);
        $namaFile = $this->namaFilePdf('Realisasi_Per_Komponen', $anggaran, $parsed['periodeText']);

        return Pdf::loadView('realisasi.pdf_komponen', [
            'dataRkas' => $dataRkas,
            'anggaran' => $anggaran,
            'sekolah' => $sekolah,
            'periodeText' => $parsed['periodeText'],
        ])->setPaper('a4', 'landscape')->download($namaFile);
    }

    public function korek(Request $request)
    {
        $anggaran = $request->anggaran_data;
        if (! $anggaran) {
            return redirect()->route('sekolah.index')->with('error', 'Pilih Anggaran Aktif.');
        }

        $sekolah = auth()->user()->sekolah;
        $periode = $this->normalizeKorekPeriode($request);

        $parsed = $this->parsePeriodeFilter($periode);
        $periodeText = $parsed['periodeText'];
        $persenPpn = DasarPajak::where('nama_pajak', 'PPN')->value('persen') ?? 11;

        // Ambil data lewat Service (aktifkan flag multiplier PPN)
        $dataRkas = $this->realisasiService->getRekapRkas($anggaran->id, $parsed['bulanArray'], true, $persenPpn)
            ->groupBy(['idbl', 'kodeakun']);

        return view('realisasi.korek', compact('dataRkas', 'anggaran', 'periode', 'periodeText', 'persenPpn', 'sekolah'));
    }

    public function pdfKorek(Request $request)
    {
        $anggaran = $request->anggaran_data;
        if (! $anggaran) {
            return redirect()->route('sekolah.index')->with('error', 'Pilih Anggaran Aktif.');
        }

        $sekolah = auth()->user()->sekolah;
        $periode = $this->normalizeKorekPeriode($request);
        $parsed = $this->parsePeriodeFilter($periode);
        $persenPpn = DasarPajak::where('nama_pajak', 'PPN')->value('persen') ?? 11;
        $dataRkas = $this->realisasiService->getRekapRkas($anggaran->id, $parsed['bulanArray'], true, $persenPpn)
            ->groupBy(['idbl', 'kodeakun']);
        $namaFile = $this->namaFilePdf('Realisasi_Per_Korek', $anggaran, $parsed['periodeText']);

        return Pdf::loadView('realisasi.pdf_korek', [
            'dataRkas' => $dataRkas,
            'anggaran' => $anggaran,
            'sekolah' => $sekolah,
            'periodeText' => $parsed['periodeText'],
            'persenPpn' => $persenPpn,
        ])->setPaper('a4', 'landscape')->download($namaFile);
    }

    public function jenisBelanja(Request $request)
    {
        $anggaran = $request->anggaran_data;
        if (! $anggaran) {
            return redirect()->route('sekolah.index')->with('error', 'Pilih Anggaran Aktif.');
        }

        $sekolah = auth()->user()->sekolah;
        $periode = $this->normalizeJenisBelanjaPeriode($request);

        // Parsing periode lewat Trait
        $parsed = $this->parsePeriodeFilter($periode);
        $persenPpn = DasarPajak::where('nama_pajak', 'PPN')->value('persen') ?? 11;

        // Ambil data lewat Service (aktifkan flag multiplier PPN)
        $rawData = $this->realisasiService->getRekapRkas($anggaran->id, $parsed['bulanArray'], true, $persenPpn);
        $rekapJenisBelanja = $this->rekapJenisBelanja($rawData);

        $dataRkas = $rawData->groupBy([
            fn ($item) => strtoupper($item->korek->jenis_belanja ?? 'BELUM DIATUR'),
            'kodeakun',
        ]);

        $grandTotalAnggaran = $rawData->sum('total_anggaran');
        $grandTotalRealisasi = $rawData->sum('total_realisasi');
        $grandTotalSisa = $grandTotalAnggaran - $grandTotalRealisasi;
        $grandPersen = $grandTotalAnggaran > 0 ? ($grandTotalRealisasi / $grandTotalAnggaran) * 100 : 0;

        $periodeText = $parsed['periodeText'];

        return view('realisasi.jenis_belanja', compact(
            'dataRkas', 'rekapJenisBelanja', 'anggaran', 'sekolah', 'periode', 'periodeText',
            'grandTotalAnggaran', 'grandTotalRealisasi', 'grandTotalSisa', 'grandPersen'
        ));
    }

    public function pdfJenisBelanja(Request $request)
    {
        $anggaran = $request->anggaran_data;
        if (! $anggaran) {
            return redirect()->route('sekolah.index')->with('error', 'Pilih Anggaran Aktif.');
        }

        $sekolah = auth()->user()->sekolah;
        $periode = $this->normalizeJenisBelanjaPeriode($request);
        $parsed = $this->parsePeriodeFilter($periode);
        $persenPpn = DasarPajak::where('nama_pajak', 'PPN')->value('persen') ?? 11;
        $rawData = $this->realisasiService->getRekapRkas($anggaran->id, $parsed['bulanArray'], true, $persenPpn);
        $rekapJenisBelanja = $this->rekapJenisBelanja($rawData);
        $dataRkas = $rawData->groupBy([
            fn ($item) => strtoupper($item->korek->jenis_belanja ?? 'BELUM DIATUR'),
            'kodeakun',
        ]);
        $grandTotalAnggaran = $rawData->sum('total_anggaran');
        $grandTotalRealisasi = $rawData->sum('total_realisasi');
        $grandTotalSisa = $grandTotalAnggaran - $grandTotalRealisasi;
        $grandPersen = $grandTotalAnggaran > 0 ? ($grandTotalRealisasi / $grandTotalAnggaran) * 100 : 0;
        $periodeText = $parsed['periodeText'];
        $namaFile = $this->namaFilePdf('Realisasi_Per_Jenis_Belanja', $anggaran, $parsed['periodeText']);

        return Pdf::loadView('realisasi.pdf_jenis_belanja', compact(
            'dataRkas', 'rekapJenisBelanja', 'anggaran', 'sekolah', 'periodeText',
            'grandTotalAnggaran', 'grandTotalRealisasi', 'grandTotalSisa', 'grandPersen'
        ))->setPaper('a4', 'landscape')->download($namaFile);
    }

    private function normalizeKorekPeriode(Request $request): array
    {
        $legacyTw = $request->input('tw');
        $legacyTw = is_string($legacyTw) ? $legacyTw : null;
        $periode = $request->input('periode', $legacyTw
            ? [$legacyTw === 'tahun' ? 'tahun' : 'tw'.$legacyTw]
            : ['tahun']);
        $periode = is_array($periode) ? $periode : [$periode];
        $periode = array_values(array_intersect(
            array_filter($periode, 'is_string'),
            ['tahun', 'tw1', 'tw2', 'tw3', 'tw4']
        ));

        if (empty($periode) || in_array('tahun', $periode, true)) {
            return ['tahun'];
        }

        return $periode;
    }

    private function namaFilePdf(string $judul, $anggaran, string $periode): string
    {
        $namaPeriode = str_replace([' ', ','], ['_', ''], $periode);
        $namaAnggaran = trim((string) $anggaran->singkatan);
        $tahun = (string) $anggaran->tahun;
        if (str_ends_with($namaAnggaran, $tahun)) {
            $namaAnggaran = trim(substr($namaAnggaran, 0, -strlen($tahun)));
        }
        $filename = "{$judul}_{$namaAnggaran}_{$tahun}_{$namaPeriode}.pdf";

        return preg_replace('/[^A-Za-z0-9._-]/', '_', $filename);
    }

    public function exportJenisBelanja(Request $request)
    {
        $anggaran = $request->anggaran_data;
        if (! $anggaran) {
            return redirect()->route('sekolah.index')->with('error', 'Pilih Anggaran Aktif.');
        }

        $sekolah = auth()->user()->sekolah;
        $periode = $this->normalizeJenisBelanjaPeriode($request);
        $parsed = $this->parsePeriodeFilter($periode);
        $persenPpn = DasarPajak::where('nama_pajak', 'PPN')->value('persen') ?? 11;
        $rawData = $this->realisasiService->getRekapRkas($anggaran->id, $parsed['bulanArray'], true, $persenPpn);
        $purchaseDetails = [
            'belanjaRincis' => function ($query) use ($anggaran, $parsed) {
                $query->with('belanja.rekanan')
                    ->whereHas('belanja', fn ($belanjaQuery) => $belanjaQuery->where('anggaran_id', $anggaran->id))
                    ->when($parsed['bulanArray'], fn ($rincianQuery) => $rincianQuery->whereIn('bulan', $parsed['bulanArray']));
            },
        ];
        if ($rawData instanceof EloquentCollection) {
            $rawData->load($purchaseDetails);
        } else {
            $rawData->each(fn ($item) => $item->load($purchaseDetails));
        }
        $rekapJenisBelanja = $this->rekapJenisBelanja($rawData);
        $namaPeriode = str_replace([' ', ','], ['_', ''], $parsed['periodeText']);
        $namaFile = 'Realisasi_Jenis_Belanja_'.$namaPeriode.'.xlsx';

        return Excel::download(
            new RealisasiJenisBelanjaExport($rekapJenisBelanja, $rawData, $anggaran, $sekolah, $parsed['periodeText']),
            $namaFile
        );
    }

    private function normalizeJenisBelanjaPeriode(Request $request): array
    {
        $periode = $request->input('periode', ['tahun']);
        $periode = is_array($periode) ? $periode : [$periode];
        $periode = array_values(array_intersect(
            array_filter($periode, 'is_string'),
            ['tahun', 'tw1', 'tw2', 'tw3', 'tw4']
        ));

        if (empty($periode)) {
            return ['tahun'];
        }

        return in_array('tahun', $periode, true) ? ['tahun'] : $periode;
    }

    private function rekapJenisBelanja($rawData): array
    {
        return $rawData->groupBy(
            fn ($item) => strtoupper($item->korek->jenis_belanja ?? 'BELUM DIATUR')
        )->map(function ($items, $jenisBelanja) {
            $totalAnggaran = $items->sum('total_anggaran');
            $totalRealisasi = $items->sum('total_realisasi');

            return [
                'jenis_belanja' => $jenisBelanja,
                'total_anggaran' => $totalAnggaran,
                'total_realisasi' => $totalRealisasi,
                'total_sisa' => $totalAnggaran - $totalRealisasi,
                'persen_realisasi' => $totalAnggaran > 0 ? ($totalRealisasi / $totalAnggaran) * 100 : 0,
            ];
        })->sortKeys()->values()->all();
    }

    public function exportKomponen(Request $request)
    {
        $anggaran = $request->anggaran_data;
        if (! $anggaran) {
            return redirect()->route('sekolah.index')->with('error', 'Pilih Anggaran Aktif.');
        }

        $sekolah = auth()->user()->sekolah;

        // Parsing periode lewat Trait
        $parsed = $this->parsePeriodeFilter($request->get('periode', ['tahun']));

        // Ambil data lewat Service
        $dataRkas = $this->realisasiService->getRekapRkas($anggaran->id, $parsed['bulanArray'])
            ->groupBy(['idbl', 'keterangan']);

        $namaFile = 'Realisasi_Komponen_'.str_replace([' ', ','], ['_', ''], $parsed['periodeText']).'_'.date('Ymd_His').'.xlsx';

        return Excel::download(new RealisasiKomponenExport($dataRkas, $anggaran, $sekolah, $parsed['periodeText']), $namaFile);
    }

    // ============================================================================
    // Metode Export dan SPJ lainnya tetap menggunakan kueri Belanja dan Rekanan
    // (Bisa dibiarkan seperti asli Anda karena sudah spesifik untuk rekanan/SPJ)
    // ============================================================================

    public function exportExcel(Request $request)
    {
        $anggaran = $request->anggaran_data ?? Auth::user()->sekolah->anggaranAktif;
        if (! $anggaran) {
            return back()->with('error', 'Data anggaran tidak ditemukan.');
        }

        $sekolah = Sekolah::find(auth()->user()->sekolah_id);
        $dataBelanja = Belanja::with(['rekanan', 'rincis.rkas.kegiatan', 'rincis.rkas.korek'])
            ->where('anggaran_id', $anggaran->id)
            ->where('tw', $sekolah->triwulan_aktif)
            ->orderBy('tanggal', 'asc')
            ->orderBy('no_bukti', 'asc')
            ->get();

        $fileName = 'Laporan_Rincian_Belanja_'.strtoupper($anggaran->singkatan).'_'.date('YmdHis').'.xlsx';

        return Excel::download(new BelanjaExport($dataBelanja), $fileName);
    }

    public function rekapPerRekanan(Request $request)
    {
        $anggaran = $request->anggaran_data;
        if (! $anggaran) {
            return redirect()->back()->with('error', 'Silakan pilih Anggaran Aktif terlebih dahulu.');
        }
        $tw = in_array((string) $request->query('tw', 'semua'), ['semua', '1', '2', '3', '4'], true)
            ? (string) $request->query('tw', 'semua')
            : 'semua';

        $dataRekap = Belanja::with('rekanan')
            ->where('anggaran_id', $anggaran->id)
            ->whereNotNull('rekanan_id')
            ->select('rekanan_id')
            ->selectRaw('
                SUM(CASE WHEN tw = 1 THEN (subtotal + ppn) ELSE 0 END) as tw1,
                SUM(CASE WHEN tw = 2 THEN (subtotal + ppn) ELSE 0 END) as tw2,
                SUM(CASE WHEN tw = 3 THEN (subtotal + ppn) ELSE 0 END) as tw3,
                SUM(CASE WHEN tw = 4 THEN (subtotal + ppn) ELSE 0 END) as tw4,
                SUM(subtotal + ppn) as total_setahun
            ')
            ->groupBy('rekanan_id')
            ->get();

        $grandTotal = [
            'tw1' => $dataRekap->sum('tw1'),
            'tw2' => $dataRekap->sum('tw2'),
            'tw3' => $dataRekap->sum('tw3'),
            'tw4' => $dataRekap->sum('tw4'),
            'total' => $dataRekap->sum('total_setahun'),
        ];

        $user = Auth::user();
        $sekolah = $user->sekolah ?? Sekolah::find($user->sekolah_id);

        return view('realisasi.rekanan', compact('dataRekap', 'grandTotal', 'anggaran', 'sekolah', 'tw'));
    }

    public function exportDetailRekanan(Request $request, $id)
    {
        $anggaran = $request->anggaran_data ?? Auth::user()->sekolah->anggaranAktif;
        $tw = in_array((string) $request->query('tw', 'semua'), ['semua', '1', '2', '3', '4'], true)
            ? (string) $request->query('tw', 'semua')
            : 'semua';
        $rekanan = Rekanan::where('sekolah_id', $anggaran->sekolah_id)->findOrFail($id);

        $dataBelanja = Belanja::with(['anggaran', 'korek', 'rekanan', 'rincis.rkas.kegiatan', 'rincis.rkas.korek', 'pajaks.masterPajak'])
            ->where('anggaran_id', $anggaran->id)
            ->where('rekanan_id', $id)
            ->when($tw !== 'semua', fn ($q) => $q->where('tw', $tw))
            ->orderBy('tanggal', 'asc')
            ->orderBy('no_bukti', 'asc')
            ->get();

        if ($dataBelanja->isEmpty()) {
            return back()->with('error', 'Tidak ada data transaksi pada pilihan TW ini.');
        }

        $cleanName = preg_replace('/[^A-Za-z0-9]/', '_', $rekanan->nama_rekanan);
        $twText = $tw === 'semua' ? 'SEMUA_TW' : 'TW_'.$tw;
        $fileName = 'URK_Belanja_'.strtoupper($cleanName).'_'.$twText.'.xlsx';

        return Excel::download(
            new RekananMultipleSheetExport($dataBelanja, $rekanan, $anggaran, $tw),
            $fileName
        );
    }

    public function exportSemuaRekanan(Request $request)
    {
        $anggaran = $request->anggaran_data ?? Auth::user()->sekolah->anggaranAktif;
        $tw = in_array((string) $request->query('tw', 'semua'), ['semua', '1', '2', '3', '4'], true)
            ? (string) $request->query('tw', 'semua')
            : 'semua';

        $daftarRekanan = Rekanan::where('sekolah_id', $anggaran->sekolah_id)
            ->whereHas('belanjas', function ($q) use ($anggaran, $tw) {
                $q->where('anggaran_id', $anggaran->id);
                if ($tw !== 'semua') {
                    $q->where('tw', $tw);
                }
            })
            ->with(['belanjas' => function ($q) use ($anggaran, $tw) {
                $q->where('anggaran_id', $anggaran->id);
                if ($tw !== 'semua') {
                    $q->where('tw', $tw);
                }
                $q->with(['anggaran', 'rekanan', 'korek', 'surats.rincis.rkas', 'rincis.rkas.kegiatan', 'rincis.rkas.korek', 'pajaks.masterPajak'])
                    ->orderBy('tanggal', 'asc')
                    ->orderBy('no_bukti', 'asc');
            }])
            ->get();

        if ($daftarRekanan->isEmpty()) {
            return back()->with('error', 'Tidak ada data transaksi pada pilihan TW ini.');
        }

        $twText = $tw === 'semua' ? 'SEMUA_TW' : 'TW_'.$tw;
        $fileName = 'SELURUH_URK_REKANAN_'.$twText.'.xlsx';

        return Excel::download(
            new SemuaRekananExport($daftarRekanan, $anggaran, $tw),
            $fileName
        );
    }

    private function queryBelanjaSpj($anggaran, $sekolah)
    {
        return Belanja::query()
            ->where('anggaran_id', $anggaran->id)
            ->whereHas('bkus', function ($query) use ($anggaran, $sekolah) {
                $query->where('anggaran_id', $anggaran->id)
                    ->where('tw', $sekolah->triwulan_aktif)
                    ->whereNull('pajak_id')
                    ->where('kredit', '>', 0);
            });
    }

    private function kodeRekeningSpj(Request $request): array
    {
        $validated = $request->validate([
            'kodeakun' => 'sometimes|array',
            'kodeakun.*' => 'required|integer|exists:koreks,id',
        ]);

        return array_values(array_unique(array_map('strval', $validated['kodeakun'] ?? [])));
    }

    private function rekananSpj(Request $request): array
    {
        $validated = $request->validate([
            'rekanan_id' => 'sometimes|array',
            'rekanan_id.*' => 'required|integer|exists:rekanans,id',
        ]);

        return array_values(array_unique(array_map('strval', $validated['rekanan_id'] ?? [])));
    }

    private function siapkanDataSpj($anggaran, $sekolah, array $kodeRekeningDipilih = [], array $rekananDipilih = [])
    {
        $queryBelanja = $this->queryBelanjaSpj($anggaran, $sekolah);
        $kodeRekeningSubquery = (clone $queryBelanja)
            ->whereNotNull('kodeakun')
            ->select('kodeakun')
            ->distinct();
        $kodeRekeningList = Korek::query()
            ->whereIn('id', $kodeRekeningSubquery)
            ->orderBy('singkat')
            ->orderBy('kode')
            ->get();
        $rekananSubquery = (clone $queryBelanja)
            ->whereNotNull('rekanan_id')
            ->select('rekanan_id')
            ->distinct();
        $rekananList = Rekanan::query()
            ->whereIn('id', $rekananSubquery)
            ->orderBy('nama_rekanan')
            ->get();
        $kodeRekeningTerpilih = $kodeRekeningList
            ->filter(fn (Korek $korek) => in_array((string) $korek->id, $kodeRekeningDipilih, true))
            ->values();

        $dataBelanja = (clone $queryBelanja)
            ->with(['rekanan', 'pajaks.masterPajak', 'rincis.rkas.korek'])
            ->when($kodeRekeningDipilih !== [], fn ($query) => $query->whereIn('kodeakun', $kodeRekeningDipilih))
            ->when($rekananDipilih !== [], fn ($query) => $query->whereIn('rekanan_id', $rekananDipilih))
            ->orderBy('tanggal', 'asc')
            ->orderBy('no_bukti', 'asc')
            ->get();

        $pajakUnik = [];
        foreach ($dataBelanja as $belanja) {
            foreach ($belanja->pajaks as $pajak) {
                $namaPajak = $pajak->masterPajak->nama_pajak ?? 'Pajak Lainnya';
                if (! in_array($namaPajak, $pajakUnik)) {
                    $pajakUnik[] = $namaPajak;
                }
            }
        }
        sort($pajakUnik);

        $mappedData = [];
        $totals = ['bruto' => 0, 'pajak' => array_fill_keys($pajakUnik, 0), 'netto' => 0];

        foreach ($dataBelanja as $belanja) {
            $bruto = $belanja->subtotal + $belanja->ppn;
            $rowPajak = [];
            $totalPotongan = 0;

            foreach ($pajakUnik as $namaPajak) {
                $nominal = 0;
                foreach ($belanja->pajaks as $pajak) {
                    if (($pajak->masterPajak->nama_pajak ?? 'Pajak Lainnya') === $namaPajak) {
                        $nominal += $pajak->nominal;
                    }
                }
                $rowPajak[$namaPajak] = $nominal;
                $totals['pajak'][$namaPajak] += $nominal;
                $totalPotongan += $nominal;
            }

            $netto = $bruto - $totalPotongan;
            $totals['bruto'] += $bruto;
            $totals['netto'] += $netto;

            $jenisKorek = '-';
            if ($belanja->rincis->isNotEmpty() && $belanja->rincis->first()->rkas && $belanja->rincis->first()->rkas->korek) {
                $jenisKorek = $belanja->rincis->first()->rkas->korek->singkat ?? '-';
            }

            $mappedData[] = [
                'tanggal' => $belanja->tanggal,
                'no_bukti' => $belanja->no_bukti,
                'korek' => $jenisKorek,
                'rekanan' => $belanja->rekanan->nama_rekanan ?? '-',
                'uraian' => $belanja->uraian ?? '-',
                'bruto' => $bruto,
                'pajak' => $rowPajak,
                'netto' => $netto,
            ];
        }
        $mappedData = collect($mappedData)->sortBy([['korek', 'asc'], ['tanggal', 'asc']])->values()->all();

        return compact(
            'mappedData',
            'pajakUnik',
            'totals',
            'anggaran',
            'sekolah',
            'kodeRekeningList',
            'kodeRekeningDipilih',
            'kodeRekeningTerpilih',
            'rekananList',
            'rekananDipilih'
        );
    }

    public function viewLaporanSpj(Request $request)
    {
        $anggaran = $request->anggaran_data ?? Auth::user()->sekolah->anggaranAktif;
        if (! $anggaran) {
            return back()->with('error', 'Data anggaran tidak ditemukan.');
        }

        $sekolah = Sekolah::find(auth()->user()->sekolah_id);
        $data = $this->siapkanDataSpj(
            $anggaran,
            $sekolah,
            $this->kodeRekeningSpj($request),
            $this->rekananSpj($request)
        );

        return view('realisasi.laporan_spj', $data);
    }

    public function pdfLaporanSpj(Request $request)
    {
        $anggaran = $request->anggaran_data ?? Auth::user()->sekolah->anggaranAktif;
        if (! $anggaran) {
            return back()->with('error', 'Data anggaran tidak ditemukan.');
        }

        $sekolah = Sekolah::find(auth()->user()->sekolah_id);
        $kodeRekeningDipilih = $this->kodeRekeningSpj($request);
        $rekananDipilih = $this->rekananSpj($request);
        $data = $this->siapkanDataSpj($anggaran, $sekolah, $kodeRekeningDipilih, $rekananDipilih);
        $data['isPdf'] = true;

        $kertasF4 = [0, 0, 595.28, 935.43];

        $pdf = Pdf::loadView('realisasi.laporan_spj_pdf', $data)->setPaper($kertasF4, 'landscape');

        $fileName = 'Laporan_SPJ_'.strtoupper($anggaran->singkatan).'_TW'.$sekolah->triwulan_aktif.'.pdf';

        return $pdf->download($fileName);
    }
}
