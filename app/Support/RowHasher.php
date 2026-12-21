<?php

namespace App\Support;

use Carbon\Carbon;

class RowHasher
{
    // أعمدة المقارنة (أسماء الأعمدة بعد التحويل لشكل قاعدة البيانات)
    public const FIELDS = [
        'applicant_name', 'national_id', 'request_date', 'governorate', 'city',
        'center_raw', 'shiakha', 'activity', 'mobile', 'next_of_kin_phone',
        'area_feddan', 'area_meter', 'authorization_text', 'received_at',
        'status_raw', // ← نص حالة الطلب كما في الإكسيل (عدّله حسب ملفك)
        'inspection_date', 'agricultural_area', 'building_area',
        'inspection_decision', 'inspection_notes', 'replied_at',
        'compliance_raw', // ← نص حالة المطابقة كما في الإكسيل
        'reason', 'review_notes', 'decision', 'decision_date', 'contract_date',
        'feddan_price', 'meter_price', 'contract_type', 'installments_count',
        'contract_area_feddan', 'contract_area_meter',
    ];

    private const DATE_FIELDS = [
        'request_date', 'received_at', 'inspection_date', 'replied_at',
        'decision_date', 'contract_date',
    ];

    private const NUMBER_FIELDS = [
        'area_feddan', 'area_meter', 'agricultural_area', 'building_area',
        'feddan_price', 'meter_price', 'installments_count',
        'contract_area_feddan', 'contract_area_meter',
    ];

    public static function make(array $row): string
    {
        $norm = [];
        foreach (self::FIELDS as $f) {
            $norm[$f] = self::normalize($f, $row[$f] ?? null);
        }

        return sha1(json_encode($norm, JSON_UNESCAPED_UNICODE));
    }

    private static function normalize(string $field, mixed $v): string
    {
        if ($v === null || $v === '') {
            return '';
        }

        if (in_array($field, self::DATE_FIELDS, true)) {
            try {
                // أرقام الإكسيل التسلسلية للتاريخ
                if (is_numeric($v)) {
                    return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($v)->format('Y-m-d');
                }
                return Carbon::parse($v)->format('Y-m-d');
            } catch (\Throwable) {
                return trim((string) $v);
            }
        }

        if (in_array($field, self::NUMBER_FIELDS, true)) {
            return is_numeric($v) ? rtrim(rtrim(number_format((float) $v, 4, '.', ''), '0'), '.') : trim((string) $v);
        }

        // نص: إزالة المسافات الزائدة وتوحيد المسافات الداخلية
        return preg_replace('/\s+/u', ' ', trim((string) $v));
    }
}