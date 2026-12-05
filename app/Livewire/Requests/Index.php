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
        $this->reset(['search', 'center_id', 'stage_id', 'status_id', 'compliance', 'activity']);
    }

    public function filters(): array
    {
        return $this->only(['search', 'center_id', 'stage_id', 'status_id', 'compliance', 'activity']);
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
