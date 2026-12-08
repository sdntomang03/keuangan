<?php

namespace App\Http\Controllers;

use App\Models\KomponenManual;
use App\Models\Korek;
use App\Models\SumberDanaManual;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KegiatanManualController extends Controller
{
    public function createImport()
    {
        // Mengambil daftar sumber dana milik sekolah user atau yang global
        $sumberDanas = \App\Models\SumberDanaManual::where('school_id', auth()->user()->sekolah_id)
            ->orWhereNull('school_id')
            ->get();

        return view('kegiatan.import', compact('sumberDanas'));
    }

    // Tambahkan di KegiatanManualController.php

    public function indexSumberDana()
    {
        $sumberDanas = \App\Models\SumberDanaManual::where('school_id', auth()->user()->sekolah_id)
            ->orWhereNull('school_id')
            ->get();

        return view('kegiatan.sumber-dana', compact('sumberDanas'));
    }

    public function storeSumberDana(Request $request)
    {
        $request->validate([
            'kode' => 'required|string|max:50',
            'nama' => 'required|string|max:255',
            'tahun' => 'required|integer',
        ]);

        \App\Models\SumberDanaManual::create([
            'school_id' => auth()->user()->sekolah_id,
            'kode' => strtoupper($request->kode),
            'nama' => $request->nama,
            'tahun' => $request->tahun,

        ]);

        return back()->with('success', 'Sumber dana berhasil ditambahkan!');
    }

    public function storeImport(Request $request)
    {
        // 1. Validasi File dan Pilihan Sumber Dana
        $request->validate([
            'file_json' => 'required|file|max:5120',
            'sumber_dana_id' => 'required', // Tambahkan validasi pilihan sumber dana
        ], [
            'file_json.required' => 'Anda belum memilih file JSON.',
            'sumber_dana_id.required' => 'Pilih sumber dana terlebih dahulu.',
        ]);

        $schoolId = auth()->user()->sekolah_id;

        if (! $schoolId) {
            return back()->withErrors(['error' => 'Gagal mengidentifikasi sekolah.']);
        }

        // Ambil NAMA sumber dana berdasarkan ID yang dipilih user
        $sumberDana = \App\Models\SumberDanaManual::find($request->sumber_dana_id);
        $namaSumberDana = $sumberDana ? $sumberDana->nama : 'Lainnya';

        $file = $request->file('file_json');
        $jsonContent = file_get_contents($file->getPathname());
        $data = json_decode($jsonContent, true);

        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($data)) {
            return back()->withErrors(['error' => 'Format file JSON tidak valid.']);
        }

        DB::beginTransaction();
        try {
            $count = 0;
            foreach ($data as $item) {
                if (empty($item['id_kegiatan'])) {
                    continue;
                }

                \App\Models\KegiatanManual::updateOrCreate(
                    [
                        'school_id' => $schoolId,
                        'id_kegiatan' => trim($item['id_kegiatan']),
                    ],
                    [
                        'standar_pendidikan' => trim($item['standar_pendidikan'] ?? '-'),
                        'sumber_dana' => $namaSumberDana, // Menggunakan pilihan dari Form, bukan dari JSON
                        'nama_kegiatan' => trim($item['nama_kegiatan'] ?? '-'),
                    ]
                );
                $count++;
            }

            DB::commit();

            return back()->with('success', "Berhasil mengimpor $count data kegiatan dengan Sumber Dana: $namaSumberDana");

        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors(['error' => 'Gagal mengimpor data: '.$e->getMessage()]);
        }
    }

    public function daftarKegiatan()
    {
        $schoolId = auth()->user()->sekolah_id ?? auth()->user()->school_id;
        $tahunPerencanaan = $this->tahunPerencanaanAktif();
        $sumberDanas = $this->sumberDanasUntukSekolah($schoolId)
            ->when($tahunPerencanaan, fn ($query) => $query->where('tahun', $tahunPerencanaan))
            ->orderByDesc('tahun')
            ->orderBy('nama')
            ->get();

        // 1. Ambil daftar kegiatan dengan Eager Loading Relasi & Sum Total Anggaran
        $kegiatanRaw = $this->kegiatanPerencanaanQuery($schoolId)->with([
            'program',
            'subProgram',
            'sumberDana',
        ])
            ->withSum(['rkasManuals as total_anggaran' => fn ($query) => $query
                ->where('school_id', $schoolId)
                ->when($tahunPerencanaan, fn ($query) => $query->where('tahun_anggaran', $tahunPerencanaan))], 'total_akhir')
            ->orderBy('id_kegiatan', 'asc')
            ->get();

        // 2. KELOMPOKKAN DATA (GROUPING) BERLAPIS: SUMBER DANA -> PROGRAM
        $kegiatanGrouped = $kegiatanRaw->groupBy([
            // Level 1: Pengelompokan Induk (Sumber Dana)
            function ($item) {
                return $item->sumberDana->nama ?? 'Tanpa Sumber Dana';
            },
            // Level 2: Pengelompokan Anak (Program)
            function ($item) {
                return $item->program->nama_program ?? 'Program Tidak Diketahui';
            },
        ]);

        // 3. Buat Rekapitulasi Anggaran per Tahun dan Sumber Dana
        $rekapAnggaran = \Illuminate\Support\Facades\DB::table('rkas_manuals')
            ->join('sumber_dana_manuals', 'rkas_manuals.sumber_dana_id', '=', 'sumber_dana_manuals.id')
            ->where('rkas_manuals.school_id', $schoolId)
            ->when($tahunPerencanaan, fn ($query) => $query->where('rkas_manuals.tahun_anggaran', $tahunPerencanaan))
            ->select(
                'rkas_manuals.tahun_anggaran',
                'sumber_dana_manuals.nama as sumber_dana',
                \Illuminate\Support\Facades\DB::raw('SUM(rkas_manuals.total_akhir) as total_anggaran')
            )
            ->groupBy('rkas_manuals.tahun_anggaran', 'sumber_dana_manuals.nama')
            ->orderBy('rkas_manuals.tahun_anggaran', 'desc')
            ->get();

        // 4. Lempar variabel $kegiatanGrouped ke View
        return view('kegiatan.daftar_kegiatan', compact('kegiatanGrouped', 'rekapAnggaran', 'tahunPerencanaan', 'sumberDanas'));
    }

    public function tambahKomponen($id)
    {
        // 1. Ambil data kegiatan dengan Eager Loading agar relasi Program, Sub, dan Uraian langsung terbaca
        $schoolId = auth()->user()->sekolah_id ?? auth()->user()->school_id;
        $tahunPerencanaan = $this->tahunPerencanaanAktif();
        $kegiatan = $this->kegiatanPerencanaanQuery($schoolId)
            ->with(['program', 'subProgram', 'sumberDana'])
            ->findOrFail($id);

        // 3. Ambil Kode Rekening (Korek) yang hanya memiliki komponen di sekolah tersebut
        // Menggunakan whereHas agar dropdown Korek hanya menampilkan yang ada isinya saja
        $komponenIds = $this->komponenGlobalIds($tahunPerencanaan);
        $koreks = Korek::whereHas('komponenManuals', fn ($query) => $query->whereIn('id', $komponenIds))
            ->orderBy('kode')
            ->get();

        // 4. Ambil Daftar RKAS yang sudah diinput untuk kegiatan ini
        // Pastikan kolom menggunakan 'kegiatan_manual_id' sesuai migrasi terbaru
        $rincianRkas = \App\Models\RkasManual::with(['sumberDana', 'komponenManual', 'korek'])
            ->where('kegiatan_manual_id', $id)
            ->where('school_id', $schoolId)
            ->when($tahunPerencanaan, fn ($query) => $query->where('tahun_anggaran', $tahunPerencanaan))
            ->orderBy('created_at', 'desc')
            ->get();

        return view('kegiatan.tambah-komponen', compact('kegiatan', 'koreks', 'rincianRkas'));
    }

    public function destroyKomponen($kegiatan_id, $rkas_id)
    {
        $schoolId = auth()->user()->sekolah_id ?? auth()->user()->school_id;
        $this->kegiatanPerencanaanQuery($schoolId)->findOrFail($kegiatan_id);
        $rkas = \App\Models\RkasManual::where('id', $rkas_id)
            ->where('kegiatan_manual_id', $kegiatan_id)
            ->where('school_id', $schoolId)
            ->when($this->tahunPerencanaanAktif(), fn ($query, $tahun) => $query->where('tahun_anggaran', $tahun))
            ->firstOrFail();

        $rkas->delete();

        return back()->with('success', 'Rincian komponen berhasil dihapus dari RKAS.');
    }

    // Method baru untuk mengambil komponen via AJAX
    public function getKomponenByKorek(Request $request)
    {
        $validated = $request->validate([
            'korek_id' => 'required|integer|exists:koreks,id',
        ]);
        $komponen = KomponenManual::where('korek_id', $validated['korek_id'])
            ->whereIn('id', $this->komponenGlobalIds($this->tahunPerencanaanAktif()))
            ->get();

        return response()->json($komponen);
    }

    public function komponen(Request $request)
    {
        $tahunPerencanaan = $this->tahunPerencanaanAktif();
        $validated = $request->validate([
            'kode_rekening' => 'nullable|string|max:50',
            'search' => 'nullable|string|max:100',
            'per_page' => 'nullable|in:25,50,100,all',
        ]);
        $kodeRekening = $validated['kode_rekening'] ?? null;
        $search = trim($validated['search'] ?? '');
        $perPage = $validated['per_page'] ?? '25';
        $komponenIds = $this->komponenGlobalIds($tahunPerencanaan);

        $koreks = Korek::whereHas('komponenManuals', fn ($query) => $query->whereIn('id', $komponenIds))
            ->orderBy('kode')
            ->get();

        $komponenQuery = KomponenManual::with('korek')
            ->whereIn('id', $komponenIds)
            ->when($kodeRekening, function ($query) use ($kodeRekening) {
                $query->whereHas('korek', function ($korekQuery) use ($kodeRekening) {
                    $korekQuery->where('kode', $kodeRekening);
                });
            })
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($searchQuery) use ($search) {
                    $searchQuery->where('id_komponen', 'like', '%'.$search.'%')
                        ->orWhere('nama', 'like', '%'.$search.'%')
                        ->orWhere('spesifikasi', 'like', '%'.$search.'%')
                        ->orWhere('satuan', 'like', '%'.$search.'%');
                });
            })
            ->orderBy('nama');

        $isPaginated = $perPage !== 'all';
        $komponen = $isPaginated
            ? $komponenQuery->paginate((int) $perPage)->withQueryString()
            : $komponenQuery->get();

        return view('kegiatan.komponen', compact('koreks', 'komponen', 'kodeRekening', 'search', 'perPage', 'isPaginated', 'tahunPerencanaan'));
    }

    public function downloadKomponenJson(Request $request)
    {
        $validated = $request->validate([
            'kode_rekening' => 'required|string|max:50|exists:koreks,kode',
        ]);
        $tahunPerencanaan = $this->tahunPerencanaanAktif();
        $korek = Korek::where('kode', $validated['kode_rekening'])->firstOrFail();
        $komponenPerTahun = KomponenManual::query()
            ->where('korek_id', $korek->id)
            ->whereIn('id', $this->komponenGlobalIds($tahunPerencanaan))
            ->orderBy('nama')
            ->get(['id_komponen', 'nama', 'spesifikasi', 'satuan', 'harga', 'tahun'])
            ->groupBy('tahun');

        $data = $komponenPerTahun->map(function ($komponen, $tahun) use ($korek) {
            return [
                'kode_rekening' => $korek->kode,
                'uraian_rekening' => $korek->uraian_singkat ?? '',
                'tahun' => (int) $tahun,
                'daftar_komponen' => $komponen->map(fn ($item) => [
                    'id_komponen' => $item->id_komponen,
                    'nama' => $item->nama,
                    'spesifikasi' => $item->spesifikasi,
                    'satuan' => $item->satuan,
                    'harga' => $item->harga,
                ])->values()->all(),
            ];
        })->values()->all();

        $payload = [
            'tahun' => $tahunPerencanaan ?? 0,
            'data' => $data,
        ];
        $filenameKode = preg_replace('/[^A-Za-z0-9._-]/', '-', $korek->kode);

        return response()->streamDownload(
            static function () use ($payload) {
                echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            },
            'komponen-'.$filenameKode.'.json',
            ['Content-Type' => 'application/json; charset=utf-8']
        );
    }

    public function storeKomponen(\Illuminate\Http\Request $request, $id)
    {
        $request->validate([
            'uraian_id' => 'required|exists:uraian_kegiatans,id',
            'nama_rincian' => 'required|string|max:255',
            'rincian' => 'required|array|min:1',
            'rincian.*.komponen_manual_id' => 'required|integer|exists:komponen_manuals,id',
            'rincian.*.korek_id' => 'required|integer|exists:koreks,id',
            'rincian.*.nama_komponen' => 'required|string',
            'rincian.*.harga_satuan' => 'required|numeric|min:0',
            'rincian.*.volume' => 'required|numeric|min:1',
            'rincian.*.keterangan' => 'required|string',
        ]);

        foreach ($request->input('rincian') as $index => $item) {
            $komponenSesuaiRekening = KomponenManual::query()
                ->whereKey($item['komponen_manual_id'])
                ->where('korek_id', $item['korek_id'])
                ->whereIn('id', $this->komponenGlobalIds($this->tahunPerencanaanAktif()))
                ->exists();

            if (! $komponenSesuaiRekening) {
                throw ValidationException::withMessages([
                    "rincian.$index.korek_id" => 'Komponen harus sesuai dengan kode rekening asalnya.',
                ]);
            }
        }

        $schoolId = auth()->user()->sekolah_id ?? auth()->user()->school_id;
        $kegiatan = $this->kegiatanPerencanaanQuery($schoolId)
            ->with('sumberDana')
            ->findOrFail($id);

        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
            // 1. CARI ATAU BUAT MASTER RINCINAN BARU
            // Ini memastikan Bapak hanya menyimpan ID di tabel RKAS
            $masterRincian = \App\Models\RincianKegiatan::firstOrCreate([
                'kegiatan_manual_id' => $kegiatan->id,
                'nama_rincian' => trim($request->nama_rincian),
            ]);

            foreach ($request->rincian as $item) {
                $komponen = KomponenManual::query()
                    ->whereIn('id', $this->komponenGlobalIds($this->tahunPerencanaanAktif()))
                    ->findOrFail($item['komponen_manual_id']);
                $subTotal = $item['harga_satuan'] * $item['volume'];
                $persenPpn = $request->has('pakai_ppn') ? 0.12 : 0;
                $nilaiPpn = $subTotal * $persenPpn;

                \App\Models\RkasManual::create([
                    'school_id' => $schoolId,
                    'tahun_anggaran' => $kegiatan->sumberDana->tahun,
                    'sumber_dana_id' => $kegiatan->sumber_dana_id,
                    'kegiatan_manual_id' => $kegiatan->id,

                    // SIMPAN DALAM BENTUK ID (Bukan teks)
                    'uraian_id' => $request->uraian_id,
                    'rincian_kegiatan_id' => $masterRincian->id,

                    'korek_id' => $komponen->korek_id,
                    'komponen_manual_id' => $komponen->id,
                    'nama_komponen' => $item['nama_komponen'],
                    'spesifikasi' => $komponen->spesifikasi,
                    'satuan' => $komponen->satuan,
                    'harga_satuan' => $item['harga_satuan'],
                    'volume' => $item['volume'],
                    'jumlah_harga' => $subTotal,
                    'ppn' => $nilaiPpn,
                    'total_akhir' => $subTotal + $nilaiPpn,
                    'keterangan' => $item['keterangan'],
                ]);
            }

            \Illuminate\Support\Facades\DB::commit();

            return back()->with('success', 'Rincian berhasil tertaut ke master dan tersimpan di RKAS.');
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\DB::rollBack();

            return back()->withErrors(['error' => 'Gagal menyimpan: '.$e->getMessage()]);
        }
    }

    public function checkKomponenDuplicate(Request $request, $id)
    {
        // Gunakan fallback agar lebih aman (sekolah_id atau school_id)
        $schoolId = auth()->user()->sekolah_id ?? auth()->user()->school_id;
        $this->kegiatanPerencanaanQuery($schoolId)->findOrFail($id);
        $komponenIds = $request->komponen_ids; // Menerima array ID Komponen

        // Cari rincian RKAS yang sudah ada untuk kegiatan ini dan komponen yang dipilih
        $existingRkas = \App\Models\RkasManual::where('kegiatan_manual_id', $id) // <-- PERBAIKAN DI SINI
            ->where('school_id', $schoolId)
            ->when($this->tahunPerencanaanAktif(), fn ($query, $tahun) => $query->where('tahun_anggaran', $tahun))
            ->whereIn('komponen_manual_id', $komponenIds)
            ->pluck('nama_komponen')
            ->unique();

        if ($existingRkas->isNotEmpty()) {
            return response()->json([
                'is_duplicate' => true,
                'names' => $existingRkas->implode(', '),
            ]);
        }

        return response()->json(['is_duplicate' => false]);
    }

    public function createImportKomponen()
    {
        return view('kegiatan.import_komponen');
    }

    // Memproses file JSON
    public function storeImportKomponen(Request $request)
    {
        // Validasi file sebagai array
        $request->validate([
            'file_json' => 'required|array',
            'file_json.*' => 'required|file|mimetypes:application/json,text/plain|max:10240', // Maks 10MB per file
        ], [
            'file_json.required' => 'Anda belum memilih file JSON.',
            'file_json.*.mimetypes' => 'Pastikan semua file yang diunggah berformat JSON.',
        ]);

        $files = $request->file('file_json');
        $countTotal = 0;
        $korekNotFound = [];

        DB::beginTransaction();
        try {
            // Looping untuk setiap file yang diunggah
            foreach ($files as $file) {
                $jsonContent = file_get_contents($file->getPathname());
                $data = json_decode($jsonContent, true);

                // Validasi format JSON per file
                if (json_last_error() !== JSON_ERROR_NONE || ! is_array($data)) {
                    throw new \Exception('Format file JSON tidak valid pada file: '.$file->getClientOriginalName());
                }

                $tahunFile = filter_var($data['tahun'] ?? 0, FILTER_VALIDATE_INT);
                if ($tahunFile === false || ($tahunFile !== 0 && ($tahunFile < 2000 || $tahunFile > 2100))) {
                    throw new \Exception('Tahun komponen tidak valid pada file: '.$file->getClientOriginalName());
                }

                if (isset($data['data']) && is_array($data['data'])) {
                    $data = $data['data'];
                }

                // Jika JSON berupa satu rekening tunggal, bungkus menjadi array.
                if (isset($data['kode_rekening']) || isset($data['rekening'])) {
                    $data = [$data];
                }

                // Looping data rekening di dalam file tersebut
                foreach ($data as $grupRekening) {
                    if (! is_array($grupRekening)) {
                        throw new \Exception('Format data rekening tidak valid pada file: '.$file->getClientOriginalName());
                    }

                    $rekening = str_replace("\xC2\xA0", ' ', trim((string) ($grupRekening['rekening'] ?? '')));
                    $uraianRekening = trim((string) ($grupRekening['uraian_rekening'] ?? ''));
                    $kodeRekening = trim((string) ($grupRekening['kode_rekening'] ?? ''));

                    if ($rekening !== '' && preg_match('/^([0-9]+(?:\.[0-9]+)*)\s+(.+)$/u', $rekening, $matches)) {
                        $kodeRekening = $kodeRekening ?: $matches[1];
                        $uraianRekening = $uraianRekening ?: trim($matches[2]);
                    } elseif ($uraianRekening === '') {
                        $uraianRekening = $rekening;
                    }

                    $korek = $kodeRekening !== ''
                        ? Korek::where('kode', $kodeRekening)->first()
                        : null;
                    if ($kodeRekening === '') {
                        $korek = Korek::where('uraian_singkat', $uraianRekening)->first();
                    }

                    if (! $korek) {
                        $korekNotFound[] = $kodeRekening.' - '.$uraianRekening;

                        continue; // Lanjut ke rekening berikutnya
                    }

                    $tahunKomponen = $grupRekening['tahun'] ?? $tahunFile;
                    $tahunKomponen = filter_var($tahunKomponen, FILTER_VALIDATE_INT);
                    if ($tahunKomponen === false || ($tahunKomponen !== 0 && ($tahunKomponen < 2000 || $tahunKomponen > 2100))) {
                        throw new \Exception('Tahun komponen tidak valid pada rekening: '.$kodeRekening);
                    }
                    $daftarKomponen = $grupRekening['daftar_komponen'] ?? $grupRekening['komponen'] ?? [];
                    if (is_array($daftarKomponen)) {
                        foreach ($daftarKomponen as $komp) {
                            if (! is_array($komp)) {
                                throw new \Exception('Format data komponen tidak valid pada rekening: '.$kodeRekening);
                            }

                            $idKomponen = trim((string) ($komp['id_komponen'] ?? $komp['idkomponen'] ?? ''));
                            if ($idKomponen === '') {
                                throw new \Exception('ID komponen tidak ditemukan pada rekening: '.$kodeRekening);
                            }

                            $komponen = KomponenManual::query()
                                ->where('korek_id', $korek->id)
                                ->where('id_komponen', $idKomponen)
                                ->where('tahun', $tahunKomponen)
                                ->orderByRaw('CASE WHEN school_id = 0 THEN 1 ELSE 0 END DESC')
                                ->orderByDesc('id')
                                ->first() ?? new KomponenManual;
                            $komponen->fill([
                                // School 0 marks a shared master component; RKAS rows remain school-scoped.
                                'school_id' => 0,
                                'korek_id' => $korek->id,
                                'id_komponen' => $idKomponen,
                                'tahun' => $tahunKomponen,
                                'nama' => trim((string) ($komp['nama'] ?? $komp['namakomponen'] ?? '-')),
                                'spesifikasi' => trim((string) ($komp['spesifikasi'] ?? $komp['spek'] ?? '')),
                                'satuan' => trim((string) ($komp['satuan'] ?? '')),
                                'harga' => str_replace(['.', ','], '', (string) ($komp['harga'] ?? 0)),
                            ])->save();
                            $countTotal++;
                        }
                    }
                }
            }

            DB::commit();

            // Membuat pesan notifikasi akhir
            $pesanSukses = "Berhasil mengimpor $countTotal data komponen dari ".count($files).' file.';
            if (count($korekNotFound) > 0) {
                $pesanSukses .= ' Namun, beberapa komponen dilewati karena Rekening berikut tidak ditemukan di Master Korek: '.implode(', ', array_unique($korekNotFound));
            }

            return back()->with('success', $pesanSukses);

        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors(['error' => 'Gagal mengimpor data: '.$e->getMessage()]);
        }
    }

    // Method untuk Update Multi Komponen
    public function updateMultiKomponen(Request $request, $id)
    {
        // Validasi
        $request->validate([
            'edit_rincian' => 'required|array|min:1',
            'edit_rincian.*.id' => 'required|exists:rkas_manuals,id',
            'edit_rincian.*.volume' => 'required|integer|min:1',
            'edit_rincian.*.keterangan' => 'required|string',
        ]);

        $schoolId = auth()->user()->sekolah_id ?? auth()->user()->school_id;
        $kegiatan = $this->kegiatanPerencanaanQuery($schoolId)->findOrFail($id);

        // Cek PPN Global untuk Edit
        $pakaiPpn = $request->has('edit_pakai_ppn');
        $persenPpn = $pakaiPpn ? 0.12 : 0;

        DB::beginTransaction();
        try {
            foreach ($request->edit_rincian as $item) {
                // Ambil data RKAS yang akan diupdate
                $rkas = \App\Models\RkasManual::where('id', $item['id'])
                    ->where('school_id', $schoolId)
                    ->where('kegiatan_manual_id', $kegiatan->id)
                    ->when($this->tahunPerencanaanAktif(), fn ($query, $tahun) => $query->where('tahun_anggaran', $tahun))
                    ->firstOrFail();

                // Hitung ulang berdasarkan volume baru
                $subTotal = $rkas->harga_satuan * $item['volume'];
                $nilaiPpn = $subTotal * $persenPpn;
                $totalAkhir = $subTotal + $nilaiPpn;

                // Update data
                $rkas->update([
                    'volume' => $item['volume'],
                    'jumlah_harga' => $subTotal,
                    'ppn' => $nilaiPpn,
                    'total_akhir' => $totalAkhir,
                    'keterangan' => $item['keterangan'],
                ]);
            }

            DB::commit();

            return back()->with('success', 'Berhasil memperbarui '.count($request->edit_rincian).' rincian komponen.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors(['error' => 'Gagal memperbarui rincian: '.$e->getMessage()]);
        }
    }

    public function destroyMultiKomponen(\Illuminate\Http\Request $request, $id)
    {
        $schoolId = auth()->user()->sekolah_id ?? auth()->user()->school_id;
        $kegiatan = $this->kegiatanPerencanaanQuery($schoolId)->findOrFail($id);
        // Mendekode JSON array ID yang dikirim oleh Javascript tadi
        $ids = json_decode($request->ids, true);

        if (is_array($ids) && count($ids) > 0) {
            // Hapus semua rincian yang ID-nya ada di dalam array tersebut
            $deleted = \App\Models\RkasManual::whereIn('id', $ids)
                ->where('kegiatan_manual_id', $kegiatan->id)
                ->where('school_id', $schoolId)
                ->when($this->tahunPerencanaanAktif(), fn ($query, $tahun) => $query->where('tahun_anggaran', $tahun))
                ->delete();

            return back()->with('success', $deleted.' rincian berhasil dihapus dari RKAS.');
        }

        return back()->withErrors(['error' => 'Tidak ada data rincian yang dipilih untuk dihapus.']);
    }

    /**
     * Menampilkan Form Tambah Kegiatan
     */
    public function create()
    {
        $schoolId = auth()->user()->sekolah_id ?? auth()->user()->school_id;
        $tahunPerencanaan = $this->tahunPerencanaanAktif();

        // Ambil data untuk dropdown
        $programs = \App\Models\Program::orderBy('nama_program', 'asc')->get();
        $sumberDanas = $this->sumberDanasUntukSekolah($schoolId)
            ->when($tahunPerencanaan, fn ($query) => $query->where('tahun', $tahunPerencanaan))
            ->orderBy('nama', 'asc')
            ->get();

        return view('kegiatan.create', compact('programs', 'sumberDanas', 'tahunPerencanaan'));
    }

    public function setTahunPerencanaanAktif(Request $request)
    {
        $validated = $request->validate([
            'tahun' => ['required', 'integer', 'between:2000,2100'],
        ]);
        $schoolId = auth()->user()->sekolah_id ?? auth()->user()->school_id;
        $tahunTersedia = $this->sumberDanasUntukSekolah($schoolId)
            ->where('tahun', $validated['tahun'])
            ->exists();

        if (! $tahunTersedia) {
            throw ValidationException::withMessages([
                'tahun' => 'Tahun perencanaan yang dipilih belum tersedia untuk sekolah Anda.',
            ]);
        }

        $user = auth()->user();
        $user->tahun_perencanaan_aktif = $validated['tahun'];
        $user->save();

        $schoolId = $user->sekolah_id ?? $user->school_id;
        $anggaran = \App\Models\Anggaran::where('sekolah_id', $schoolId)
            ->where('tahun', $validated['tahun'])
            ->orderBy('id')
            ->first();

        if ($anggaran) {
            \App\Models\Anggaran::where('sekolah_id', $schoolId)->update(['is_aktif' => false]);
            $anggaran->update(['is_aktif' => true]);

            $sekolah = $user->sekolah;
            if ($sekolah) {
                $sekolah->update(['anggaran_id_aktif' => $anggaran->id]);
            }
        }

        return redirect()->route('rencana.dashboard')
            ->with('success', "Tahun {$validated['tahun']} ditetapkan sebagai tahun aktif perencanaan.");
    }

    /**
     * Endpoint untuk AJAX Dropdown Sub Program
     */
    public function getSubPrograms(\Illuminate\Http\Request $request)
    {
        $subPrograms = \App\Models\SubProgram::where('program_id', $request->program_id)
            ->orderBy('nama_sub_program', 'asc')
            ->get();

        return response()->json($subPrograms);
    }

    /**
     * Menyimpan Data Kegiatan Baru
     */
    public function store(\Illuminate\Http\Request $request)
    {
        // 1. Validasi diubah: sub_program_id sekarang adalah ARRAY
        $validated = $request->validate([
            'sumber_dana_id' => 'nullable|integer',
            'program_id' => 'required|exists:programs,id',
            'sub_program_id' => 'required|array|min:1', // Wajib pilih minimal 1 checkbox
            'sub_program_id.*' => 'exists:sub_programs,id',
            'id_kegiatan' => 'nullable|string|max:50',
        ], [
            'sub_program_id.required' => 'Bapak harus mencentang minimal satu Sub Program.',
        ]);

        $schoolId = auth()->user()->sekolah_id ?? auth()->user()->school_id;
        $tahunPerencanaan = $this->tahunPerencanaanAktif();
        $sumberDanaId = $validated['sumber_dana_id'] ?? null;
        $sumberDana = $this->sumberDanasUntukSekolah($schoolId)
            ->whereKey($sumberDanaId)
            ->first();
        if (! $sumberDana || ($tahunPerencanaan && (int) $sumberDana->tahun !== $tahunPerencanaan)) {
            throw ValidationException::withMessages([
                'sumber_dana_id' => 'Pilih sumber dana yang tersedia pada tahun perencanaan aktif.',
            ]);
        }

        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
            $count = 0; // Penghitung jumlah kegiatan yang berhasil dibuat
            $inputManualId = $request->id_kegiatan;

            // 2. Looping sebanyak checkbox yang dicentang
            foreach ($request->sub_program_id as $subId) {
                $idKegiatan = $inputManualId;

                // Jika ID Kosong, Generate Otomatis
                if (empty($idKegiatan)) {
                    do {
                        $randomCode = strtoupper(\Illuminate\Support\Str::random(6));
                        $idKegiatan = 'KGT-'.$randomCode;
                        $exists = \App\Models\KegiatanManual::where('school_id', $schoolId)
                            ->where('id_kegiatan', $idKegiatan)
                            ->exists();
                    } while ($exists);
                }

                \App\Models\KegiatanManual::create([
                    'school_id' => $schoolId,
                    'program_id' => $request->program_id,
                    'sub_program_id' => $subId, // Simpan ID Sub Program dari loop saat ini
                    'sumber_dana_id' => $sumberDanaId,
                    'id_kegiatan' => $idKegiatan,
                ]);

                // Reset ID Manual agar kegiatan berikutnya tetap di-generate acak
                // jika user tidak mengisi kolom ID secara spesifik
                if (empty($request->id_kegiatan)) {
                    $idKegiatan = null;
                }

                $count++;
            }

            \Illuminate\Support\Facades\DB::commit();

            return redirect()->route('rencana.kegiatan.index')
                ->with('success', "Berhasil menambahkan $count kegiatan baru sekaligus.");

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\DB::rollBack();

            return back()->withErrors(['error' => 'Gagal menyimpan kegiatan: '.$e->getMessage()])->withInput();
        }
    }

    public function destroy($id)
    {
        $schoolId = auth()->user()->sekolah_id ?? auth()->user()->school_id;
        $kegiatan = $this->kegiatanPerencanaanQuery($schoolId)->whereKey($id)->firstOrFail();

        $kegiatan->delete();

        return back()->with('success', 'Kegiatan beserta seluruh rincian anggarannya berhasil dihapus.');
    }

    public function rekapAnggaran(\Illuminate\Http\Request $request)
    {
        $schoolId = auth()->user()->sekolah_id ?? auth()->user()->school_id;
        $tahunPerencanaan = $this->tahunPerencanaanAktif();
        $listSumberDana = $this->sumberDanasUntukSekolah($schoolId)
            ->when($tahunPerencanaan, fn ($query) => $query->where('tahun', $tahunPerencanaan))
            ->orderBy('tahun', 'desc')
            ->orderBy('nama', 'asc')
            ->get();
        $sumberDanaId = $request->query('sumber_dana_id');

        $rekap = [];
        $rekapRekening = []; // <-- WADAH BARU UNTUK REKAP KODE REKENING
        $grandTotal = 0;
        $sumberDana = null;

        if ($sumberDanaId) {
            $sumberDana = $this->sumberDanasUntukSekolah($schoolId)
                ->when($tahunPerencanaan, fn ($query) => $query->where('tahun', $tahunPerencanaan))
                ->whereKey($sumberDanaId)
                ->firstOrFail();

            $rkasData = \App\Models\RkasManual::with([
                'kegiatanManual.program',
                'korek',
            ])
                ->where('sumber_dana_id', $sumberDanaId)
                ->where('school_id', $schoolId)
                ->when($tahunPerencanaan, fn ($query) => $query->where('tahun_anggaran', $tahunPerencanaan))
                ->get();

            foreach ($rkasData as $rkas) {
                $namaProgram = $rkas->kegiatanManual->program->nama_program ?? 'Program Tidak Diketahui';
                $kodeRekening = $rkas->korek
                    ? $rkas->korek->ket
                    : 'Rekening Tidak Diketahui';

                // 1. REKAP BERDASARKAN PROGRAM
                if (! isset($rekap[$namaProgram])) {
                    $rekap[$namaProgram] = [
                        'total_program' => 0,
                        'rekening' => [],
                    ];
                }
                if (! isset($rekap[$namaProgram]['rekening'][$kodeRekening])) {
                    $rekap[$namaProgram]['rekening'][$kodeRekening] = 0;
                }

                $rekap[$namaProgram]['rekening'][$kodeRekening] += $rkas->total_akhir;
                $rekap[$namaProgram]['total_program'] += $rkas->total_akhir;

                // 2. REKAP BERDASARKAN KODE REKENING MURNI
                if (! isset($rekapRekening[$kodeRekening])) {
                    $rekapRekening[$kodeRekening] = 0;
                }
                $rekapRekening[$kodeRekening] += $rkas->total_akhir;

                $grandTotal += $rkas->total_akhir;
            }

            // Urutkan rekap rekening berdasarkan abjad/nomor kode
            ksort($rekapRekening);
        }

        // Jangan lupa tambahkan $rekapRekening ke dalam compact()
        return view('kegiatan.rekap_program_rekening', compact('rekap', 'rekapRekening', 'sumberDana', 'grandTotal', 'listSumberDana', 'sumberDanaId'));
    }

    public function dashboard()
    {
        $schoolId = auth()->user()->sekolah_id ?? auth()->user()->school_id;
        $tahunTersedia = $this->sumberDanasUntukSekolah($schoolId)
            ->select('tahun')
            ->distinct()
            ->orderByDesc('tahun')
            ->pluck('tahun');
        $tahunPerencanaan = $this->tahunPerencanaanAktif();

        // 1. Hitung Total Anggaran Keseluruhan
        $totalAnggaran = \Illuminate\Support\Facades\DB::table('rkas_manuals')
            ->where('school_id', $schoolId)
            ->when($tahunPerencanaan, fn ($query) => $query->where('tahun_anggaran', $tahunPerencanaan))
            ->sum('total_akhir');

        // 2. Hitung Jumlah Kegiatan Perencanaan
        $totalKegiatan = \App\Models\KegiatanManual::where('school_id', $schoolId)
            ->when($tahunPerencanaan, fn ($query) => $query->whereHas(
                'sumberDana',
                fn ($query) => $query->where('tahun', $tahunPerencanaan)
            ))
            ->count();

        // 3. Hitung Jumlah Sumber Dana
        $totalSumberDana = $this->sumberDanasUntukSekolah($schoolId)
            ->when($tahunPerencanaan, fn ($query) => $query->where('tahun', $tahunPerencanaan))
            ->count();

        // 4. Rekap Anggaran per Sumber Dana
        $rekapPerSumberDana = \Illuminate\Support\Facades\DB::table('rkas_manuals')
            ->join('sumber_dana_manuals', 'rkas_manuals.sumber_dana_id', '=', 'sumber_dana_manuals.id')
            ->where('rkas_manuals.school_id', $schoolId)
            ->when($tahunPerencanaan, fn ($query) => $query->where('rkas_manuals.tahun_anggaran', $tahunPerencanaan))
            ->select(
                'sumber_dana_manuals.nama',
                'sumber_dana_manuals.tahun',
                \Illuminate\Support\Facades\DB::raw('SUM(rkas_manuals.total_akhir) as total')
            )
            ->groupBy('sumber_dana_manuals.nama', 'sumber_dana_manuals.tahun')
            ->orderBy('sumber_dana_manuals.tahun', 'desc')
            ->get();

        // 5. Ambil 5 Kegiatan Terakhir yang diedit/ditambah
        $kegiatanTerbaru = \App\Models\KegiatanManual::with(['program', 'sumberDana'])
            ->where('school_id', $schoolId)
            ->when($tahunPerencanaan, fn ($query) => $query->whereHas(
                'sumberDana',
                fn ($query) => $query->where('tahun', $tahunPerencanaan)
            ))
            ->orderBy('updated_at', 'desc')
            ->take(5)
            ->get();

        return view('kegiatan.dashboard', compact(
            'totalAnggaran', 'totalKegiatan', 'totalSumberDana', 'rekapPerSumberDana', 'kegiatanTerbaru', 'tahunTersedia', 'tahunPerencanaan'
        ));
    }

    private function sumberDanasUntukSekolah($schoolId)
    {
        return SumberDanaManual::query()
            ->where(function ($query) use ($schoolId) {
                $query->where('school_id', $schoolId)
                    ->orWhereNull('school_id');
            });
    }

    private function kegiatanPerencanaanQuery($schoolId)
    {
        $tahun = $this->tahunPerencanaanAktif();

        return \App\Models\KegiatanManual::query()
            ->where('school_id', $schoolId)
            ->when($tahun, fn ($query) => $query->whereHas(
                'sumberDana',
                fn ($sumberDanaQuery) => $sumberDanaQuery->where('tahun', $tahun)
            ));
    }

    private function tahunPerencanaanAktif(): ?int
    {
        $user = auth()->user();
        $tahun = $user->tahun_perencanaan_aktif;
        if (! $tahun) {
            $schoolId = $user->sekolah_id ?? $user->school_id;
            $tahun = $this->sumberDanasUntukSekolah($schoolId)->max('tahun');
        }

        return $tahun ? (int) $tahun : null;
    }

    private function komponenGlobalIds(?int $tahun = null)
    {
        return KomponenManual::query()
            ->when($tahun, fn ($query) => $query->whereIn('tahun', [$tahun, 0]))
            ->selectRaw('COALESCE(MAX(CASE WHEN school_id = 0 THEN id END), MAX(id))')
            ->groupBy('korek_id', 'id_komponen', 'tahun');
    }

    public function rekonsiliasi(\Illuminate\Http\Request $request, $id)
    {
        $schoolId = auth()->user()->sekolah_id ?? auth()->user()->school_id;
        $tahunPerencanaan = $this->tahunPerencanaanAktif();
        $kegiatan = $this->kegiatanPerencanaanQuery($schoolId)
            ->with(['program', 'sumberDana'])
            ->findOrFail($id);

        $rincianLokal = \App\Models\RkasManual::where('kegiatan_manual_id', $id)
            ->where('school_id', $schoolId)
            ->when($tahunPerencanaan, fn ($query) => $query->where('tahun_anggaran', $tahunPerencanaan))
            ->get();

        $hasil = null;

        if ($request->hasFile('file_json')) {
            $jsonContent = file_get_contents($request->file('file_json')->getPathname());
            $dinas = json_decode($jsonContent, true);

            if (isset($dinas['data'])) {
                $hasil = [];
                $matchedLokalIds = []; // Wadah untuk melacak ID lokal yang sudah punya pasangan

                // TAHAP 1: Cek dari JSON Dinas ke Database Lokal
                foreach ($dinas['data'] as $item) {
                    $totalDinas = (float) $item['totalharga'];

                    // Cari kecocokan. Syaratnya: Namanya sama, harganya sama, dan BELUM PERNAH dipasangkan sebelumnya.
                    $match = $rincianLokal->first(function ($l) use ($item, $matchedLokalIds) {
                        return ! in_array($l->id, $matchedLokalIds)
                               && strtolower(trim($l->nama_komponen)) === strtolower(trim($item['namakomponen']))
                               && (float) $l->harga_satuan == (float) $item['hargasatuan'];
                    });

                    if ($match) {
                        $matchedLokalIds[] = $match->id; // Kunci ID-nya agar tidak dipasangkan ganda
                        $totalLokal = $match->total_akhir;
                        $status = (abs($totalLokal - $totalDinas) < 1) ? 'Sesuai' : 'Selisih';

                        $hasil[] = [
                            'nama' => $item['namakomponen'],
                            'spek' => $item['spek'] ?? '-',
                            'vol_dinas' => $item['koefisien'],
                            'total_dinas' => $totalDinas,
                            'total_lokal' => $totalLokal,
                            'status' => $status,
                        ];
                    } else {
                        // Kasus A: Ada di Dinas, tapi Bapak belum input di Lokal
                        $hasil[] = [
                            'nama' => $item['namakomponen'],
                            'spek' => $item['spek'] ?? '-',
                            'vol_dinas' => $item['koefisien'],
                            'total_dinas' => $totalDinas,
                            'total_lokal' => 0,
                            'status' => 'Tidak Ada di Lokal',
                        ];
                    }
                }

                // TAHAP 2: Cek sisanya di Database Lokal yang tidak punya pasangan dari Dinas
                foreach ($rincianLokal as $lokal) {
                    if (! in_array($lokal->id, $matchedLokalIds)) {
                        // Kasus B: Bapak input di Lokal, tapi di JSON Dinas tidak ada (mungkin salah nama/harga/salah kamar)
                        $hasil[] = [
                            'nama' => $lokal->nama_komponen,
                            'spek' => $lokal->spesifikasi ?? '-',
                            'vol_dinas' => '-',
                            'total_dinas' => 0,
                            'total_lokal' => $lokal->total_akhir,
                            'status' => 'Tidak Ada di Dinas',
                        ];
                    }
                }
            }
        }

        return view('kegiatan.rekonsiliasi', compact('kegiatan', 'hasil'));
    }

    public function cekJson(\Illuminate\Http\Request $request)
    {
        $groupedData = null;
        $metaData = null;
        $errorMsg = null;
        $totalKeseluruhan = 0;

        if ($request->isMethod('post') && $request->hasFile('file_json')) {
            try {
                $files = $request->file('file_json');
                if (! is_array($files)) {
                    $files = [$files];
                }

                $allJsonData = [];
                $kumpulanSekolah = [];
                $kumpulanKategori = [];

                foreach ($files as $file) {
                    $content = file_get_contents($file->getPathname());
                    $decoded = json_decode($content, true);

                    if (json_last_error() !== JSON_ERROR_NONE || ! isset($decoded['data'])) {
                        continue;
                    }

                    // --- LOGIKA PENTING: Beri Label Kode Sekolah pada setiap item ---
                    $kodeSekolahAsal = $decoded['meta_kode_sekolah'] ?? 'N/A';

                    $dataDenganLabel = array_map(function ($item) use ($kodeSekolahAsal) {
                        $item['kode_sekolah_asal'] = $kodeSekolahAsal; // Sisipkan kode sekolah ke item

                        return $item;
                    }, $decoded['data']);

                    $allJsonData = array_merge($allJsonData, $dataDenganLabel);
                    // ----------------------------------------------------------------

                    if (isset($decoded['meta_kode_sekolah'])) {
                        $kumpulanSekolah[] = $decoded['meta_kode_sekolah'];
                    }
                    if (isset($decoded['meta_kategori'])) {
                        $kumpulanKategori[] = $decoded['meta_kategori'];
                    }
                }

                $metaData = [
                    'kode_sekolah' => ! empty($kumpulanSekolah) ? implode(', ', array_unique($kumpulanSekolah)) : '-',
                    'kategori' => ! empty($kumpulanKategori) ? implode(' & ', array_unique($kumpulanKategori)) : '-',
                ];

                $groupedData = [];
                foreach ($allJsonData as $item) {
                    $kegiatan = strip_tags($item['namasub'] ?? $item['giatsubteks'] ?? 'Kegiatan Tidak Diketahui');
                    $kegiatan = trim(preg_replace('/\s+/', ' ', $kegiatan));
                    $keterangan = trim($item['keterangan'] ?? 'Tanpa Keterangan');
                    $totalAkhir = (float) $item['totalharga'];
                    $totalKeseluruhan += $totalAkhir;

                    if (! isset($groupedData[$kegiatan])) {
                        $groupedData[$kegiatan] = [];
                    }
                    if (! isset($groupedData[$kegiatan][$keterangan])) {
                        $groupedData[$kegiatan][$keterangan] = ['total_anggaran_keterangan' => 0, 'items' => []];
                    }

                    $groupedData[$kegiatan][$keterangan]['total_anggaran_keterangan'] += $totalAkhir;
                    $groupedData[$kegiatan][$keterangan]['items'][] = $item;
                }
            } catch (\Exception $e) {
                $errorMsg = $e->getMessage();
            }
        }

        return view('kegiatan.cek_json', compact('groupedData', 'metaData', 'totalKeseluruhan', 'errorMsg'));
    }
}
