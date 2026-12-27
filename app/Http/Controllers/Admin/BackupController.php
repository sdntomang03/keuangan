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
        $tempDir = storage_path('app/tmp');
        File::ensureDirectoryExists($tempDir);
        $archivePath = $tempDir.'/backup-'.implode('-', $validated['modules']).'-'.$validated['tahun'].'-'.$validated['periode'].'-'.time().'.zip';

        $zip = new ZipArchive;
        if ($zip->open($archivePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return back()->with('error', 'Tidak dapat membuat arsip backup.');
        }

        foreach ($validated['modules'] as $module) {
            $data = match ($module) {
                'belanja' => $this->belanjaData($start, $end),
                'persuratan' => $this->suratData($start, $end),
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
        )->deleteFileAfterSend(true);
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

    private function suratData(Carbon $start, Carbon $end): array
    {
        $surat = Surat::query()
            ->whereBetween('tanggal_surat', [$start->toDateString(), $end->toDateString()])
            ->with(['belanja.rekanan', 'belanja.korek'])
            ->orderBy('tanggal_surat')
            ->get()
            ->toArray();

        $belanjaDenganSurat = Belanja::query()
            ->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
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
