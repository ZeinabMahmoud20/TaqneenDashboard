<?php

namespace App\Livewire\Requests;

use App\Models\Center;
use App\Models\ComplianceStatus;
use App\Models\Stage;
use App\Models\Status;
use App\Models\TaqninRequest;
use App\Support\Mask;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'الطلبات'])]
class Index extends Component
{
    use WithPagination;

    #[Url] public string $search = '';
    #[Url] public string $center_id = '';
    #[Url] public string $stage_id = '';
    #[Url] public string $status_id = '';
    #[Url] public string $compliance = '';
    #[Url] public string $activity = '';

    #[Url] public string $received_from = '';
    #[Url] public string $received_to = '';
    #[Url] public string $inspection_from = '';
    #[Url] public string $inspection_to = '';
    #[Url] public string $replied_from = '';
    #[Url] public string $replied_to = '';
    #[Url] public string $decision_from = '';
    #[Url] public string $decision_to = '';
    #[Url] public string $contract_from = '';
    #[Url] public string $contract_to = '';

    public function updated($name): void
    {
        $this->resetPage();
    }

    public function updatedStageId(): void
    {
        $this->status_id = '';
    }

    public function resetFilters(): void
    {
        $this->reset($this->filterKeys());
        $this->resetPage();
    }

    public function filters(): array
    {
        return $this->only($this->filterKeys());
    }

    /** أسماء كل خصائص الفلترة، ومنها من / إلى لكل تاريخ. */
    private function filterKeys(): array
    {
        $keys = ['search', 'center_id', 'stage_id', 'status_id', 'compliance', 'activity'];

        foreach (array_keys(TaqninRequest::DATE_FILTERS) as $date) {
            array_push($keys, "{$date}_from", "{$date}_to");
        }

        return $keys;
    }

    public function render()
    {
        $showSensitive = auth()->user()->can('view_sensitive');

        return view('livewire.requests.index', [
            'requests' => TaqninRequest::query()->with(['center', 'status.stage', 'compliance'])
                ->filter($this->filters())->orderByDesc('id')->paginate(25),
            'centers' => Center::orderBy('sort_order')->get(),
            'stages' => Stage::orderBy('sort_order')->get(),
            'statuses' => Status::when($this->stage_id, fn ($q) => $q->where('stage_id', $this->stage_id))->orderBy('sort_order')->get(),
            'complianceOptions' => ComplianceStatus::orderBy('id')->get(),
            'showSensitive' => $showSensitive,
            'mask' => Mask::class,
        ]);
    }
}