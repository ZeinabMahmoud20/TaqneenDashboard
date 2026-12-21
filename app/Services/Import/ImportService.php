<?php

namespace App\Services\Import;

use App\Models\ImportBatch;
use Illuminate\Support\Facades\DB;

class ImportService
{
    private const CHUNK = 200;

    public function __construct(
        private SheetReader $reader,
        private RowMapper $mapper,
    ) {}

    /** معاينة: نفس الكود الفعلي داخل transaction ثم تراجع، فلا يتغيّر شيء. */
    public function preview(ImportBatch $batch, string $path): void
    {
        $batch->update(['status' => 'analyzing', 'error' => null]);

        try {
            $mapped = $this->prepare($path);
            $result = null;

            try {
                DB::transaction(function () use ($batch, $mapped, &$result) {
                    $result = $this->write($batch, $mapped, true);
                    throw new PreviewRollback();
                });
            } catch (PreviewRollback) {
                // تراجع مقصود
            }

            $batch->update($result + ['status' => 'review']);
        } catch (ImportException $e) {
            $batch->update([
                'status' => 'failed',
                'error' => $e->getMessage(),
                'summary' => ['errors' => $e->details],
                'finished_at' => now(),
            ]);
        } catch (\Throwable $e) {
            report($e);
            $batch->update([
                'status' => 'failed',
                'error' => 'خطأ غير متوقع: '.$e->getMessage(),
                'finished_at' => now(),
            ]);
        }
    }

    /** يشغّل الاستيراد كاملًا ويحدّث سجل الرفعة بالنتيجة (نجاح أو فشل). */
    public function run(ImportBatch $batch, string $path): void
    {
        $batch->update(['status' => 'processing', 'error' => null]);

        try {
            $mapped = $this->prepare($path);
            $result = DB::transaction(fn () => $this->write($batch, $mapped, false));
            $batch->update($result + ['status' => 'done', 'finished_at' => now()]);
        } catch (ImportException $e) {
            $batch->update([
                'status' => 'failed',
                'error' => $e->getMessage(),
                'summary' => ['errors' => $e->details],
                'finished_at' => now(),
            ]);
        } catch (\Throwable $e) {
            report($e);
            $batch->update([
                'status' => 'failed',
                'error' => 'خطأ غير متوقع: '.$e->getMessage(),
                'finished_at' => now(),
            ]);
        }
    }

    /** قراءة + تنظيف + تحقق (بدون أي كتابة). */
    private function prepare(string $path): array
    {
        $sheetRows = $this->reader->read($path);

        $mapped = [];
        $errors = [];
        foreach ($sheetRows as $rowNo => $cells) {
            if ($this->mapper->isEmptyRow($cells)) {
                continue;
            }
            $m = $this->mapper->map($cells);
            if ($m['request_number'] === null) {
                $errors[] = "صف {$rowNo}: رقم الطلب فارغ.";
                continue;
            }
            if (isset($mapped[$m['request_number']])) {
                $errors[] = "صف {$rowNo}: رقم الطلب {$m['request_number']} مكرر (أول ظهور في صف {$mapped[$m['request_number']]['_row']}).";
                continue;
            }
            if ($m['status_text'] === null) {
                $errors[] = "صف {$rowNo}: الموقف فارغ (طلب {$m['request_number']}).";
                continue;
            }
            $m['_row'] = $rowNo;
            $mapped[$m['request_number']] = $m;
        }
        unset($sheetRows);

        if ($errors) {
            throw new ImportException(
                'الملف به أخطاء في رقم الطلب أو الموقف، لم يُكتب أي شيء ('.count($errors).' خطأ).',
                array_slice($errors, 0, 50)
            );
        }
        if (! $mapped) {
            throw new ImportException('الملف لا يحتوي على أي طلبات.');
        }

        return $mapped;
    }

