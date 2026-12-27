<?php

namespace App\Http\Controllers;

use App\Models\Belanja;
use App\Models\Npd;
use App\Models\Rkas;
use App\Models\Sekolah;
use App\Models\Surat;
use App\Models\Bku;
use App\Models\Penerimaan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use App\Services\TutupBukuService;
use App\Services\SuratNumberingService;

class NpdController extends Controller
{
    public function create(Request $request)
    {
        $user = Auth::user();
        $sekolah = $user->sekolah;
        $anggaran = $request->anggaran_data ?? $sekolah->anggaranAktif;

        if (! $anggaran) {
            return back()->with('error', 'Tidak ada anggaran aktif.');
        }

        $triwulanAktif = $sekolah->triwulan_aktif;
        $bulanArray = match ($triwulanAktif) {
            1 => [1, 2, 3],
            2 => [4, 5, 6],
            3 => [7, 8, 9],
            4 => [10, 11, 12],
            default => []
        };

        $tahun = (int) $anggaran->tahun;
        $count = Npd::where('sekolah_id', $sekolah->id)
            ->where('anggaran_id', $anggaran->id)
            ->whereYear('tanggal', $tahun)
            ->count() + 1;
        $nomorNpd = sprintf('%03d/NPD/%s', $count, $tahun);

        // 1. Ambil semua data RKAS
        $rawRkas = Rkas::with(['kegiatan', 'korek'])
            ->where('anggaran_id', $anggaran->id)
            ->withSum(['akbrincis as pagu_triwulan' => function ($q) use ($bulanArray) {
                $q->whereIn('bulan', $bulanArray);
            }], 'nominal')
            ->withSum(['belanjaRincis as realisasi_triwulan' => function ($q) use ($bulanArray) {
                $q->whereHas('belanja', function ($b) use ($bulanArray) {
                    $b->whereIn(DB::raw('MONTH(tanggal)'), $bulanArray);
                });
            }], 'total_bruto')
            ->get();

        // 2. Agregasi data per Kode Akun
        $listAnggaran = $rawRkas->groupBy(fn ($item) => $item->idbl.'-'.$item->kodeakun)
            ->map(function ($group) use ($sekolah, $bulanArray, $anggaran, $triwulanAktif) {
                $first = $group->first();
                $pagu = $group->sum('pagu_triwulan');
                $realisasi = Belanja::where('anggaran_id', $anggaran->id)
                    ->whereIn('status', [Belanja::STATUS_DRAFT, Belanja::STATUS_POSTED])
                    ->where('tw', $triwulanAktif)
                    ->where('idbl', $first->idbl)
                    ->where('kodeakun', $first->kodeakun)
                    ->get(['subtotal', 'ppn'])
                    ->sum(fn (Belanja $belanja) => (float) $belanja->subtotal + (float) $belanja->ppn);

                // Filter NPD Pending berdasarkan Bulan di Triwulan Aktif
                $npdPending = Npd::where('sekolah_id', $sekolah->id)
                    ->where('idbl', $first->idbl)
                    ->where('kodeakun', $first->kodeakun)
                    ->whereIn(DB::raw('MONTH(tanggal)'), $bulanArray) // <-- Penyesuaian di sini
                    ->whereNotIn('status', ['ditolak'])
                    ->sum('nilai_npd');

                $sisa = $pagu - $realisasi - $npdPending;

                return (object) [
                    'idbl' => $first->idbl,
                    'kodeakun' => $first->kodeakun,
                    'kegiatan_nama' => $first->kegiatan->nama_kegiatan ?? $first->kegiatan->namagiat,
                    'korek_kode' => $first->korek->kode ?? $first->kodeakun,
                    'korek_uraian' => $first->korek->uraian ?? $first->korek->ket,
                    'pagu' => $pagu,
                    'realisasi' => $realisasi,
                    'pending' => $npdPending,
                    'sisa' => $sisa,
                ];
            })
            ->filter(fn ($item) => $item->pagu > 0)
            ->groupBy('idbl');

        return view('npd.create', compact('listAnggaran', 'nomorNpd', 'triwulanAktif', 'anggaran'));
    }

