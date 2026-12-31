<?php

namespace App\Livewire\Completion;

use App\Services\StatsService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'نسبة الإنجاز'])]
class Index extends Component
{
    public string $dateFrom = '';
    public string $dateTo = '';

    protected function rules(): array
    {
        return [
            'dateFrom' => ['nullable', 'date_format:Y-m-d'],
            'dateTo' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    protected function messages(): array
    {
        return [
            'dateFrom.date_format' => 'صيغة تاريخ البداية غير صحيحة.',
            'dateTo.date_format' => 'صيغة تاريخ النهاية غير صحيحة.',
        ];
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['dateFrom', 'dateTo'], true)) {
            $this->validate();
        }
    }

    public function resetFilters(): void
    {
        $this->reset('dateFrom', 'dateTo');
        $this->resetValidation();
    }

    public function render(StatsService $stats)
    {
        $from = $this->dateFrom !== '' ? $this->dateFrom : null;
        $to = $this->dateTo !== '' ? $this->dateTo : null;

        $swapped = false;
        if ($from && $to && $from > $to) {
            [$from, $to] = [$to, $from];
            $swapped = true;
        }

        $data = $stats->completionByCenter($from, $to);

        return view('livewire.completion.index', [
            'centers' => $data['centers'],
            'total' => $data['total'],
            'swapped' => $swapped,
            'exportQuery' => array_filter(['from' => $from, 'to' => $to], fn ($v) => filled($v)),
        ]);
    }
}
