<?php

namespace App\Http\Controllers;

use App\Imports\ArkasImport;
use App\Models\Arkas;
use App\Models\ArkasChecklist;
use App\Models\Barang;
use App\Models\Kegiatan;
use App\Models\Rkas;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;

class ArkasController extends Controller
{
    public function index(Request $request)
    {
        $anggaran = $request->anggaran_data;
        if (! $anggaran) {
            return redirect()->back()->with('error', 'Pilih Anggaran dulu.');
        }

        $sekolahId = auth()->user()->sekolah_id;

        $kegiatanList = Kegiatan::query()
            ->whereIn('idbl', Rkas::select('idbl')
                ->where('anggaran_id', $anggaran->id)
                ->whereNotNull('idbl')
                ->distinct())
            ->orderBy('namagiat')
            ->get(['idbl', 'namagiat'])
            ->unique('idbl')
            ->values();

        $kegiatanDipilih = null;
        $dataRkas = null;
        $rkasIds = [];
        $kegiatanId = $request->query('kegiatan_id');

        if ($kegiatanId !== null && $kegiatanId !== '') {
            $kegiatanDipilih = $kegiatanList->first(
                fn (Kegiatan $kegiatan) => (string) $kegiatan->idbl === (string) $kegiatanId
            );

            abort_if(! $kegiatanDipilih, 404);

            $rkasQuery = Rkas::query()
                ->select('rkas.*')
                ->leftJoin('koreks', 'koreks.id', '=', 'rkas.kodeakun')
                ->with(['akbRincis', 'kegiatan', 'korek', 'aiSuggestion', 'arkasChecklist' => function ($q) use ($sekolahId) {
                    $q->where('sekolah_id', $sekolahId);
                }])
                ->where('rkas.anggaran_id', $anggaran->id)
                ->where('rkas.idbl', $kegiatanId);

            $rkasIds = (clone $rkasQuery)
                ->orderBy('koreks.kode')
                ->orderBy('rkas.namakomponen')
                ->orderBy('rkas.id')
                ->pluck('rkas.id')
                ->all();
            $dataRkas = $rkasQuery
                ->orderBy('koreks.kode')
                ->orderBy('rkas.namakomponen')
                ->orderBy('rkas.id')
                ->paginate(50)
                ->appends(['kegiatan_id' => $kegiatanId]);
        }

        return view('arkas.index', compact('dataRkas', 'anggaran', 'kegiatanList', 'kegiatanDipilih', 'kegiatanId', 'rkasIds'));
    }

    public function updateIdKomponen(Request $request, $id)
    {
        $request->validate([
            'idkomponen' => 'nullable|string|max:255',
        ]);

        $rkas = Rkas::findOrFail($id);
        $rkas->idkomponen = $request->idkomponen;
        $rkas->save();

        return response()->json([
            'success' => true,
            'message' => 'ID Komponen berhasil diperbarui.',
            'value' => $rkas->idkomponen,
        ]);
    }

    public function cariIdKomponen(Request $request, string $kegiatanId, int $id)
    {
        $validated = $request->validate([
            'ppn_persen' => 'required|numeric|min:0|max:100',
        ]);

        $anggaran = $request->anggaran_data;
        abort_unless($anggaran, 404);

        $rkas = Rkas::query()
            ->where('anggaran_id', $anggaran->id)
            ->where('idbl', $kegiatanId)
            ->with('korek')
            ->findOrFail($id);

        if (! is_numeric($rkas->hargasatuan) || (float) $rkas->hargasatuan <= 0) {
            return response()->json(['message' => 'Harga satuan RKAS belum tersedia.'], 422);
        }

        $kodeRekening = $rkas->korek?->kode;
        if (! filled($kodeRekening)) {
            return response()->json(['message' => 'Kode rekening pada komponen RKAS belum terhubung ke data rekening.'], 422);
        }

        $ppnPersen = (float) $validated['ppn_persen'];
        $hargaSatuanRkas = (float) $rkas->hargasatuan;
        $hargaPencocokan = round($hargaSatuanRkas * (1 + ($ppnPersen / 100)), 2);
        $kataKunci = collect(preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower((string) $rkas->namakomponen)))
            ->filter(fn (?string $kata): bool => $kata !== null && mb_strlen($kata) >= 3)
            ->reject(fn (string $kata): bool => in_array($kata, ['dan', 'untuk', 'dengan', 'atau', 'yang', 'dari', 'pada'], true))
            ->unique()
            ->take(12)
            ->values();