    public function storeMassal(Request $request)
    {
        // 1. Validasi Input Dasar
        $request->validate([
            'tanggal' => 'required|date',
            'uraian' => 'required|string|max:255',
            'items' => 'required|array',
        ]);

        $user = auth()->user();
        $sekolah = $user->sekolah; // Ambil data sekolah dari user yang login
        $sekolahId = $user->sekolah_id;
        $triwulanAktif = $sekolah->triwulan_aktif; // Ambil triwulan aktif
        $anggaran = $request->anggaran_data ?? $sekolah->anggaranAktif;
        if (! $anggaran) {
            return back()->with('error', 'Tidak ada anggaran aktif.');
        }
        $anggaranIdAktif = $anggaran->id;

        $tahun = (int) $anggaran->tahun;
        if ((int) Carbon::parse($request->tanggal)->format('Y') !== $tahun) {
            return back()->with('error', "Tanggal NPD harus sesuai dengan tahun Anggaran Aktif ({$tahun}).");
        }

        $validItems = [];

        // 2. Kumpulkan baris item yang valid (Nominal > 0 dan Tidak Melebihi Pagu)
        foreach ($request->items as $item) {
            $nominal = (float) preg_replace('/[^0-9]/', '', $item['nominal']);
            $pagu = (float) ($item['pagu_hidden'] ?? 0);

            if ($nominal > 0 && $nominal <= $pagu) {
                $validItems[] = [
                    'item' => $item,
                    'nominal' => $nominal,
                    'pagu' => $pagu,
                ];
            }
        }

        if (empty($validItems)) {
            return back()->with('error', 'Tidak ada data yang valid untuk disimpan. Pastikan nominal diisi dan tidak melebihi pagu.');
        }

        // 3. Jalankan Database Transaction
        DB::beginTransaction();
        try {
            // 4. BUAT INDUK SURAT NPD (Terintegrasi ke Manajemen Surat)
            $suratNpd = \App\Models\Surat::create([
                'sekolah_id' => $sekolahId,
                'belanja_id' => null, // Null karena mencakup banyak kode rekening
                'triwulan' => $triwulanAktif,
                'jenis_surat' => 'NPD',
                'nomor_surat' => 'DRAFT',
                'tanggal_surat' => $request->tanggal,
                'keterangan' => 'Permohonan NPD BOP Alokasi Dasar Triwulan '.$triwulanAktif.' tahun '.$tahun.' '.$sekolah->nama_sekolah,
            ]);

            app(SuratNumberingService::class)->resequence($sekolahId, $tahun, (int) $triwulanAktif);
            $suratNpd->refresh();
            $nomorNpd = $suratNpd->nomor_surat;

            // 5. Looping untuk menyimpan Rincian Rekening dengan 1 Nomor Surat
            foreach ($validItems as $data) {
                $item = $data['item'];
                $nominal = $data['nominal'];
                $pagu = $data['pagu'];

                $realisasiValue = $item['realisasi_hidden'] ?? 0;
                $realisasi = (float) preg_replace('/[^0-9]/', '', $realisasiValue);
                $uraian = 'Pengajuan Dana '.($item['nama_rekening_hidden'] ?? '');

                Npd::create([
                    'sekolah_id' => $sekolahId,
                    'surat_id' => $suratNpd->id,
                    'nomor_npd' => $suratNpd->nomor_surat, // <-- Integrasi dengan Nomor Surat Induk
                    'tanggal' => $request->tanggal,
                    'triwulan' => $triwulanAktif,
                    'idbl' => $item['idbl'],
                    'kodeakun' => $item['kodeakun'],
                    'uraian' => $uraian,
                    'nilai_npd' => $nominal,
                    'status' => 'diajukan',
                    'total_realisasi' => $realisasi,
                    'anggaran_id' => $anggaranIdAktif,
                    'pagu_anggaran' => $pagu,
                    'sisa_anggaran' => $pagu - $nominal,
                ]);
            }

            $totalPenerimaan = (float) collect($validItems)->sum('nominal');
            $penerimaan = Penerimaan::create([
                'tanggal' => $request->tanggal,
                'no_bukti' => $nomorNpd,
                'uraian' => $request->uraian,
                'nominal' => $totalPenerimaan,
                'anggaran_id' => $anggaranIdAktif,
                'tw' => $triwulanAktif,
            ]);

            Bku::catat(
                $penerimaan->tanggal,
                $penerimaan->no_bukti,
                $penerimaan->uraian,
                $penerimaan->nominal,
                0,
                null,
                null,
                $anggaranIdAktif,
                $penerimaan->id,
                $triwulanAktif,
            );

            DB::commit();

            return redirect()->route('npd.index')->with('success', 'Berhasil menyimpan '.count($validItems)." pengajuan NPD dengan Nomor Surat $nomorNpd.");

        } catch (\Exception $e) {
            DB::rollBack();

            return back()->with('error', 'Terjadi kesalahan sistem: '.$e->getMessage());
        }
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $sekolahId = $user->sekolah_id;
        $triwulanAktif = $user->sekolah->triwulan_aktif;
        $anggaran = $request->anggaran_data ?? $user->sekolah->anggaranAktif;
        $anggaranId = $anggaran?->id;

        // Tentukan filter bulan berdasarkan triwulan
        $bulanArray = match ($triwulanAktif) {
            1 => [1, 2, 3],
            2 => [4, 5, 6],
            3 => [7, 8, 9],
            4 => [10, 11, 12],
            default => []
        };

        // 1. AMBIL DATA DROPDOWN (Sekarang mengambil surat_id dan nomor_npd)
        $listNomorNpd = Npd::where('sekolah_id', $sekolahId)
            ->when($anggaranId, fn ($q) => $q->where('anggaran_id', $anggaranId))
            ->where('triwulan', $triwulanAktif)
            ->whereNotNull('surat_id') // Hanya ambil data yang sudah memiliki relasi surat_id
            ->select('surat_id', 'nomor_npd')
            ->distinct()
            ->get(); // Menggunakan get() karena kita mengambil 2 kolom

        // 2. Inisialisasi Query Dasar
        $query = Npd::with(['kegiatan', 'korek'])
            ->where('sekolah_id', $sekolahId)
            ->when($anggaranId, fn ($q) => $q->where('anggaran_id', $anggaranId))
            ->withSum(['belanjas as realisasi_nota' => function ($q) use ($bulanArray) {
                $q->whereIn('status', [Belanja::STATUS_DRAFT, Belanja::STATUS_POSTED])
                    ->whereIn(DB::raw('MONTH(tanggal)'), $bulanArray);
            }], DB::raw('subtotal + ppn'));

        // 3. Terapkan Filter (BERDASARKAN SURAT_ID)
        if ($request->filled('surat_id')) {
            $query->where('surat_id', $request->surat_id);
        } else {
            // Default: Tampilkan semua di Triwulan Aktif
            $query->where('triwulan', $triwulanAktif);
        }

        // 4. Hitung Total Pengajuan
        $totalPengajuan = (clone $query)->sum('nilai_npd');

        // 5. Eksekusi Paginate
        $listNpd = $query->orderBy('tanggal', 'desc')
            ->orderBy('nomor_npd', 'desc')
            ->paginate(20)
            ->withQueryString();

        return view('npd.index', compact('listNpd', 'triwulanAktif', 'totalPengajuan', 'listNomorNpd'));
    }

