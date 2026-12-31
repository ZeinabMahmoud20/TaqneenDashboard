<?php

namespace App\Livewire;

use App\Services\StatsService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'نسبة الإنجاز بالمراكز'])]
class CentersProgress extends Component
{
    // العنوان => [اللون، المفتاح في StatsService::COLUMNS]
    private const SERIES = [
        'تم التعاقد' => ['#3a5a4d', 'contracted'],
        'تم الاسترداد' => ['#4a86b8', 'recovered'],
        'مقابل ما عاد من نفع' => ['#c3914a', 'benefit_collected'],
        'مغلق' => ['#7a7a7a', 'closed'],
        'متبقي دراسته' => ['#b5654a', 'remaining'],
    ];

    // نفس معادلة progress_ratio
    private const DONE_KEYS = ['contracted', 'recovered', 'benefit_collected', 'closed'];

    public function render(StatsService $stats)
    {
        $rows = $stats->centerRows();
        $totalRow = $rows->firstWhere('center_id', null);

        $series = [];
        foreach (self::SERIES as $label => [$color, $key]) {
            $series[] = ['label' => $label, 'color' => $color, 'key' => $key];
        }

        $centers = $rows
            ->filter(fn ($r) => $r['center_id'] !== null)
            ->sortByDesc('progress_ratio')
            ->values()
            ->map(fn ($r) => [
                'name' => $r['center_name'],
                'percent' => $r['progress_ratio'] * 100,
                'finished' => array_sum(array_map(fn ($k) => $r[$k], self::DONE_KEYS)),
                'total' => $r['total_requests'],
                'counts' => array_map(fn ($item) => $r[$item['key']], $series),
            ]);

        return view('livewire.centers-progress', [
            'centers' => $centers,
            'series' => $series,
            'max' => max(1, (int) $centers->max(fn ($c) => max($c['counts']))),
            'overall' => $totalRow['progress_ratio'] * 100,
        ]);
    }
}