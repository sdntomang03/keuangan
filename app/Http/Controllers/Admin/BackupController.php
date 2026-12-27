<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Anggaran;
use App\Models\Belanja;
use App\Models\BelanjaFoto;
use App\Models\Ekskul;
use App\Models\LaporanEkskul;
use App\Models\Sekolah;
use App\Models\SpjEkskul;
use App\Models\Surat;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class BackupController extends Controller
{
    public function index()
    {
        $tahunTersedia = Anggaran::query()
            ->whereNotNull('tahun')
            ->distinct()
            ->orderByDesc('tahun')
            ->pluck('tahun');
        $sekolahs = Sekolah::query()->orderBy('nama_sekolah')->get(['id', 'nama_sekolah']);

        return view('admin.backup.index', compact('tahunTersedia', 'sekolahs'));
    }

    public function download(Request $request)
    {
        try {
            $validated = $request->validate([
                'tahun' => 'required|integer',
                'periode' => 'required|in:setahun,triwulan_1,triwulan_2,triwulan_3,triwulan_4',
                'sekolah_id' => 'required|integer|exists:sekolahs,id',
                'modules' => 'required|array|min:1',
                'modules.*' => 'required|in:belanja,persuratan,ekskul',
            ]);

            [$start, $end] = $this->periodRange((int) $validated['tahun'], $validated['periode']);
            $backupDir = storage_path('app/private/module-backups');
            File::ensureDirectoryExists($backupDir);
            $archivePath = $backupDir.'/BACKUP_'.$validated['tahun'].'_'.strtoupper($validated['periode']).'_S'.$validated['sekolah_id'].'_'.time().'.zip';

            $zip = new ZipArchive;
            if ($zip->open($archivePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                return back()->with('error', 'Tidak dapat membuat arsip backup.');
            }

            foreach ($validated['modules'] as $module) {
                $data = match ($module) {
                    'belanja' => $this->belanjaData($start, $end, (int) $validated['sekolah_id']),
                    'persuratan' => $this->suratData(
                        $start,
                        $end,
                        $validated['periode'],
                        (int) $validated['tahun'],
                        (int) $validated['sekolah_id'],
                    ),
                    'ekskul' => $this->ekskulData($start, $end, (int) $validated['sekolah_id']),
                };

                $json = json_encode([
                    'module' => $module,
                    'tahun' => (int) $validated['tahun'],
                    'periode' => $validated['periode'],
                    'sekolah_id' => (int) $validated['sekolah_id'],
                    'nama_sekolah' => Sekolah::find((int) $validated['sekolah_id'])?->nama_sekolah,
                    'start' => $start->toDateString(),
                    'end' => $end->toDateString(),
                    'generated_at' => now()->toIso8601String(),
                    'data' => $data,
                ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

                $zip->addFromString($module.'.json', $json ?: '[]');
            }

            $zip->close();

            return response()->download(
                $archivePath,
                'BACKUP_'.$validated['tahun'].'_'.strtoupper($validated['periode']).'_S'.$validated['sekolah_id'].'.zip',
            );
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Backup gagal dibuat: '.$e->getMessage());
        }
    }

    public function downloadDatabase()
    {
        try {
            Artisan::call('backup:run', [
                '--only-db' => true,
                '--disable-notifications' => true,
            ]);
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Backup database gagal dibuat: '.$e->getMessage());
        }

        $disk = Storage::disk('local');
        $backupName = (string) config('backup.backup.name', 'laravel-backup');
        $files = array_values(array_filter(
            $disk->files($backupName),
            fn (string $file) => str_ends_with(strtolower($file), '.zip'),
        ));

        if ($files === []) {
            return back()->with('error', 'File backup database tidak ditemukan.');
        }

        usort(
            $files,
            fn (string $left, string $right) => $disk->lastModified($right) <=> $disk->lastModified($left),
        );

        $latest = $files[0];

        return response()->download($disk->path($latest), basename($latest));
    }

    public function downloadPhotos(Request $request)
    {
        $validated = $request->validate([
            'tahun' => 'required|integer',
            'periode' => 'required|in:setahun,triwulan_1,triwulan_2,triwulan_3,triwulan_4',
            'sekolah_id' => 'required|integer|exists:sekolahs,id',
        ]);

        [$start, $end] = $this->periodRange((int) $validated['tahun'], $validated['periode']);
        $sekolah = Sekolah::findOrFail((int) $validated['sekolah_id']);

        $triwulan = str_starts_with($validated['periode'], 'triwulan_')
            ? (int) substr($validated['periode'], -1)
            : null;

        $photos = BelanjaFoto::query()
            ->whereHas('belanja', function ($query) use ($sekolah) {
                $query->where(function ($belanjaQuery) use ($sekolah) {
                    $belanjaQuery
                        ->whereHas('anggaran', fn ($anggaran) => $anggaran->where('sekolah_id', $sekolah->id))
                        ->orWhereHas('user', fn ($user) => $user->where('sekolah_id', $sekolah->id));
                });
            })
            ->with(['belanja.anggaran', 'belanja.user'])
            ->get()
            ->filter(function (BelanjaFoto $foto) use ($validated, $triwulan) {
                $belanja = $foto->belanja;
                if (! $belanja) {
                    return false;
                }

                $tahun = (int) $validated['tahun'];
                $fotoDate = $foto->tanggal ? Carbon::parse($foto->tanggal) : null;
                $belanjaDate = $belanja->tanggal ? Carbon::parse($belanja->tanggal) : null;
                $years = collect([
                    $fotoDate?->year,
                    $belanjaDate?->year,
                    $belanja->anggaran?->tahun ? (int) $belanja->anggaran->tahun : null,
                ])->filter()->unique();

                if (! $years->contains($tahun)) {
                    return false;
                }

                if ($triwulan === null) {
                    return true;
                }

                $monthRanges = [
                    1 => [1, 3],
                    2 => [4, 6],
                    3 => [7, 9],
                    4 => [10, 12],
                ];
                [$startMonth, $endMonth] = $monthRanges[$triwulan];

                return (int) $belanja->tw === $triwulan
                    || ($fotoDate && $fotoDate->month >= $startMonth && $fotoDate->month <= $endMonth)
                    || ($belanjaDate && $belanjaDate->month >= $startMonth && $belanjaDate->month <= $endMonth);
            })
            ->values();

        $tempDir = storage_path('app/tmp');
        File::ensureDirectoryExists($tempDir);
        $archivePath = $tempDir.'/FOTO_SPJ_'.$sekolah->id.'_'.strtoupper($validated['periode']).'_'.time().'.zip';

        $zip = new ZipArchive;
        if ($zip->open($archivePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return back()->with('error', 'Tidak dapat membuat arsip foto dokumentasi SPJ.');
        }

        $addedFiles = 0;
        foreach ($photos as $foto) {
            $relativePath = ltrim((string) $foto->path, '/');
            $sourceCandidates = [
                Storage::disk('public')->path($relativePath),
                public_path('storage/'.$relativePath),
                public_path($relativePath),
                storage_path('app/public/'.$relativePath),
            ];
            $source = collect($sourceCandidates)->first(fn (string $path) => is_file($path));
            if (! $source) {
                continue;
            }

            $belanja = $foto->belanja;
            $anggaranText = strtoupper(
                ($belanja?->anggaran?->singkatan ?? '').' '.($belanja?->anggaran?->nama_anggaran ?? '')
            );
            $category = str_contains($anggaranText, 'BOP')
                ? 'BOP'
                : (str_contains($anggaranText, 'BOS') ? 'BOS' : 'LAINNYA');

            $tw = (int) ($belanja?->tw ?: 0);
            if ($tw < 1 || $tw > 4) {
                $date = $foto->tanggal ? Carbon::parse($foto->tanggal) : ($belanja?->tanggal ? Carbon::parse($belanja->tanggal) : null);
                $tw = $date ? (int) ceil($date->month / 3) : 0;
            }

            $folderBelanja = 'Belanja_'.preg_replace(
                '/[^A-Za-z0-9_-]+/',
                '_',
                (string) ($belanja?->no_bukti ?: $foto->belanja_id),
            );
            $folder = $category
                .'/Triwulan '.($tw > 0 ? $tw : '-')
                .'/'.$folderBelanja;

            $filename = basename((string) $foto->path);
            $internalPath = $folder.'/'.$filename;
            if ($zip->locateName($internalPath) !== false) {
                $extension = pathinfo($filename, PATHINFO_EXTENSION);
                $baseName = pathinfo($filename, PATHINFO_FILENAME);
                $internalPath = $folder.'/'.$baseName.'_'.($foto->id).($extension ? '.'.$extension : '');
            }

            if ($zip->addFile($source, $internalPath)) {
                $addedFiles++;
            }
        }

        $zip->close();

        if ($addedFiles === 0) {
            @unlink($archivePath);

            return back()->with('error', 'Tidak ada gambar dokumentasi SPJ pada periode dan sekolah yang dipilih.');
        }

        $schoolName = preg_replace('/[^A-Za-z0-9_-]+/', '_', (string) $sekolah->nama_sekolah);

        return response()->download(
            $archivePath,
            'FOTO_SPJ_'.$schoolName.'_'.strtoupper($validated['periode']).'.zip',
        )->deleteFileAfterSend(true);
    }

    public function results(Request $request)
    {
        $backupDir = storage_path('app/private/module-backups');
        File::ensureDirectoryExists($backupDir);

        $archives = collect(File::files($backupDir))
            ->filter(fn (\SplFileInfo $file) => strtolower($file->getExtension()) === 'zip')
            ->sortByDesc(fn (\SplFileInfo $file) => $file->getMTime())
            ->values();

        $selectedArchive = basename((string) $request->query('archive', $archives->first()?->getFilename() ?? ''));
        $selectedFile = $backupDir.DIRECTORY_SEPARATOR.$selectedArchive;
        $availableModules = [];
        $selectedModule = (string) $request->query('module', '');
        $json = null;

        if ($request->session()->has('imported_backup_json')) {
            $selectedArchive = 'Unggah: '.$request->session()->get('imported_backup_filename', 'backup.json');
            $json = $request->session()->get('imported_backup_json');
            $selectedModule = (string) ($json['module'] ?? $request->session()->get('imported_backup_module', ''));
            $availableModules = $selectedModule !== '' ? [$selectedModule] : [];
        } elseif ($selectedArchive !== '' && is_file($selectedFile)) {
            $zip = new ZipArchive;
            if ($zip->open($selectedFile) === true) {
                for ($index = 0; $index < $zip->numFiles; $index++) {
                    $name = $zip->getNameIndex($index);
                    if ($name && str_ends_with(strtolower($name), '.json')) {
                        $availableModules[] = pathinfo($name, PATHINFO_FILENAME);
                    }
                }

                if ($selectedModule === '' || ! in_array($selectedModule, $availableModules, true)) {
                    $selectedModule = $availableModules[0] ?? '';
                }

                if ($selectedModule !== '') {
                    $content = $zip->getFromName($selectedModule.'.json');
                    $json = $content !== false ? json_decode($content, true) : null;
                }
                $zip->close();
            }
        }

        $friendlySections = $json ? $this->friendlySections($json) : [];

        return view('admin.backup.results', compact(
            'archives',
            'selectedArchive',
            'availableModules',
            'selectedModule',
            'json',
            'friendlySections',
        ));
    }

    public function importJson(Request $request)
    {
        $request->validate([
            'file_json' => 'required|file|mimetypes:application/json,text/plain|max:10240',
        ]);

        $content = file_get_contents($request->file('file_json')->getRealPath());
        $json = json_decode($content, true);
        if (! is_array($json)) {
            return back()->with('error', 'File JSON tidak valid.');
        }

        return redirect()->route('admin.backup.results')->with([
            'imported_backup_json' => $json,
            'imported_backup_filename' => $request->file('file_json')->getClientOriginalName(),
            'imported_backup_module' => (string) ($json['module'] ?? ''),
        ]);
    }

    public function downloadJson(Request $request)
    {
        $archive = basename((string) $request->query('archive', ''));
        $module = (string) $request->query('module', '');
        $file = storage_path('app/private/module-backups/'.$archive);

        if ($archive === '' || $module === '' || ! is_file($file)) {
            abort(404);
        }

        $zip = new ZipArchive;
        if ($zip->open($file) !== true) {
            abort(404);
        }

        $content = $zip->getFromName($module.'.json');
        $zip->close();
        if ($content === false) {
            abort(404);
        }

        return response()->streamDownload(
            fn () => print($content),
            $module.'.json',
            ['Content-Type' => 'application/json'],
        );
    }

    public function deleteArchive(Request $request)
    {
        $archive = basename((string) $request->input('archive', ''));
        $file = storage_path('app/private/module-backups/'.$archive);
        if ($archive !== '' && is_file($file)) {
            @unlink($file);
        }

        return redirect()->route('admin.backup.results')->with('success', 'Arsip backup JSON berhasil dihapus.');
    }

    public function deleteModule(Request $request)
    {
        $archive = basename((string) $request->input('archive', ''));
        $module = (string) $request->input('module', '');
        $file = storage_path('app/private/module-backups/'.$archive);
        if ($archive === '' || $module === '' || ! is_file($file)) {
            return back()->with('error', 'Arsip atau modul tidak ditemukan.');
        }

        $zip = new ZipArchive;
        if ($zip->open($file) !== true) {
            return back()->with('error', 'Arsip backup tidak dapat dibuka.');
        }

        $zip->deleteName($module.'.json');
        $remaining = $zip->numFiles;
        $zip->close();

        if ($remaining === 0) {
            @unlink($file);
        }

        return redirect()->route('admin.backup.results', ['archive' => $archive])->with('success', "Modul {$module} berhasil dihapus.");
    }

    private function friendlySections(array $json): array
    {
        $module = (string) ($json['module'] ?? '');
        $data = $json['data'] ?? [];

        if ($module === 'belanja') {
            $rows = is_array($data) ? array_values($data) : [];
            $rincianRows = [];
            $pajakRows = [];
            foreach ($rows as $belanja) {
                $detailKomponen = $belanja['rincian_komponen'] ?? $belanja['rincis'] ?? [];
                foreach (array_values($detailKomponen) as $rinci) {
                    $rincianRows[] = [
                        'no_bukti' => $belanja['no_bukti'] ?? '-',
                        'tanggal' => $belanja['tanggal'] ?? '-',
                        'namakomponen' => $rinci['nama_komponen'] ?? $rinci['namakomponen'] ?? '-',
                        'spek' => $rinci['spesifikasi'] ?? $rinci['spek'] ?? '-',
                        'volume' => $rinci['volume'] ?? '-',
                        'harga_satuan' => $rinci['harga_satuan'] ?? '-',
                        'total_bruto' => $rinci['total_bruto'] ?? '-',
                    ];
                }
                foreach (array_values($belanja['pajaks'] ?? []) as $pajak) {
                    $pajakRows[] = [
                        'no_bukti' => $belanja['no_bukti'] ?? '-',
                        'jenis_pajak' => $pajak['master_pajak']['nama_pajak']
                            ?? $pajak['master_pajak']['nama']
                            ?? $pajak['master_pajak']['jenis']
                            ?? '-',
                        'nominal' => $pajak['nominal'] ?? '-',
                        'is_terima' => $pajak['is_terima'] ?? '-',
                        'is_setor' => $pajak['is_setor'] ?? '-',
                    ];
                }
            }

            return [[
                'title' => 'Data Belanja',
                'columns' => [
                    'tanggal' => 'Tanggal',
                    'no_bukti' => 'No. Bukti',
                    'uraian' => 'Uraian',
                    'tw' => 'TW',
                    'subtotal' => 'Subtotal',
                    'ppn' => 'PPN',
                    'transfer' => 'Transfer',
                    'status' => 'Status',
                ],
                'rows' => $rows,
            ], [
                'title' => 'Rincian Belanja',
                'columns' => [
                    'no_bukti' => 'No. Bukti',
                    'tanggal' => 'Tanggal',
                    'namakomponen' => 'Komponen',
                    'spek' => 'Spesifikasi',
                    'volume' => 'Volume',
                    'harga_satuan' => 'Harga Satuan',
                    'total_bruto' => 'Total',
                ],
                'rows' => $rincianRows,
            ], [
                'title' => 'Pajak Belanja',
                'columns' => [
                    'no_bukti' => 'No. Bukti',
                    'jenis_pajak' => 'Jenis Pajak',
                    'nominal' => 'Nominal',
                    'is_terima' => 'Terima',
                    'is_setor' => 'Setor',
                ],
                'rows' => $pajakRows,
            ]];
        }

        if ($module === 'persuratan') {
            $sections = [];
            $labels = [
                'daftar_surat' => 'Daftar Surat',
                'surat_permintaan_harga' => 'Surat Permintaan Harga',
                'surat_negosiasi_harga' => 'Surat Negosiasi Harga',
                'surat_pesanan' => 'Surat Pesanan',
                'belanja_dengan_surat' => 'Belanja dan Surat',
            ];

            foreach ($labels as $key => $title) {
                $rows = is_array($data[$key] ?? null) ? array_values($data[$key]) : [];
                if ($key === 'belanja_dengan_surat') {
                    $rows = array_map(function (array $row) {
                        $surats = array_values($row['surats'] ?? []);
                        $row['_surat'] = collect($surats)->map(fn ($surat) => ($surat['nomor_surat'] ?? '-').' ('.($surat['jenis_surat'] ?? '-').')')->implode(', ');
                        $row['_tujuan'] = $row['rekanan']['nama_rekanan'] ?? $row['rekanan']['nama'] ?? '-';
                        return $row;
                    }, $rows);
                } else {
                    $rows = array_map(function (array $row) {
                        $row['tujuan_cv'] = $row['tujuan_cv']
                            ?? $row['belanja']['rekanan']['nama_rekanan']
                            ?? $row['belanja']['rekanan']['nama']
                            ?? '-';
                        $row['no_bukti_belanja'] = $row['no_bukti_belanja']
                            ?? $row['belanja']['no_bukti']
                            ?? '-';

                        return $row;
                    }, $rows);
                }

                $sections[] = [
                    'title' => $title,
                    'columns' => $key === 'belanja_dengan_surat'
                        ? ['tanggal' => 'Tanggal', 'no_bukti' => 'No. Bukti', 'uraian' => 'Uraian', '_tujuan' => 'Tujuan / CV', '_surat' => 'Surat']
                        : ['tanggal_surat' => 'Tanggal Surat', 'nomor_surat' => 'Nomor Surat', 'jenis_surat' => 'Jenis', 'tujuan_cv' => 'Tujuan / CV', 'no_bukti_belanja' => 'No. Bukti Belanja', 'keterangan' => 'Keterangan'],
                    'rows' => $rows,
                ];
            }

            return $sections;
        }

        if ($module === 'ekskul') {
            return [
                [
                    'title' => 'Ekskul',
                    'columns' => ['nama_ekskul' => 'Nama Ekskul', 'tw' => 'TW', 'pelatih' => 'Pelatih', 'materi' => 'Materi'],
                    'rows' => is_array($data['ekskul'] ?? null) ? array_values($data['ekskul']) : [],
                ],
                [
                    'title' => 'Laporan Ekskul',
                    'columns' => ['tanggal_kegiatan' => 'Tanggal', 'materi' => 'Materi', 'catatan' => 'Catatan'],
                    'rows' => is_array($data['laporan'] ?? null) ? array_values($data['laporan']) : [],
                ],
                [
                    'title' => 'SPJ Ekskul',
                    'columns' => ['nama_ekskul' => 'Nama Ekskul', 'tw' => 'TW', 'pelatih' => 'Pelatih', 'belanja_id' => 'ID Belanja'],
                    'rows' => is_array($data['spj'] ?? null) ? array_values($data['spj']) : [],
                ],
            ];
        }

        return [[
            'title' => 'Data Backup',
            'columns' => [],
            'rows' => [],
        ]];
    }

    private function periodRange(int $tahun, string $periode): array
    {
        return match ($periode) {
            'triwulan_1' => [Carbon::create($tahun, 1, 1)->startOfDay(), Carbon::create($tahun, 3, 31)->endOfDay()],
            'triwulan_2' => [Carbon::create($tahun, 4, 1)->startOfDay(), Carbon::create($tahun, 6, 30)->endOfDay()],
            'triwulan_3' => [Carbon::create($tahun, 7, 1)->startOfDay(), Carbon::create($tahun, 9, 30)->endOfDay()],
            'triwulan_4' => [Carbon::create($tahun, 10, 1)->startOfDay(), Carbon::create($tahun, 12, 31)->endOfDay()],
            default => [Carbon::create($tahun, 1, 1)->startOfDay(), Carbon::create($tahun, 12, 31)->endOfDay()],
        };
    }

    private function belanjaData(Carbon $start, Carbon $end, int $sekolahId): array
    {
        return Belanja::query()
            ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
            ->whereHas('anggaran', fn ($query) => $query->where('sekolah_id', $sekolahId))
            ->with(['anggaran', 'rekanan', 'korek', 'rincis.rkas', 'pajaks.masterPajak'])
            ->orderBy('tanggal')
            ->get()
            ->map(function (Belanja $belanja) {
                $row = $belanja->toArray();
                $row['rincian_komponen'] = $belanja->rincis->map(function ($rinci) {
                    return [
                        'idblrinci' => $rinci->idblrinci,
                        'nama_komponen' => $rinci->namakomponen
                            ?? $rinci->rkas?->namakomponen
                            ?? $rinci->rkas?->nama
                            ?? '-',
                        'spesifikasi' => $rinci->spek,
                        'volume' => $rinci->volume,
                        'bulan' => $rinci->bulan,
                        'harga_satuan' => $rinci->harga_satuan,
                        'harga_penawaran' => $rinci->harga_penawaran,
                        'total_bruto' => $rinci->total_bruto,
                    ];
                })->all();

                return $row;
            })
            ->all();
    }

    private function suratData(Carbon $start, Carbon $end, string $periode, int $tahun, int $sekolahId): array
    {
        $triwulan = str_starts_with($periode, 'triwulan_')
            ? (int) substr($periode, -1)
            : null;

        $suratQuery = Surat::query()->where('sekolah_id', $sekolahId);
        if ($triwulan !== null) {
            $suratQuery->where('triwulan', $triwulan)->whereYear('tanggal_surat', $tahun);
        } else {
            $suratQuery->whereBetween('tanggal_surat', [$start->toDateString(), $end->toDateString()]);
        }

        $surat = $suratQuery
            ->with(['belanja.rekanan', 'belanja.korek'])
            ->orderBy('tanggal_surat')
            ->get()
            ->map(function (Surat $surat) {
                $row = $surat->toArray();
                $row['tujuan_cv'] = $surat->belanja?->rekanan?->nama_rekanan
                    ?? $surat->belanja?->rekanan?->nama
                    ?? '-';
                $row['no_bukti_belanja'] = $surat->belanja?->no_bukti ?? '-';

                return $row;
            })
            ->all();

        $belanjaQuery = Belanja::query()
            ->whereHas('anggaran', fn ($query) => $query->where('sekolah_id', $sekolahId));
        if ($triwulan !== null) {
            $belanjaQuery->where('tw', $triwulan)->whereYear('tanggal', $tahun);
        } else {
            $belanjaQuery->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()]);
        }

        $belanjaDenganSurat = $belanjaQuery
            ->with([
                'surats',
                'rekanan',
                'korek',
                'anggaran',
            ])
            ->orderBy('tanggal')
            ->get()
            ->toArray();

        return [
            'daftar_surat' => $surat,
            'surat_permintaan_harga' => collect($surat)->where('jenis_surat', 'PH')->values()->all(),
            'surat_negosiasi_harga' => collect($surat)->where('jenis_surat', 'NH')->values()->all(),
            'surat_pesanan' => collect($surat)->where('jenis_surat', 'SP')->values()->all(),
            'belanja_dengan_surat' => $belanjaDenganSurat,
        ];
    }

    private function ekskulData(Carbon $start, Carbon $end, int $sekolahId): array
    {
        $ekskul = Ekskul::query()
            ->where('sekolah_id', $sekolahId)
            ->with(['laporans.fotos', 'user', 'sekolah'])
            ->whereHas('laporans', fn ($query) => $query->whereBetween('tanggal_kegiatan', [$start->toDateString(), $end->toDateString()]))
            ->orderBy('nama_ekskul')
            ->get()
            ->map(function (Ekskul $item) {
                $row = $item->toArray();
                $row['tw'] = $item->periode;
                $row['pelatih'] = $item->user?->name ?? $item->user?->nama ?? '-';
                $row['materi'] = collect($item->laporans)
                    ->map(fn (LaporanEkskul $laporan) => $laporan->materi)
                    ->filter()
                    ->implode('; ');

                return $row;
            })
            ->all();

        $laporan = LaporanEkskul::query()
            ->whereBetween('tanggal_kegiatan', [$start->toDateString(), $end->toDateString()])
            ->whereHas('ekskul', fn ($query) => $query->where('sekolah_id', $sekolahId))
            ->with(['ekskul', 'fotos'])
            ->orderBy('tanggal_kegiatan')
            ->get()
            ->toArray();

        $spj = SpjEkskul::query()
            ->whereHas('belanja', fn ($query) => $query
                ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
                ->whereHas('anggaran', fn ($anggaran) => $anggaran->where('sekolah_id', $sekolahId)))
            ->with(['details', 'ekskul', 'rekanan', 'belanja'])
            ->orderBy('id')
            ->get()
            ->map(function (SpjEkskul $item) {
                $row = $item->toArray();
                $row['pelatih'] = $item->rekanan?->nama_rekanan ?? '-';
                $row['nama_ekskul'] = $item->ekskul?->nama_ekskul ?? $item->ekskul?->nama ?? '-';

                return $row;
            })
            ->all();

        return [
            'ekskul' => $ekskul,
            'laporan' => $laporan,
            'spj' => $spj,
        ];
    }
}
