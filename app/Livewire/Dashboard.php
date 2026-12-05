<?php

namespace App\Livewire;

use App\Services\StatsService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'لوحة المتابعة'])]
class Dashboard extends Component
{
    public function render(StatsService $stats)
    {
        return view('livewire.dashboard', [
            'kpis' => $stats->kpis(),
            'rows' => $stats->centerRows(),
            'columns' => StatsService::COLUMNS,
            'stages' => $stats->stages(),
            'alerts' => $stats->alerts(),
            'changes' => $stats->lastChanges(),
            'trend' => $stats->trend(),
            'lastBatch' => \App\Models\ImportBatch::where('status', 'done')->orderByDesc('report_date')->orderByDesc('id')->first(),
        ]);
    }
}
