<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Anggaran;
use App\Models\Belanja;
use App\Models\Ekskul;
use App\Models\LaporanEkskul;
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

        return view('admin.backup.index', compact('tahunTersedia'));
    }

    public function download(Request $request)
    {
        $validated = $request->validate([
            'tahun' => 'required|integer',
            'periode' => 'required|in:setahun,triwulan_1,triwulan_2,triwulan_3,triwulan_4',
            'modules' => 'required|array|min:1',
            'modules.*' => 'required|in:belanja,persuratan,ekskul',
        ]);

        [$start, $end] = $this->periodRange((int) $validated['tahun'], $validated['periode']);
        $backupDir = storage_path('app/private/module-backups');
        File::ensureDirectoryExists($backupDir);
        $archivePath = $backupDir.'/BACKUP_'.$validated['tahun'].'_'.strtoupper($validated['periode']).'_'.time().'.zip';

        $zip = new ZipArchive;
        if ($zip->open($archivePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return back()->with('error', 'Tidak dapat membuat arsip backup.');
        }

        foreach ($validated['modules'] as $module) {
            $data = match ($module) {
                'belanja' => $this->belanjaData($start, $end),
                'persuratan' => $this->suratData(
                    $start,
                    $end,
                    $validated['periode'],
                    (int) $validated['tahun'],
                ),
                'ekskul' => $this->ekskulData($start, $end),
            };

            $json = json_encode([
                'module' => $module,
                'tahun' => (int) $validated['tahun'],
                'periode' => $validated['periode'],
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
            'BACKUP_'.$validated['tahun'].'_'.strtoupper($validated['periode']).'.zip',
        );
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

        if ($selectedArchive !== '' && is_file($selectedFile)) {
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

        return view('admin.backup.results', compact(
            'archives',
            'selectedArchive',
            'availableModules',
            'selectedModule',
            'json',
        ));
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

    private function belanjaData(Carbon $start, Carbon $end): array
    {
        return Belanja::query()
            ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
            ->with(['anggaran', 'rekanan', 'korek', 'rincis'])
            ->orderBy('tanggal')
            ->get()
            ->toArray();
    }

    private function suratData(Carbon $start, Carbon $end, string $periode, int $tahun): array
    {
        $triwulan = str_starts_with($periode, 'triwulan_')
            ? (int) substr($periode, -1)
            : null;

        $suratQuery = Surat::query();
        if ($triwulan !== null) {
            $suratQuery->where('triwulan', $triwulan)->whereYear('tanggal_surat', $tahun);
        } else {
            $suratQuery->whereBetween('tanggal_surat', [$start->toDateString(), $end->toDateString()]);
        }

        $surat = $suratQuery
            ->with(['belanja.rekanan', 'belanja.korek'])
            ->orderBy('tanggal_surat')
            ->get()
            ->toArray();

        $belanjaQuery = Belanja::query();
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

    private function ekskulData(Carbon $start, Carbon $end): array
    {
        $ekskul = Ekskul::query()
            ->with(['laporans.fotos', 'user', 'sekolah'])
            ->whereHas('laporans', fn ($query) => $query->whereBetween('tanggal_kegiatan', [$start->toDateString(), $end->toDateString()]))
            ->orderBy('nama_ekskul')
            ->get()
            ->toArray();

        $laporan = LaporanEkskul::query()
            ->whereBetween('tanggal_kegiatan', [$start->toDateString(), $end->toDateString()])
            ->with(['ekskul', 'fotos'])
            ->orderBy('tanggal_kegiatan')
            ->get()
            ->toArray();

        $spj = SpjEkskul::query()
            ->whereHas('belanja', fn ($query) => $query->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()]))
            ->with(['details', 'ekskul', 'rekanan', 'belanja'])
            ->orderBy('id')
            ->get()
            ->toArray();

        return [
            'ekskul' => $ekskul,
            'laporan' => $laporan,
            'spj' => $spj,
        ];
    }
}