    public function storeSurat(Request $request)
    {
        $user = Auth::user();
        $sekolah = Sekolah::find($user->sekolah_id);
        if (! $sekolah) {
            return back()->with('error', 'Data sekolah tidak ditemukan.');
        }

        $request->validate([
            'tanggal_npd' => 'required|date',
            'jenis_surat' => 'required|in:NPD,STS',
        ]);

        // 1. Simpan identitas ke model Surat
        $surat = Surat::create([
            'nomor_surat' => 'DRAFT',
            'tanggal_surat' => $request->tanggal_npd,
            'jenis_surat' => $request->jenis_surat, // Jika ada kolom pembeda tipe
            'sekolah_id' => auth()->user()->sekolah_id,
            'triwulan' => $sekolah->triwulan_aktif,
            'belanja_id' => null, // Karena ini talangan, tidak terkait langsung ke satu belanja
        ]);

        return back()->with('success', 'Surat berhasil disimpan.');
    }

    public function destroyTriwulan(Request $request)
    {
        $user = Auth::user();
        $sekolah = $user->sekolah;
        $triwulanAktif = $sekolah->triwulan_aktif;
        $anggaran = $request->anggaran_data;
        $anggaranId = (int) ($anggaran?->id ?? $sekolah->anggaran_id_aktif);

        if (app(TutupBukuService::class)->isClosed($anggaranId, (int) $triwulanAktif)) {
            return back()->with('error', 'Triwulan sudah tutup buku. Penghapusan NPD tidak diperbolehkan.');
        }

        // 1. CARI DATA TERLEBIH DAHULU (GET)
        $npdRecords = Npd::where('sekolah_id', $sekolah->id)
            ->where('anggaran_id', $anggaranId)
            ->where('triwulan', $triwulanAktif)
            ->get();

        // 2. CEK APAKAH KOSONG?
        if ($npdRecords->isEmpty()) {
            return back()->with('error', "Tidak ada data NPD yang ditemukan untuk dihapus pada Triwulan $triwulanAktif.");
        }

        // 3. CEK URUTAN TRANSAKSI: NPD tidak boleh dihapus jika ada
        // belanja pada atau sesudah tanggal NPD paling awal.
        $tanggalNpdTerlama = $npdRecords
            ->min(fn (Npd $npd) => $npd->tanggal?->format('Y-m-d'));

        if ($tanggalNpdTerlama) {
            $belanjaSetelahNpd = Bku::where('anggaran_id', $anggaranId)
                ->whereNotNull('belanja_id')
                ->whereDate('tanggal', '>=', $tanggalNpdTerlama)
                ->orderBy('tanggal')
                ->first();

            if ($belanjaSetelahNpd) {
                $tanggalBelanja = $belanjaSetelahNpd->tanggal
                    ? Carbon::parse($belanjaSetelahNpd->tanggal)->locale('id')->translatedFormat('d F Y')
                    : '-';

                return back()->with(
                    'error',
                    "Penghapusan NPD ditolak karena sudah ada transaksi belanja pada atau setelah "
                    . Carbon::parse($tanggalNpdTerlama)->locale('id')->translatedFormat('d F Y')
                    . " (belanja tanggal $tanggalBelanja)."
                );
            }
        }

        // 4. JIKA AMAN, HITUNG JUMLAHNYA LALU HAPUS
        DB::beginTransaction();
        try {
            $jumlahDihapus = $npdRecords->count();
            $suratIds = $npdRecords->pluck('surat_id')->filter()->unique();
            $nomorSuratNpd = $npdRecords->pluck('nomor_npd')->filter()->unique();

            // Eksekusi hapus berdasarkan ID yang sudah pasti ditemukan
            $idsTobeDeleted = $npdRecords->pluck('id');
            Npd::whereIn('id', $idsTobeDeleted)->delete();
            Surat::where('sekolah_id', $sekolah->id)
                ->where('jenis_surat', 'NPD')
                ->where(function ($query) use ($suratIds, $nomorSuratNpd) {
                    $query->whereIn('id', $suratIds)
                        ->orWhereIn('nomor_surat', $nomorSuratNpd);
                })
                ->delete();

            app(SuratNumberingService::class)->resequence(
                (int) $sekolah->id,
                (int) ($anggaran?->tahun ?? $sekolah->tahunAnggaranAktif()),
                (int) $triwulanAktif,
            );

            DB::commit();

            return redirect()->route('npd.index')
                ->with('success', "Berhasil menghapus $jumlahDihapus data pengajuan NPD pada Triwulan $triwulanAktif.");

        } catch (\Exception $e) {
            DB::rollBack();

            return back()->with('error', 'Terjadi kesalahan sistem saat menghapus data: '.$e->getMessage());
        }
    }

