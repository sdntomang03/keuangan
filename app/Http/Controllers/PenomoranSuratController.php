<?php

namespace App\Http\Controllers;

use App\Models\PenomoranSurat;
use App\Models\Surat;
use Illuminate\Http\Request;

class PenomoranSuratController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $sekolahId = $user->sekolah_id;
        $twAktif = $this->triwulanAktif();
        $tahunAnggaranAktif = $user->sekolah?->tahunAnggaranAktif();

        $penomorans = PenomoranSurat::where('sekolah_id', $sekolahId)
            ->orderBy('tahun', 'desc')
            ->orderBy('triwulan', 'asc')
            ->get()
            ->map(function (PenomoranSurat $penomoran) use ($sekolahId) {
                $penomoran->nomor_akhir = Surat::where('sekolah_id', $sekolahId)
                    ->whereYear('tanggal_surat', $penomoran->tahun)
                    ->where('triwulan', $penomoran->triwulan)
                    ->pluck('nomor_surat')
                    ->map(function (string $nomorSurat): ?int {
                        return preg_match('/^\s*(\d+)/', $nomorSurat, $matches)
                            ? (int) $matches[1]
                            : null;
                    })
                    ->filter(fn (?int $nomor) => $nomor !== null)
                    ->max();

                return $penomoran;
            });

        return view('penomoran_surat.index', compact('penomorans', 'twAktif', 'tahunAnggaranAktif'));
    }

    public function store(Request $request)
    {
        // 1. Validasi
        $request->validate([
            'tahun' => 'required|integer',
            'triwulan' => 'required|integer|min:1|max:4',
            'nomor_awal' => 'required|integer|min:1',
        ]);

        $tahunAnggaranAktif = auth()->user()?->sekolah?->tahunAnggaranAktif();
        if ($tahunAnggaranAktif === null) {
            return back()->with('error', 'Anggaran aktif belum ditentukan.');
        }

        if ((int) $request->tahun !== $tahunAnggaranAktif) {
            return back()->with('error', "Tahun surat harus sesuai dengan Anggaran Aktif ({$tahunAnggaranAktif}).");
        }

        $twAktif = $this->triwulanAktif();
        if ($twAktif === null || (int) $request->triwulan !== $twAktif) {
            return back()->with('error', 'Pengaturan nomor surat hanya dapat diubah pada Triwulan aktif.');
        }

        try {
            // 2. Simpan Data
            PenomoranSurat::updateOrCreate(
                [
                    'sekolah_id' => auth()->user()->sekolah_id,
                    'tahun' => $tahunAnggaranAktif,
                    'triwulan' => $request->triwulan,
                ],
                [
                    'nomor_awal' => $request->nomor_awal,
                ]
            );

            return back()->with('success', "Nomor awal untuk Triwulan {$request->triwulan} Tahun {$tahunAnggaranAktif} berhasil disimpan.");

        } catch (\Exception $e) {
            // 3. Tangkap jika terjadi error database
            return back()->with('error', 'Gagal menyimpan data: '.$e->getMessage());
        }
    }

    public function destroy($id)
    {
        $penomoran = PenomoranSurat::findOrFail($id);

        // Otorisasi: Pastikan data milik sekolah user yang login
        if ($penomoran->sekolah_id !== auth()->user()->sekolah_id) {
            abort(403, 'Unauthorized action.');
        }

        $twAktif = $this->triwulanAktif();
        if ($twAktif === null || (int) $penomoran->triwulan !== $twAktif) {
            return back()->with('error', 'Pengaturan nomor surat hanya dapat dihapus pada Triwulan aktif.');
        }

        $penomoran->delete();

        return back()->with('success', 'Pengaturan penomoran berhasil dihapus.');
    }

    private function triwulanAktif(): ?int
    {
        $triwulan = auth()->user()?->sekolah?->triwulan_aktif;
        if ($triwulan === null) {
            return null;
        }

        $triwulan = (int) filter_var($triwulan, FILTER_SANITIZE_NUMBER_INT);

        return $triwulan >= 1 && $triwulan <= 4 ? $triwulan : null;
    }
}
