<?php

namespace App\Http\Controllers;

use App\Models\Bku;
use App\Models\Pajak;
use App\Models\Sekolah;
use App\Services\BkuDescriptionService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PajakController extends Controller
{
    public function __construct(private BkuDescriptionService $bkuDescriptions) {}

    public function siapSetor(Request $request)
    {
        // 1. Ambil data anggaran aktif dari middleware
        $anggaran = $request->anggaran_data;

        if (! $anggaran) {
            return redirect()->route('sekolah.index')
                ->with('error', 'Silakan pilih Anggaran Aktif terlebih dahulu.');
        }

        // 2. Ambil pajak yang sudah dipungut (is_terima) tapi belum disetor (is_setor)
        // Filter berdasarkan anggaran_id yang ada di tabel belanjas
        $pajaks = Pajak::with(['masterPajak', 'belanja'])
            ->whereHas('belanja', function ($query) use ($anggaran) {
                $query->where('anggaran_id', $anggaran->id);
            })
            ->where('is_terima', true)
            ->where('is_setor', false)
            ->get();

        return view('pajak.siap_setor', compact('pajaks', 'anggaran'));
    }

    public function prosesSetor(Request $request, $id)
    {
        $request->validate([
            'tanggal_setor' => 'required|date',
        ]);

        // 1. Ambil data anggaran aktif dari middleware
        $anggaran = $request->anggaran_data;

        if (! $anggaran) {
            return back()->with('error', 'Anggaran aktif tidak terdeteksi.');
        }

        // 2. Cari data pajak
        $pajak = Pajak::with(['masterPajak', 'belanja'])->findOrFail($id);

        try {
            DB::transaction(function () use ($pajak, $request, $anggaran) {
                // 3. Update status setor pada tabel pajaks
                $ntpn = date('YmdHis').mt_rand(100, 999);
                $pajak->update([
                    'is_setor' => true,
                    'tanggal_setor' => $request->tanggal_setor,
                    'ntpn' => $ntpn,
                ]);
                $sekolah = Sekolah::find(auth()->user()->sekolah_id);
                // 4. Catat ke KREDIT BKU (Uang keluar dari kas sekolah ke negara)
                // Urutan parameter: $tanggal, $no_bukti, $uraian, $debit, $kredit, $belanjaId, $pajakId, $anggaranId
                Bku::catat(
                    $request->tanggal_setor,
                    $pajak->belanja->no_bukti,
                    $this->bkuDescriptions->disetor(
                        $pajak->masterPajak->nama_pajak,
                        $pajak->belanja->uraian,
                        $pajak->belanja->tw,
                        $anggaran->tahun
                    ),
                    0,               // Debit
                    $pajak->nominal, // Kredit
                    $pajak->belanja_id,
                    $pajak->id,
                    $anggaran->id,    // PENTING: anggaran_id harus dikirim
                    null,
                    $sekolah->triwulan_aktif
                );
            });

            return redirect()->route('pajak.siap-setor')
                ->with('success', "Pajak {$anggaran->singkatan} berhasil disetorkan dan dicatat di BKU.");

        } catch (\Exception $e) {
            return back()->with('error', 'Gagal memproses setoran: '.$e->getMessage());
        }
    }

    public function hapusSetor($id)
    {
        // 1. Cari data pajak yang sudah disetor
        $pajak = Pajak::findOrFail($id);

        // Validasi: Pastikan memang sudah disetor sebelum dibatalkan
        if (! $pajak->is_setor) {
            return back()->with('error', 'Pajak ini belum disetorkan.');
        }

        try {
            DB::transaction(function () use ($pajak) {
                // 2. Hapus catatan di BKU yang terkait dengan setoran pajak ini
                // Pastikan di model Bku ada kolom pajak_id untuk mengidentifikasi baris mana yang dihapus
                Bku::where('pajak_id', $pajak->id)
                    ->where('kredit', '>', 0) // Menghindari salah hapus saat pajak dipungut (debit)
                    ->delete();

                // 3. Kembalikan status di tabel pajaks
                $pajak->update([
                    'is_setor' => false,
                    'tanggal_setor' => null,
                    'ntpn' => null,
                ]);
            });

            return back()->with('success', 'Setoran pajak berhasil dibatalkan dan catatan BKU telah dihapus.');

        } catch (\Exception $e) {
            return back()->with('error', 'Gagal membatalkan setoran: '.$e->getMessage());
        }
    }

    public function rekap(Request $request)
    {
        // 1. Ambil data anggaran aktif dari middleware
        $anggaran = $request->anggaran_data;

        if (! $anggaran) {
            return redirect()->route('sekolah.index')
                ->with('error', 'Silakan pilih Anggaran Aktif terlebih dahulu.');
        }

        $periode = $this->periodeRekap($request);
        $data = $this->dataRekap($anggaran, $periode);

        return view('pajak.rekap', array_merge($data, compact('anggaran', 'periode')));
    }

    public function pdfRekap(Request $request)
    {
        $anggaran = $request->anggaran_data;
        if (! $anggaran) {
            return redirect()->route('sekolah.index')
                ->with('error', 'Silakan pilih Anggaran Aktif terlebih dahulu.');
        }

        $periode = $this->periodeRekap($request);
        $sekolah = auth()->user()->sekolah;
        $namaFile = 'Rekap_Pajak_'.$anggaran->singkatan.'_'.$anggaran->tahun.'_'.$periode.'.pdf';
        $namaFile = preg_replace('/[^A-Za-z0-9._-]/', '_', $namaFile);

        return Pdf::loadView('pajak.pdf_rekap', array_merge(
            $this->dataRekap($anggaran, $periode),
            compact('anggaran', 'periode', 'sekolah')
        ))->setPaper('a4', 'portrait')->download($namaFile);
    }

    private function periodeRekap(Request $request): string
    {
        $sekolah = Sekolah::find(auth()->user()->sekolah_id);
        $triwulanAktif = (int) filter_var($sekolah->triwulan_aktif ?? 1, FILTER_SANITIZE_NUMBER_INT);
        if ($triwulanAktif < 1 || $triwulanAktif > 4) {
            $triwulanAktif = 1;
        }

        $pilihanPeriode = ['tahun', 'tw1', 'tw2', 'tw3', 'tw4'];
        $periode = $request->query('periode', 'tw'.$triwulanAktif);

        return in_array($periode, $pilihanPeriode, true) ? $periode : 'tw'.$triwulanAktif;
    }

    private function dataRekap($anggaran, string $periode): array
    {
        $periodeText = [
            'tahun' => 'Tahunan (Semua Triwulan)',
            'tw1' => 'Triwulan I (Jan-Mar)',
            'tw2' => 'Triwulan II (Apr-Jun)',
            'tw3' => 'Triwulan III (Jul-Sep)',
            'tw4' => 'Triwulan IV (Okt-Des)',
        ][$periode];

        $pajaks = Pajak::with(['masterPajak'])
            ->whereHas('belanja', function ($query) use ($anggaran, $periode) {
                $query->where('anggaran_id', $anggaran->id)
                    ->when($periode !== 'tahun', function ($belanjaQuery) use ($periode) {
                        $belanjaQuery->where('tw', (int) substr($periode, 2));
                    });
            })
            ->get();

        $rekap = [];

        foreach ($pajaks as $pajak) {
            $jenisPajak = $pajak->masterPajak->nama_pajak;
            if (! isset($rekap[$jenisPajak])) {
                $rekap[$jenisPajak] = [
                    'nama_pajak' => $jenisPajak,
                    'dipungut' => 0,
                    'disetor' => 0,
                    'sisa' => 0,
                ];
            }

            if ($pajak->is_terima) {
                $rekap[$jenisPajak]['dipungut'] += $pajak->nominal;
                if (! $pajak->is_setor) {
                    $rekap[$jenisPajak]['sisa'] += $pajak->nominal;
                }
            }

            if ($pajak->is_setor) {
                $rekap[$jenisPajak]['disetor'] += $pajak->nominal;
            }
        }

        return compact('rekap', 'periodeText');
    }
}
