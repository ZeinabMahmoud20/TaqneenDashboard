<?php

namespace App\Jobs;

use App\Models\PaymentBatch;
use App\Services\Import\PaymentImportService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ProcessPaymentImport implements ShouldQueue
{
    use Queueable;

    public int $timeout = 900;
    public int $tries = 1;

    public function __construct(public int $batchId) {}

    public function handle(PaymentImportService $service): void
    {
        $batch = PaymentBatch::findOrFail($this->batchId);

        try {
            $service->run($batch, Storage::disk('local')->path($batch->stored_path));
        } finally {
            Storage::disk('local')->delete($batch->stored_path);
            $batch->update(['stored_path' => null]);
        }
    }

    public function failed(?Throwable $e): void
    {
        $batch = PaymentBatch::find($this->batchId);

        if (! $batch || $batch->status === 'done') {
            return;
        }
        if ($batch->stored_path) {
            Storage::disk('local')->delete($batch->stored_path);
        }

        $batch->update([
            'stored_path' => null,
            'status' => 'failed',
            'error' => 'توقفت المعالجة قبل اكتمالها: '.($e?->getMessage() ?? 'سبب غير معروف'),
            'finished_at' => now(),
        ]);
    }
}
