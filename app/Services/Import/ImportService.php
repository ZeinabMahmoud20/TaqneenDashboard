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

    /** يشغّل الاستيراد كاملًا ويحدّث سجل الرفعة بالنتيجة (نجاح أو فشل). */
    public function run(ImportBatch $batch, string $path): void
    {
        $batch->update(['status' => 'processing', 'error' => null]);

        try {
            $result = $this->process($batch, $path);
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

    private function process(ImportBatch $batch, string $path): array
    {
        // 1) القراءة والتحقق من الهيكل (قبل أي كتابة)
        $sheetRows = $this->reader->read($path);

        // 2) التنظيف + التحقق من رقم الطلب والموقف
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

        // 3) الكتابة داخل transaction واحدة
        return DB::transaction(fn () => $this->write($batch, $mapped));
    }

    private function write(ImportBatch $batch, array $mapped): array
    {
        $resolver = new Resolver();
        $existing = DB::table('requests')->select('id', 'request_number', 'status_id', 'row_hash')->get()
            ->keyBy(fn ($r) => (string) $r->request_number);

        $toWrite = [];          // جديد أو متغيّر
        $touchIds = [];         // موجود بلا تغيير
        $newNumbers = [];
        $history = [];          // تغيّر موقف لطلبات موجودة
        $inserted = $updated = $withoutCenter = 0;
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

            $old = $existing->get($number);
            if ($old === null) {
                $inserted++;
                $newNumbers[] = $number;
                $toWrite[] = $row;
            } elseif ($old->row_hash !== $hash) {
                $updated++;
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

        // upsert على request_number (query builder حتى لا يُغيَّر updated_at إلا عند تغيّر فعلي)
        $updateColumns = array_values(array_diff(array_keys($toWrite[0] ?? []), ['request_number']));
        foreach (array_chunk($toWrite, self::CHUNK) as $chunk) {
            DB::table('requests')->upsert($chunk, ['request_number'], $updateColumns);
        }

        foreach (array_chunk($touchIds, 1000) as $ids) {
            DB::table('requests')->whereIn('id', $ids)
                ->update(['last_batch_id' => $batch->id, 'updated_at' => DB::raw('updated_at')]);
        }

        // سجل التغيّر: أول ظهور (old = NULL) + التغيّرات
        foreach (array_chunk($newNumbers, 1000) as $numbers) {
            $rows = DB::table('requests')->whereIn('request_number', $numbers)->get(['id', 'status_id']);
            foreach ($rows as $r) {
                $history[] = [
                    'request_id' => $r->id, 'old_status_id' => null,
                    'new_status_id' => $r->status_id, 'batch_id' => $batch->id,
                ];
            }
        }
        $statusChanged = count(array_filter($history, fn ($h) => $h['old_status_id'] !== null));
        foreach (array_chunk($history, 1000) as $chunk) {
            DB::table('status_history')->insert($chunk);
        }

        // لقطة يومية لتاريخ التقرير (تستبدل أي لقطة سابقة لنفس التاريخ)
        $date = $batch->report_date->toDateString();
        DB::table('daily_snapshots')->where('snapshot_date', $date)->delete();
        DB::insert(
            'INSERT INTO daily_snapshots (snapshot_date, center_id, status_id, requests_count, batch_id)
             SELECT ?, center_id, status_id, COUNT(*), ? FROM requests
             WHERE center_id IS NOT NULL GROUP BY center_id, status_id',
            [$date, $batch->id]
        );

        // طلبات في القاعدة وغائبة عن الملف: تُرصد ولا تُحذف
        $missing = DB::table('requests')
            ->where(fn ($q) => $q->whereNull('last_batch_id')->orWhere('last_batch_id', '!=', $batch->id))
            ->count();

        $warnings = [];
        if ($resolver->newStatuses) {
            $warnings[] = 'مواقف جديدة سُجّلت تحت «غير مصنف» وتحتاج تحديد مرحلتها: '.implode(' | ', $resolver->newStatuses);
        }
        if ($resolver->newCompliance) {
            $warnings[] = 'حالات استيفاء جديدة أُضيفت: '.implode(' | ', $resolver->newCompliance);
        }
        if ($withoutCenter) {
            $warnings[] = "{$withoutCenter} طلب بدون مركز معروف (يدخل الإجمالي العام فقط). أمثلة: ".implode('، ', $noCenterSample);
        }
        if ($missing) {
            $warnings[] = "{$missing} طلب موجود في القاعدة وغائب عن هذا الملف (لم يُحذف).";
        }

        return [
            'rows_total' => count($mapped),
            'rows_inserted' => $inserted,
            'rows_updated' => $updated,
            'rows_status_changed' => $statusChanged,
            'rows_missing' => $missing,
            'summary' => ['warnings' => $warnings],
        ];
    }
}