        if ($kataKunci->isEmpty()) {
            return response()->json(['message' => 'Nama komponen tidak memiliki kata kunci yang bisa dicari.'], 422);
        }

        $kandidat = Barang::query()
            ->where('tahun', $anggaran->tahun)
            ->where('kode_rekening', $kodeRekening)
            ->where('harga_barang', $hargaPencocokan)
            ->whereNotNull('nama_barang')
            ->where('nama_barang', '<>', '')
            ->where(function ($query) use ($kataKunci): void {
                foreach ($kataKunci as $kata) {
                    $query->orWhere('nama_barang', 'like', '%'.$kata.'%');
                }
            })
            ->orderBy('nama_barang')
            ->limit(80)
            ->get(['id_barang', 'kode_rekening', 'nama_barang', 'satuan', 'harga_barang', 'harga_maksimal'])
            ->map(fn (Barang $barang): array => [
                'id_barang' => (string) $barang->id_barang,
                'kode_rekening' => $barang->kode_rekening,
                'nama_barang' => $barang->nama_barang,
                'satuan' => $barang->satuan,
                'harga_barang' => (int) $barang->harga_barang,
                'harga_maksimal' => (int) $barang->harga_maksimal,
            ])
            ->all();

        if ($kandidat === []) {
            $rkas->aiSuggestion()->delete();

            return response()->json([
                'message' => 'Tidak ditemukan barang yang cocok dengan kode rekening, nama komponen, harga termasuk pajak, dan tahun anggaran.',
                'batas_harga' => $hargaPencocokan,
            ], 422);
        }

        $apiKey = config('services.deepseek.api_key');

        if (! $apiKey) {
            return response()->json(['message' => 'DeepSeek belum dikonfigurasi. Admin perlu mengisi DEEPSEEK_API_KEY.'], 503);
        }