    private function write(ImportBatch $batch, array $mapped, bool $preview): array
    {
        $resolver = new Resolver();
        $existing = DB::table('requests')
            ->select('id', 'request_number', 'status_id', 'row_hash', 'deleted_at')
            ->get()
            ->keyBy(fn ($r) => (string) $r->request_number);

        $toWrite = [];
        $touchIds = [];
        $newNumbers = [];
        $history = [];
        $inserted = $updated = $restored = $withoutCenter = 0;
        $noCenterSample = [];

        foreach ($mapped as $number => $m) {
            $number = (string) $number;
            $row = $m;
            unset($row['_row'], $row['status_text'], $row['compliance_text']);

            $row['center_id'] = $resolver->center($m['center_raw'], $m['shiakha']);
            $row['status_id'] = $resolver->status($m['status_text']);
            $row['compliance_status_id'] = $resolver->compliance($m['compliance_text']);

            if ($row['center_id'] === null) {
                $withoutCenter++;
                if (count($noCenterSample) < 10) {
                    $noCenterSample[] = $number;
                }
            }

            $hash = sha1(json_encode($row, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION));
            $row['row_hash'] = $hash;
            $row['last_batch_id'] = $batch->id;
            $row['request_number'] = $number;
            $row['deleted_at'] = null; // يستعيد المحذوف ناعماً (بعد حساب الـ hash)

            $old = $existing->get($number);
            if ($old === null) {
                $inserted++;
                $newNumbers[] = $number;
                $toWrite[] = $row;
            } elseif ($old->deleted_at !== null || $old->row_hash !== $hash) {
                if ($old->deleted_at !== null) {
                    $restored++;
                } else {
                    $updated++;
                }
                $toWrite[] = $row;
                if ((int) $old->status_id !== $row['status_id']) {
                    $history[] = [
                        'request_id' => $old->id,
                        'old_status_id' => $old->status_id,
                        'new_status_id' => $row['status_id'],
                        'batch_id' => $batch->id,
                    ];
                }
            } else {
                $touchIds[] = $old->id;
            }
        }

        $updateColumns = array_values(array_diff(array_keys($toWrite[0] ?? []), ['request_number']));
        foreach (array_chunk($toWrite, self::CHUNK) as $chunk) {
            DB::table('requests')->upsert($chunk, ['request_number'], $updateColumns);
        }

        foreach (array_chunk($touchIds, 1000) as $ids) {
            DB::table('requests')->whereIn('id', $ids)
                ->update(['last_batch_id' => $batch->id, 'updated_at' => DB::raw('updated_at')]);
        }

        // الناقص عن الملف: حذف ناعم (يجب أن يسبق اللقطة اليومية)
        $missing = DB::table('requests')
            ->whereNull('deleted_at')
            ->where(fn ($q) => $q->whereNull('last_batch_id')->orWhere('last_batch_id', '!=', $batch->id))
            ->update(['deleted_at' => now(), 'updated_at' => DB::raw('updated_at')]);

        // سجل التغيّر: أول ظهور (old = NULL) + التغيّرات
        foreach (array_chunk($newNumbers, 1000) as $numbers) {
            $rows = DB::table('requests')->whereIn('request_number', $numbers)->get(['id', 'status_id']);
            foreach ($rows as $r) {
                $history[] = [
                    'request_id' => $r->id,
                    'old_status_id' => null,
                    'new_status_id' => $r->status_id,
                    'batch_id' => $batch->id,
                ];
            }
        }
        $statusChanged = count(array_filter($history, fn ($h) => $h['old_status_id'] !== null));
        foreach (array_chunk($history, 1000) as $chunk) {
            DB::table('status_history')->insert($chunk);
        }

        // لقطة يومية لتاريخ التقرير (الطلبات غير المحذوفة فقط)
        $date = $batch->report_date->toDateString();
        DB::table('daily_snapshots')->where('snapshot_date', $date)->delete();
        DB::insert(
            'INSERT INTO daily_snapshots (snapshot_date, center_id, status_id, requests_count, batch_id)
             SELECT ?, center_id, status_id, COUNT(*), ? FROM requests
             WHERE center_id IS NOT NULL AND deleted_at IS NULL GROUP BY center_id, status_id',
            [$date, $batch->id]
        );

        $warnings = [];
        if ($resolver->newStatuses) {
            $warnings[] = 'مواقف جديدة ستُسجَّل تحت «غير مصنف» وتحتاج تحديد مرحلتها: '.implode(' | ', $resolver->newStatuses);
        }
        if ($resolver->newCompliance) {
            $warnings[] = 'حالات استيفاء جديدة: '.implode(' | ', $resolver->newCompliance);
        }
        if ($withoutCenter) {
            $warnings[] = "{$withoutCenter} طلب بدون مركز معروف (يدخل الإجمالي العام فقط). أمثلة: ".implode('، ', $noCenterSample);
        }
        if ($missing) {
            $warnings[] = $preview
                ? "{$missing} طلب موجود في القاعدة وغائب عن هذا الملف، وسيُحذف حذفاً ناعماً."
                : "{$missing} طلب غائب عن هذا الملف تم حذفه حذفاً ناعماً (يعود تلقائياً إن ظهر في ملف لاحق).";
        }
        if ($restored) {
            $warnings[] = "{$restored} طلب كان محذوفاً سابقاً وعاد في هذا الملف.";
        }

        return [
            'rows_total' => count($mapped),
            'rows_inserted' => $inserted,
            'rows_updated' => $updated,
            'rows_status_changed' => $statusChanged,
            'rows_missing' => $missing,
            'summary' => ['warnings' => $warnings, 'restored' => $restored],
        ];
    }
}