    public function exportExcel(Request $request)
    {
        $user = auth()->user();
        $sekolah = $user->sekolah;
        $triwulanAktif = $sekolah->triwulan_aktif;
        $anggaran = $request->anggaran_data ?? $sekolah->anggaranAktif;
        $anggaranId = $anggaran?->id;

        // Filter bulan berdasarkan triwulan
        $bulanArray = match ($triwulanAktif) {
            1 => [1, 2, 3],
            2 => [4, 5, 6],
            3 => [7, 8, 9],
            4 => [10, 11, 12],
            default => []
        };

        // 1. Inisialisasi Query Dasar
        $query = \App\Models\Npd::with(['kegiatan', 'korek'])
            ->where('sekolah_id', $sekolah->id)
            ->where('triwulan', $triwulanAktif)
            ->when($anggaranId, fn ($q) => $q->where('anggaran_id', $anggaranId))
            ->withSum(['belanjas as realisasi_nota' => function ($q) use ($bulanArray) {
                $q->whereIn('status', [Belanja::STATUS_DRAFT, Belanja::STATUS_POSTED])
                    ->whereIn(\Illuminate\Support\Facades\DB::raw('MONTH(tanggal)'), $bulanArray);
            }], \Illuminate\Support\Facades\DB::raw('subtotal + ppn'));

        // 2. Terapkan Filter surat_id jika ada
        if ($request->filled('surat_id')) {
            $query->where('surat_id', $request->surat_id);
        }

        // 3. Eksekusi Query
        $listNpd = $query->orderBy('tanggal', 'desc')->get();

        // 4. Cari Nomor Surat untuk Judul Excel dan Nama File
        $nomorNpdDifilter = null;
        if ($request->filled('surat_id')) {
            $surat = \App\Models\Surat::find($request->surat_id);
            $nomorNpdDifilter = $surat ? $surat->nomor_surat : null;
        }

        // 5. Buat Nama File Dinamis
        $filterName = $nomorNpdDifilter ? str_replace('/', '_', $nomorNpdDifilter) : 'SEMUA';
        $fileName = "NPD_{$sekolah->nama_sekolah}_TW_{$triwulanAktif}_{$filterName}_".date('Ymd_His').'.xlsx';

        // 6. Return Download Excel
        return \Maatwebsite\Excel\Facades\Excel::download(
            new \App\Exports\NpdExport($listNpd, $triwulanAktif, $sekolah->nama_sekolah, $nomorNpdDifilter),
            $fileName
        );
    }
}