        $payload = [
            'model' => config('services.deepseek.model', 'deepseek-chat'),
            'temperature' => 0,
            'response_format' => ['type' => 'json_object'],
            'messages' => [
                [
                    'role' => 'system',
                    'content' => 'Pilih satu barang yang nama dan satuannya paling sesuai dengan komponen RKAS. Kandidat sudah memiliki kode rekening yang sama dan harga barang yang sama persis dengan harga satuan RKAS setelah persentase pajak diterapkan. Jangan membuat ID baru. Jika nama barang tidak cocok, kembalikan id_barang null. Jawab hanya JSON dengan format {"id_barang": string|null, "alasan": string}.',
                ],
                [
                    'role' => 'user',
                    'content' => json_encode([
                        'komponen_rkas' => $rkas->namakomponen,
                        'kode_rekening_rkas' => $kodeRekening,
                        'harga_satuan_rkas' => $hargaSatuanRkas,
                        'ppn_persen' => $ppnPersen,
                        'harga_pencocokan' => $hargaPencocokan,
                        'satuan_rkas' => $rkas->satuan,
                        'kandidat_barang' => $kandidat,
                    ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                ],
            ],
        ];

        try {
            $response = Http::withToken($apiKey)
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(30)
                ->post(rtrim(config('services.deepseek.base_url'), '/').'/chat/completions', $payload)
                ->throw();
        } catch (ConnectionException|RequestException $exception) {
            Log::warning('Pencarian ID komponen melalui DeepSeek gagal.', [
                'rkas_id' => $rkas->id,
                'exception' => $exception->getMessage(),
            ]);

            return response()->json(['message' => 'DeepSeek tidak dapat dihubungi. Coba lagi beberapa saat.'], 502);
        }

        $hasilAi = json_decode((string) $response->json('choices.0.message.content'), true);

        if (! is_array($hasilAi) || ! array_key_exists('id_barang', $hasilAi)) {
            return response()->json(['message' => 'DeepSeek mengembalikan hasil yang tidak valid.'], 502);
        }

        if ($hasilAi['id_barang'] === null) {
            $rkas->aiSuggestion()->delete();

            return response()->json(['message' => 'AI tidak menemukan barang yang cukup sesuai.'], 422);
        }

        if (! is_string($hasilAi['id_barang']) && ! is_numeric($hasilAi['id_barang'])) {
            return response()->json(['message' => 'DeepSeek mengembalikan ID barang yang tidak valid.'], 502);
        }

        $barangTerpilih = collect($kandidat)->firstWhere('id_barang', (string) $hasilAi['id_barang']);

        if (! $barangTerpilih) {
            return response()->json(['message' => 'DeepSeek tidak menemukan kandidat yang sesuai.'], 422);
        }

        $rkas->aiSuggestion()->updateOrCreate([], [
            'barang_id' => $barangTerpilih['id_barang'],
            'barang_tahun' => $anggaran->tahun,
            'nama_barang' => $barangTerpilih['nama_barang'],
            'satuan' => $barangTerpilih['satuan'],
            'harga_maksimal' => $barangTerpilih['harga_maksimal'],
            'ppn_persen' => $ppnPersen,
            'alasan' => is_string($hasilAi['alasan'] ?? null) ? mb_substr($hasilAi['alasan'], 0, 400) : null,
            'matched_by' => auth()->id(),
            'selected_at' => null,
        ]);

        return response()->json([
            'id_barang' => $barangTerpilih['id_barang'],
            'nama_barang' => $barangTerpilih['nama_barang'],
            'satuan' => $barangTerpilih['satuan'],
            'harga_maksimal' => $barangTerpilih['harga_maksimal'],
            'harga_barang' => $barangTerpilih['harga_barang'],
            'batas_harga' => $hargaPencocokan,
            'alasan' => is_string($hasilAi['alasan'] ?? null) ? mb_substr($hasilAi['alasan'], 0, 400) : '',
        ]);
    }

    public function pilihIdSaran(Request $request, string $kegiatanId, int $id)
    {
        $anggaran = $request->anggaran_data;
        abort_unless($anggaran, 404);

        $rkas = Rkas::query()
            ->where('anggaran_id', $anggaran->id)
            ->where('idbl', $kegiatanId)
            ->with(['aiSuggestion', 'korek'])
            ->findOrFail($id);
        $saran = $rkas->aiSuggestion;

        abort_if(! $saran, 404, 'Rekomendasi AI tidak ditemukan.');

        $barang = Barang::query()
            ->where('id_barang', $saran->barang_id)
            ->where('tahun', $saran->barang_tahun)
            ->first();

        $hargaPencocokan = round((float) $rkas->hargasatuan * (1 + ((float) $saran->ppn_persen / 100)), 2);

        if (! $barang
            || ! $rkas->korek
            || $barang->kode_rekening !== $rkas->korek->kode
            || (float) $barang->harga_barang !== $hargaPencocokan) {
            return response()->json(['message' => 'Barang rekomendasi tidak lagi cocok dengan kode rekening atau harga RKAS setelah pajak. Jalankan pencarian AI kembali.'], 422);
        }

        $rkas->update(['idkomponen' => $saran->barang_id]);
        $saran->update(['selected_at' => now()]);

        return response()->json([
            'success' => true,
            'idkomponen' => $rkas->idkomponen,
        ]);
    }

    public function simpanSemuaSaranId(Request $request, string $kegiatanId)
    {
        $anggaran = $request->anggaran_data;
        abort_unless($anggaran, 404);

        $komponen = Rkas::query()
            ->where('anggaran_id', $anggaran->id)
            ->where('idbl', $kegiatanId)
            ->whereHas('aiSuggestion')
            ->with(['aiSuggestion', 'korek'])
            ->get();
        $sudahDisimpan = [];
        $dilewati = 0;

        DB::transaction(function () use ($komponen, $anggaran, &$sudahDisimpan, &$dilewati): void {
            foreach ($komponen as $rkas) {
                $saran = $rkas->aiSuggestion;

                if (! $saran || ! $rkas->korek || ! is_numeric($rkas->hargasatuan)) {
                    $dilewati++;

                    continue;
                }

                $hargaPencocokan = round((float) $rkas->hargasatuan * (1 + ((float) $saran->ppn_persen / 100)), 2);

                $barang = Barang::query()
                    ->where('id_barang', $saran->barang_id)
                    ->where('tahun', $anggaran->tahun)
                    ->where('tahun', $saran->barang_tahun)
                    ->where('kode_rekening', $rkas->korek->kode)
                    ->where('harga_barang', $hargaPencocokan)
                    ->first();

                if (! $barang) {
                    $dilewati++;

                    continue;
                }

                $updated = Rkas::query()
                    ->whereKey($rkas->id)
                    ->update(['idkomponen' => $saran->barang_id]);

                if ($updated === 0) {
                    $dilewati++;

                    continue;
                }

                $saran->update(['selected_at' => now()]);
                $sudahDisimpan[] = [
                    'rkas_id' => $rkas->id,
                    'idkomponen' => $saran->barang_id,
                ];
            }
        });

        return response()->json([
            'updated' => count($sudahDisimpan),
            'skipped' => $dilewati,
            'items' => $sudahDisimpan,
        ]);
    }

    public function getSaranAiKomponen(Request $request, string $kegiatanId, int $id)
    {
        $anggaran = $request->anggaran_data;
        abort_unless($anggaran, 404);

        $rkas = Rkas::query()
            ->where('anggaran_id', $anggaran->id)
            ->where('idbl', $kegiatanId)
            ->findOrFail($id);

        $saran = $rkas->aiSuggestion;

        return response()->json([
            'suggestion' => $saran ? [
                'id_barang' => $saran->barang_id,
                'nama_barang' => $saran->nama_barang,
                'satuan' => $saran->satuan,
                'harga_maksimal' => (float) $saran->harga_maksimal,
                'alasan' => $saran->alasan,
                'selected' => $saran->selected_at !== null,
            ] : null,
        ]);
    }

    public function toggleStatusArkas($id)
    {
        $sekolahId = auth()->user()->sekolah_id;

        // Cari checklist spesifik milik sekolah ini
        $checklist = ArkasChecklist::where('rkas_id', $id)
            ->where('sekolah_id', $sekolahId)
            ->first();

        if ($checklist) {
            $checklist->status = ! $checklist->status;
            $checklist->save();
            $statusAkhir = $checklist->status;
        } else {
            ArkasChecklist::create([
                'rkas_id' => $id,
                'sekolah_id' => $sekolahId, // Checklist mengikat ke sekolah
                'status' => true,
            ]);
            $statusAkhir = true;
        }

        return response()->json([
            'success' => true,
            'status' => $statusAkhir,
            'message' => $statusAkhir ? 'Ditandai: Sudah Input ARKAS' : 'Ditandai: Belum Input',
        ]);
    }

    // =========================================================================
    // AREA DATA MASTER ARKAS (GLOBAL UNTUK SEMUA SEKOLAH)
    // =========================================================================

    public function komponen()
    {
        // Query global tanpa where('sekolah_id')
        $listJenisBelanja = Arkas::select('jenis_belanja')
            ->distinct()
            ->orderBy('jenis_belanja')
            ->pluck('jenis_belanja');

        return view('arkas.komponen', compact('listJenisBelanja'));
    }

    public function getData(Request $request)
    {
        // Query global tanpa di-limit sekolah_id
        $query = Arkas::query();

        if ($request->filled('jenis_belanja')) {
            $query->where('jenis_belanja', $request->jenis_belanja);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama_barang', 'like', "%{$search}%")
                    ->orWhere('kode_rekening', 'like', "%{$search}%")
                    ->orWhere('nama_rekening', 'like', "%{$search}%");
            });
        }

        if ($request->sort == 'termurah') {
            $query->orderBy('harga_maksimal', 'asc');
        } elseif ($request->sort == 'termahal') {
            $query->orderBy('harga_maksimal', 'desc');
        } else {
            $query->latest();
        }

        $data = $query->paginate(50);

        return response()->json($data);
    }

    public function importPage()
    {
        // Query global
        $listJenisBelanja = Arkas::select('jenis_belanja')->distinct()->pluck('jenis_belanja');

        return view('arkas.import', compact('listJenisBelanja'));
    }

    public function storeImport(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv|max:10240',
        ]);

        set_time_limit(300);

        try {
            // Import berjalan secara global tanpa melempar sekolahId
            Excel::import(new ArkasImport($request->jenis_belanja_input), $request->file('file'));

            return redirect()->route('arkas.index')->with('success', 'Data Master ARKAS berhasil diimport secara global!');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal Import: '.$e->getMessage());
        }
    }
}
