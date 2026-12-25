<?php

namespace App\Http\Controllers;

use App\Models\Belanja;
use App\Models\Bku;
use App\Models\Penerimaan;
use App\Models\Sekolah;
use App\Services\BkuService;
use App\Services\TutupBukuService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class BkuController extends Controller
{
    public function index(Request $request, BkuService $bkuService)
    {
        $anggaran = $request->anggaran_data;
        if (! $anggaran) {
            return redirect()->route('sekolah.index');
        }

        // 1. Ambil Data Sekolah & TW Aktif
        $sekolah = Sekolah::find(auth()->user()->sekolah_id);
        $twAktif = (int) filter_var($sekolah->triwulan_aktif, FILTER_SANITIZE_NUMBER_INT);

        // 2. LOGIKA DEFAULT FILTER
        // Jika user memilih filter (ada ?tw=... di URL), pakai pilihan user.
        // Jika baru buka halaman (tidak ada ?tw=), pakai TW Aktif sebagai default.
        if ($request->has('tw')) {
            $filterTw = $request->get('tw'); // Bisa angka '1' atau null (jika pilih Semua)
        } else {
            $filterTw = $twAktif; // Default otomatis ke TW Aktif
        }

        // 3. Panggil Service dengan filter yang sudah ditentukan
        $bkus = $bkuService->getBkuWithBalance($anggaran->id, $filterTw);

        // 4. Hitung Saldo Awal (Logic sama seperti sebelumnya)
        $saldoAwal = 0;
        if ($filterTw && $filterTw > 1) {
            $saldoAwal = Bku::where('anggaran_id', $anggaran->id)
                ->where('tw', '<', $filterTw)
                ->sum(DB::raw('debit - kredit'));
        }
        $sekolah = Sekolah::where('id', auth()->user()->sekolah_id)->first();

        // Kirim variabel $filterTw ke View agar dropdown terpilih otomatis
        return view('bku.index', compact('bkus', 'anggaran', 'saldoAwal', 'filterTw', 'sekolah'));
    }

    /**
     * Membatalkan posting transaksi (Mundur dari 'posted' ke 'draft')
     */
    public function unpost($id, Request $request)
    {

        // Ambil data anggaran dari middleware (untuk memastikan sinkronisasi tahun anggaran)
        $anggaran = $request->anggaran_data;
        // 1. Cari data belanja dengan proteksi user_id dan relasi pajaks
        $belanja = Belanja::where('anggaran_id', $anggaran->id)
            ->findOrFail($id);

        $tutupBuku = app(TutupBukuService::class);
        if ($tutupBuku->isClosed((int) $belanja->anggaran_id, (int) $belanja->tw)) {
            return back()->with('error', 'Triwulan sudah tutup buku. Pembatalan posting tidak diperbolehkan.');
        }

        // 2. Validasi status
        if ($belanja->status !== 'posted') {
            return back()->with('error', 'Hanya transaksi berstatus "posted" yang dapat dibatalkan.');
        }

        try {
            DB::transaction(function () use ($belanja, $anggaran) {
                $pajaks = $belanja->pajaks()->lockForUpdate()->get();

                // 3. Hapus semua catatan BKU yang terkait (Belanja Utama + Pajak-pajaknya)
                DB::table('bkus')
                    ->where('belanja_id', $belanja->id)
                    ->where('anggaran_id', $anggaran->id)
                    ->delete();

                // 4. Kembalikan status pajak menjadi belum diterima
                foreach ($pajaks as $pajak) {
                    $pajak->update([
                        'is_terima' => false,
                        'is_setor' => false,
                    ]);
                }

                // 5. Kembalikan status belanja ke draft agar bisa diedit kembali
                $belanja->update(['status' => 'draft']);
            });

            return back()->with('success', "Posting transaksi {$belanja->no_bukti} berhasil dibatalkan.");

        } catch (\Exception $e) {
            return back()->with('error', 'Terjadi kesalahan sistem: '.$e->getMessage());
        }
    }

    public function destroy($id)
    {
        // 1. Cari data BKU berdasarkan ID dan proteksi user_id
        $bku = Bku::where('user_id', auth()->id())->findOrFail($id);
        $tutupBuku = app(TutupBukuService::class);
        if ($tutupBuku->isClosed((int) $bku->anggaran_id, (int) $bku->tw)) {
            return back()->with('error', 'Triwulan sudah tutup buku. Penghapusan BKU tidak diperbolehkan.');
        }

        // 2. Proteksi: Jangan izinkan hapus jika baris berasal dari Belanja (harus lewat Unpost)
        if ($bku->belanja_id) {
            return back()->with('error', 'Transaksi belanja tidak bisa dihapus langsung. Gunakan tombol "Batal Post".');
        }

        // 3. Proteksi penerimaan: tidak boleh dihapus jika ada belanja
        // pada atau sesudah tanggal penerimaan dibuat.
        if ($bku->penerimaan_id) {
            $penerimaan = Penerimaan::where('anggaran_id', $bku->anggaran_id)
                ->find($bku->penerimaan_id);

            if (! $penerimaan) {
                return back()->with('error', 'Data penerimaan dana tidak ditemukan.');
            }

            $belanjaSetelahPenerimaan = Belanja::where('anggaran_id', $bku->anggaran_id)
                ->whereIn('status', [
                    Belanja::STATUS_DRAFT,
                    Belanja::STATUS_POSTED,
                ])
                ->whereDate('tanggal', '>=', $penerimaan->tanggal)
                ->orderBy('tanggal')
                ->first();

            if ($belanjaSetelahPenerimaan) {
                $tanggalPenerimaan = Carbon::parse($penerimaan->tanggal)
                    ->locale('id')
                    ->translatedFormat('d F Y');
                $tanggalBelanja = $belanjaSetelahPenerimaan->tanggal
                    ? Carbon::parse($belanjaSetelahPenerimaan->tanggal)
                        ->locale('id')
                        ->translatedFormat('d F Y')
                    : '-';

                return back()->with(
                    'error',
                    "Penghapusan penerimaan ditolak karena sudah ada transaksi belanja "
                    . "pada atau setelah tanggal penerimaan $tanggalPenerimaan "
                    . "(belanja tanggal $tanggalBelanja)."
                );
            }
        }

        try {
            DB::transaction(function () use ($bku) {
                // 3. Eksekusi hapus baris BKU
                // Ini akan memicu Model Event 'deleted' di Model Bku untuk menghapus Penerimaan
                $bku->delete();
            });

            return back()->with('success', 'Baris BKU dan data sumber berhasil dihapus.');

        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menghapus dana: '.$e->getMessage());
        }
    }
}
