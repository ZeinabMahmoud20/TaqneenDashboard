<?php

namespace App\Jobs;

use App\Models\ImportBatch;
use App\Services\Import\ImportService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Throwable;

class PreviewImport implements ShouldQueue
{
    use Queueable;

    public int $timeout = 900;
    public int $tries = 1;

    public function __construct(public int $batchId) {}

    public function handle(ImportService $service): void
    {
        $batch = ImportBatch::findOrFail($this->batchId);

        // المعاينة لا تحذف الملف (نحتاجه عند التأكيد)
        $service->preview($batch, Storage::disk('local')->path($batch->stored_path));

        // لو فشلت المعاينة فلا حاجة للملف
        $batch->refresh();
        if ($batch->status === 'failed' && $batch->stored_path) {
            Storage::disk('local')->delete($batch->stored_path);
            $batch->update(['stored_path' => null]);
        }
    }

    public function failed(?Throwable $e): void
    {
        $batch = ImportBatch::find($this->batchId);

        if (! $batch || in_array($batch->status, ['done', 'review'], true)) {
            return;
        }

        if ($batch->stored_path) {
            Storage::disk('local')->delete($batch->stored_path);
            $batch->stored_path = null;
        }

        $batch->status = 'failed';
        $batch->error = 'توقف التحليل قبل اكتماله: '.($e?->getMessage() ?? 'سبب غير معروف');
        $batch->finished_at = now();
        $batch->save();
    }
}