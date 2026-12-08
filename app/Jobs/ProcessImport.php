<?php

namespace App\Jobs;

use App\Models\ImportBatch;
use App\Services\Import\ImportService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ProcessImport implements ShouldQueue
{
    use Queueable;

    public int $timeout = 900;
    public int $tries = 1;

    public function __construct(public int $batchId) {}

    public function handle(ImportService $service): void
    {
        $batch = ImportBatch::findOrFail($this->batchId);
        $path = Storage::disk('local')->path($batch->stored_path);

        try {
            $service->run($batch, $path);
        } finally {
            // قرار افتراضي: حذف الملف بعد المعالجة (يحوي بيانات شخصية)
            Storage::disk('local')->delete($batch->stored_path);
            $batch->update(['stored_path' => null]);
        }
    }

    /**
     * لا يصل هنا إلا إذا فشل التشغيل نفسه (ملف مفقود، قتل العامل، محاولات منتهية…).
     * بدونه تبقى الرفعة «في الانتظار» أو «جارٍ المعالجة» للأبد بلا سبب ظاهر.
     */
    public function failed(?Throwable $e): void
    {
        $batch = ImportBatch::find($this->batchId);

        if (! $batch || $batch->status === 'done') {
            return;
        }

        if ($batch->stored_path) {
            Storage::disk('local')->delete($batch->stored_path);
            $batch->stored_path = null;
        }

        $batch->status = 'failed';
        $batch->error = 'توقفت المعالجة قبل اكتمالها: '.($e?->getMessage() ?? 'سبب غير معروف');
        $batch->finished_at = now();
        $batch->save();
    }
}
