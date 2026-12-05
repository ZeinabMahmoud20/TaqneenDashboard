<?php

namespace App\Services\Import;

use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Shared\Date;

/**
 * تنظيف تقني فقط: TRIM، «-» والفراغ إلى NULL، تحويل الأنواع. لا تصحيح للمحتوى.
 * الفهارس (0-based) تطابق الملحق أ في وثيقة التحليل. الأعمدة O وW وAD مشتقة ولا تُقرأ.
 */
class RowMapper
{
    public function map(array $c): array
    {
        return [
            'request_number'       => $this->number($c[0] ?? null),
            'applicant_name'       => $this->str($c[1] ?? null),
            'national_id'          => $this->str($c[2] ?? null),
            'request_date'         => $this->date($c[3] ?? null),
            'governorate'          => $this->str($c[4] ?? null),
            'city'                 => $this->str($c[5] ?? null),
            'center_raw'           => $this->str($c[6] ?? null) ?? '',
            'shiakha'              => $this->str($c[7] ?? null),
            'activity'             => $this->str($c[8] ?? null),
            'mobile'               => $this->str($c[9] ?? null),
            'next_of_kin_phone'    => $this->str($c[10] ?? null),
            'area_feddan'          => $this->dec($c[11] ?? null),
            'area_meter'           => $this->dec($c[12] ?? null),
            'authorization_text'   => $this->str($c[13] ?? null),
            'received_at'          => $this->dateTime($c[15] ?? null),
            'status_text'          => $this->str($c[16] ?? null),          // Q → يُحوَّل إلى status_id
            'inspection_date'      => $this->date($c[17] ?? null),
            'agricultural_area'    => $this->dec($c[18] ?? null),
            'building_area'        => $this->dec($c[19] ?? null),
            'inspection_decision'  => $this->str($c[20] ?? null),
            'inspection_notes'     => $this->str($c[21] ?? null),
            'replied_at'           => $this->dateTime($c[23] ?? null),
            'compliance_text'      => $this->str($c[24] ?? null),          // Y → يُحوَّل إلى compliance_status_id
            'reason'               => $this->str($c[25] ?? null),
            'review_notes'         => $this->str($c[26] ?? null),
            'decision'             => $this->str($c[27] ?? null),
            'decision_date'        => $this->date($c[28] ?? null),
            'contract_date'        => $this->date($c[30] ?? null),
            'feddan_price'         => $this->dec($c[31] ?? null),
            'meter_price'          => $this->dec($c[32] ?? null),
            'contract_type'        => $this->str($c[33] ?? null),
            'installments_count'   => ($n = $this->dec($c[34] ?? null)) === null ? null : (int) $n,
            'contract_area_feddan' => $this->dec($c[35] ?? null),
            'contract_area_meter'  => $this->dec($c[36] ?? null),
        ];
    }

    public function isEmptyRow(array $c): bool
    {
        foreach ($c as $v) {
            if ($this->str($v) !== null) {
                return false;
            }
        }
        return true;
    }

    private function str(mixed $v): ?string
    {
        if ($v === null) {
            return null;
        }
        if (is_float($v) && floor($v) === $v) {
            $v = (int) $v;
        }
        $s = trim(str_replace("\u{00A0}", ' ', (string) $v));

        return ($s === '' || $s === '-') ? null : $s;
    }

    private function number(mixed $v): ?string
    {
        return $this->str($v);
    }

    private function dec(mixed $v): ?float
    {
        if (is_int($v) || is_float($v)) {
            return (float) $v;
        }
        $s = $this->str($v);
        if ($s === null) {
            return null;
        }
        $s = str_replace(',', '', $s);

        return is_numeric($s) ? (float) $s : null;
    }

    private function toCarbon(mixed $v): ?Carbon
    {
        if ($v === null) {
            return null;
        }
        if (is_int($v) || is_float($v)) {
            return $v >= 1 ? Carbon::instance(Date::excelToDateTimeObject($v)) : null;
        }
        $s = $this->str($v);
        if ($s === null) {
            return null;
        }
        if (is_numeric($s)) {
            return $this->toCarbon((float) $s);
        }
        try {
            return Carbon::parse($s);
        } catch (\Throwable) {
            return null;
        }
    }

    private function date(mixed $v): ?string
    {
        return $this->toCarbon($v)?->format('Y-m-d');
    }

    private function dateTime(mixed $v): ?string
    {
        return $this->toCarbon($v)?->format('Y-m-d H:i:s');
    }
}
