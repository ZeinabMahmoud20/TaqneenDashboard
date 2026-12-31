<?php

namespace App\Livewire;

use App\Services\StatsService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'نسبة الإنجاز بالمراكز'])]
class CentersProgress extends Component
{
    // مفاتيح المنتهي والإجمالي في صفوف centerRows()، عدّلها لو مختلفة في StatsService::COLUMNS
    private const FINISHED_KEY = 'finished';
    private const TOTAL_KEY = 'total';

    public function render(StatsService $stats)
    {
        $rows = collect($stats->centerRows());
        $totalRow = $rows->firstWhere('center_id', null);

        $centers = $rows
            ->filter(fn ($r) => $r['center_id'] !== null)
            ->sortByDesc('progress_ratio')
            ->values()
            ->map(fn ($r) => [
                'name' => $r['center_name'],
                'percent' => $r['progress_ratio'] * 100,
                'finished' => $r[self::FINISHED_KEY] ?? null,
                'total' => $r[self::TOTAL_KEY] ?? null,
            ]);

        return view('livewire.centers-progress', [
            'centers' => $centers,
            'overall' => ($totalRow['progress_ratio'] ?? $stats->kpis()['ratio']) * 100,
        ]);
    }
}