<?php

namespace App\Services\Import;

use App\Models\FeeType;
use App\Models\PaymentBatch;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class PaymentImportService
{
    private const MAX_ERRORS = 200;

    /** الأعمدة التي تُقارن لمعرفة هل السطر تغيّر */
    private const COMPARE = ['amount', 'is_paid', 'issuer', 'branch', 'issued_at', 'document_number', 'authorization_entity'];

    public function __construct(private PaymentReader $reader) {}

    public function run(PaymentBatch $batch, string $path): void
    {
        $batch->update(['status' => 'processing', 'error' => null]);

        try {
            $sheetRows = $this->reader->read($path);
            $result = DB::transaction(fn () => $this->write($batch, $sheetRows));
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
            $batch->update(['status' => 'failed', 'error' => 'خطأ غير متوقع: '.$e->getMessage(), 'finished_at' => now()]);
        }
    }

    private function write(PaymentBatch $batch, array $sheetRows): array
    {
        $errors = [];
        $mapped = [];

        foreach ($sheetRows as $rowNo => $c) {
            if (implode('', array_map(fn ($v) => $this->str($v), $c)) === '') {
                continue;
            }

            $m = [
                'row' => $rowNo,
                'number' => $this->str($c[1] ?? null),
                'fee' => preg_replace('/\s+/u', ' ', $this->str($c[7] ?? null) ?? ''),
                'permission_at' => $this->excelDate($c[4] ?? null)?->addMicroseconds(500)->format('Y-m-d H:i:s.v'),
                'paid' => $this->str($c[9] ?? null),
                'amount' => $this->amount($c[8] ?? null),
                'issuer' => $this->str($c[10] ?? null),
                'branch' => $this->str($c[11] ?? null),
                'issued_at' => $this->excelDate($c[12] ?? null)?->format('Y-m-d'),
                'document_number' => $this->str($c[13] ?? null),
                'authorization_entity' => $this->str($c[14] ?? null),
            ];

            $problem = match (true) {
                $m['number'] === null => 'رقم الطلب فارغ',
                $m['permission_at'] === null => 'تاريخ الإذن فارغ أو غير صحيح',
                $m['fee'] === '' => 'نوع الرسوم فارغ',
                ! in_array($m['paid'], ['✔', '✖'], true) => 'قيمة «تم الدفع» غير معروفة',
                $m['amount'] === false => 'المبلغ ليس رقماً',
                default => null,
            };

            if ($problem) {
                $errors[] = "صف {$rowNo}: {$problem}.";
                continue;
            }
            $mapped[] = $m;
        }

        // ربط رقم الطلب بالـ id (الطلبات المحذوفة ناعمياً لا تُقبل)
        $ids = [];
        foreach (array_chunk(array_values(array_unique(array_column($mapped, 'number'))), 1000) as $numbers) {
            $ids += DB::table('requests')->whereNull('deleted_at')
                ->whereIn('request_number', $numbers)->pluck('id', 'request_number')->all();
        }

        $fees = [];
        $newFees = [];
        $rows = [];

        foreach ($mapped as $m) {
            if (! isset($ids[$m['number']])) {
                $errors[] = "صف {$m['row']}: رقم الطلب {$m['number']} غير موجود.";
                continue;
            }

            if (! isset($fees[$m['fee']])) {
                $fee = FeeType::firstOrCreate(['name' => $m['fee']]);
                $fees[$m['fee']] = $fee->id;
                if ($fee->wasRecentlyCreated) {
                    $newFees[] = $m['fee'];
                }
            }

            $row = [
                'request_id' => $ids[$m['number']],
                'fee_type_id' => $fees[$m['fee']],
                'permission_at' => $m['permission_at'],
                'amount' => $m['amount'],
                'is_paid' => $m['paid'] === '✔' ? 1 : 0,
                'issuer' => $m['issuer'],
                'branch' => $m['branch'],
                'issued_at' => $m['issued_at'],
                'document_number' => $m['document_number'],
                'authorization_entity' => $m['authorization_entity'],
            ];

            $key = $this->key($row);
            if (isset($rows[$key])) {
                $errors[] = "صف {$m['row']}: سطر مكرر داخل الملف (طلب {$m['number']}).";
                continue;
            }
            $rows[$key] = $row;
        }

        // السطور الموجودة بالفعل لنفس الطلبات
        $existing = [];
        foreach (array_chunk(array_values(array_unique(array_column($rows, 'request_id'))), 1000) as $chunk) {
            foreach (DB::table('request_payments')->whereIn('request_id', $chunk)->get() as $old) {
                $existing[$this->key((array) $old)] = (array) $old;
            }
        }

        $toWrite = [];
        $inserted = $updated = $unchanged = 0;
        $now = now();

        foreach ($rows as $key => $row) {
            if (! isset($existing[$key])) {
                $inserted++;
            } elseif ($this->signature($existing[$key]) !== $this->signature($row)) {
                $updated++;
            } else {
                $unchanged++;
                continue;
            }
            $toWrite[] = $row + ['last_batch_id' => $batch->id, 'created_at' => $now, 'updated_at' => $now];
        }

        foreach (array_chunk($toWrite, 500) as $chunk) {
            DB::table('request_payments')->upsert(
                $chunk,
                ['request_id', 'permission_at', 'fee_type_id'],
                [...self::COMPARE, 'last_batch_id', 'updated_at']
            );
        }

        return [
            'rows_total' => $inserted + $updated + $unchanged + count($errors),
            'rows_inserted' => $inserted,
            'rows_updated' => $updated,
            'rows_unchanged' => $unchanged,
            'rows_rejected' => count($errors),
            'summary' => [
                'errors' => array_slice($errors, 0, self::MAX_ERRORS),
                'warnings' => $newFees ? ['أنواع رسوم جديدة: '.implode(' | ', $newFees)] : [],
            ],
        ];
    }

    private function key(array $r): string
    {
        return $r['request_id'].'|'.$r['permission_at'].'|'.$r['fee_type_id'];
    }

    private function signature(array $r): string
    {
        $r['amount'] = $r['amount'] === null ? null : number_format((float) $r['amount'], 2, '.', '');

        return json_encode(array_map(
            fn ($column) => $r[$column] === null ? null : (string) $r[$column],
            self::COMPARE
        ));
    }

    private function str(mixed $v): ?string
    {
        if (is_float($v) && floor($v) === $v) {
            $v = (int) $v;
        }
        $s = trim(str_replace("\u{00A0}", ' ', (string) $v));

        return ($s === '' || $s === '-') ? null : $s;
    }

    /** null = فارغ، false = قيمة غير رقمية */
    private function amount(mixed $v): float|false|null
    {
        $s = $this->str($v);
        if ($s === null) {
            return null;
        }
        $s = str_replace(',', '', $s);

        return is_numeric($s) ? round((float) $s, 2) : false;
    }

    private function excelDate(mixed $v): ?Carbon
    {
        return is_numeric($v) && $v >= 1 ? Carbon::instance(Date::excelToDateTimeObject((float) $v)) : null;
    }
}
