<?php

namespace App\Exports;

use App\Models\TaqninRequest;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/** التصدير لا يتضمن الحقول الحساسة إطلاقًا. */
class RequestsExport implements FromQuery, WithHeadings, WithMapping
{
    public function __construct(private array $filters) {}

    public function query(): Builder
    {
        return TaqninRequest::query()->with(['center', 'status.stage', 'compliance'])
            ->filter($this->filters)->orderBy('id');
    }

    public function headings(): array
    {
        return ['رقم الطلب', 'تاريخ الطلب', 'المركز', 'الشياخة', 'النشاط', 'المرحلة', 'الموقف', 'حالة الاستيفاء',
            'تاريخ الاستلام', 'تاريخ المعاينة', 'قرار لجنة المعاينة', 'قرار البت', 'تاريخ البت', 'تاريخ التعاقد'];
    }

    public function map($r): array
    {
        return [
            $r->request_number, $r->request_date?->format('Y-m-d'), $r->center?->name ?? $r->center_raw, $r->shiakha,
            $r->activity, $r->status->stage->name_ar, $r->status->name, $r->compliance?->name,
            $r->received_at?->format('Y-m-d'), $r->inspection_date?->format('Y-m-d'), $r->inspection_decision,
            $r->decision, $r->decision_date?->format('Y-m-d'), $r->contract_date?->format('Y-m-d'),
        ];
    }
}
