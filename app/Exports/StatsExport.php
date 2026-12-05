<?php

namespace App\Exports;

use App\Services\StatsService;
use Illuminate\Support\Enumerable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class StatsExport implements FromCollection, WithHeadings
{
    public function headings(): array
    {
        return ['المركز', ...array_values(StatsService::COLUMNS), 'نسبة الإنجاز'];
    }

    public function collection(): Enumerable
    {
        return app(StatsService::class)->centerRows()->map(function ($r) {
            $row = [$r['center_name']];
            foreach (array_keys(StatsService::COLUMNS) as $k) {
                $row[] = $r[$k];
            }
            $row[] = round($r['progress_ratio'] * 100, 2).'%';

            return $row;
        });
    }
}
