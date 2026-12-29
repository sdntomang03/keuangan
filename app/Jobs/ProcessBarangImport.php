<?php

namespace App\Jobs;

use App\Models\BarangImportBatch;
use App\Services\BarangImportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ProcessBarangImport implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public int $timeout = 1200;

    public bool $failOnTimeout = true;

    public array $backoff = [60, 300];

    public function __construct(public int $batchId) {}

    public function handle(BarangImportService $importService): void
    {
        $batch = BarangImportBatch::findOrFail($this->batchId);
        $batch->update(['status' => 'processing']);

        $importService->import($batch->file_path, $batch->file_name, $batch->tahun);

        $batch->update([
            'status' => 'completed',
            'finished_at' => now(),
        ]);

        Storage::disk('local')->delete($batch->file_path);
    }

    public function failed(?Throwable $exception): void
    {
        $batch = BarangImportBatch::find($this->batchId);

        if ($batch) {
            $batch->update([
                'status' => 'failed',
                'error' => substr($exception?->getMessage() ?? 'Proses impor gagal.', 0, 2000),
                'finished_at' => now(),
            ]);

            Storage::disk('local')->delete($batch->file_path);
        }

        Log::error('Proses impor barang gagal.', [
            'batch_id' => $this->batchId,
            'exception' => $exception,
        ]);
    }
}
