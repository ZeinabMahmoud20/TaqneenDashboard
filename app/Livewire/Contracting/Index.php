<?php

namespace App\Livewire\Contracting;

use App\Models\Center;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'تحديد التعاقد الجاري'])]
class Index extends Component
{
    use WithPagination;

    public string $search = '';
    public string $center = '';
    public string $filter = '';
    public array $selected = [];
    public string $bulkChoice = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['center', 'search', 'filter'], true)) {
            $this->selected = [];
            $this->resetPage();
        }
    }

    public function updatedPaginators(): void
    {
        $this->selected = [];
    }

    public function selectPage(array $ids): void
    {
        $this->selected = array_map('strval', $ids);
    }

    public function choose(int $requestId, string $value): void
    {
        $this->store([$requestId], $value);
    }

    public function applyBulk(): void
    {
        if ($this->bulkChoice === '' || ! $this->selected) {
            return;
        }

        $count = $this->store($this->selected, $this->bulkChoice);
        $this->reset('selected', 'bulkChoice');
        session()->flash('ok', "تم تعديل {$count} طلب.");
    }

    private function store(array $ids, string $value): int
    {
        abort_unless(auth()->check() && in_array($value, ['approved', 'contracting'], true), 403);
        $choice = $value === 'contracting' ? 'contracting' : null; // null = مستوفي

        $rows = DB::table('v_contracting_requests')->whereIn('request_id', $ids)->get()
            ->filter(fn ($r) => $r->choice !== $choice)
            ->map(fn ($r) => [
                'request_id' => $r->request_id,
                'status_history_id' => $r->history_id,
                'choice' => $choice,
                'user_id' => auth()->id(),
                'created_at' => now(),
            ])->values()->all();

        if ($rows) {
            DB::table('request_inspection_choices')->insert($rows);
        }

        return count($rows);
    }

    public function render()
    {
        $changed = "v.choice = 'contracting' and coalesce(v.decision, '') <> 'موافقة'";

        $summary = DB::table('v_contracting_requests as v')
            ->leftJoin('centers as c', 'c.id', '=', 'v.center_id')
            ->groupBy('c.id', 'c.name', 'c.sort_order')
            ->orderBy('c.sort_order')
            ->selectRaw("c.name, count(*) as total,
                sum(case when v.choice = 'contracting' then 1 else 0 end) as contracting,
                sum(case when {$changed} then 1 else 0 end) as changed")
            ->get();

        $words = preg_split('/\s+/u', trim($this->search), -1, PREG_SPLIT_NO_EMPTY);
        $requests = DB::table('v_contracting_requests as v')
            ->join('requests as r', 'r.id', '=', 'v.request_id')
            ->leftJoin('centers as c', 'c.id', '=', 'v.center_id')
            ->leftJoin('users as u', 'u.id', '=', 'v.user_id')
            ->where(function ($q) use ($words) {
                foreach ($words as $word) {
                    $like = '%'.addcslashes($word, '%_\\').'%';

                    $q->where(fn ($w) => $w
                        ->where('r.request_number', 'like', $like)
                        ->orWhere('r.applicant_name', 'like', $like));
                }
            })            ->when($this->center !== '', fn ($q) => $q->where('v.center_id', $this->center))
            ->when($this->filter === 'approved', fn ($q) => $q->whereNull('v.choice'))
            ->when($this->filter === 'contracting', fn ($q) => $q->where('v.choice', 'contracting'))
            ->when($this->filter === 'changed', fn ($q) => $q->whereRaw($changed))
            ->orderBy('c.sort_order')->orderBy('r.request_number')
            ->select('v.*', 'r.request_number', 'r.applicant_name', 'r.shiakha', 'r.activity',
                'c.name as center_name', 'u.name as user_name')
            ->paginate(50);

        return view('livewire.contracting.index', [
            'summary' => $summary,
            'requests' => $requests,
            'centers' => Center::orderBy('sort_order')->get(),
        ]);
    }
}