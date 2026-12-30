<?php

namespace App\Livewire\Recovery;

use App\Models\Center;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'منتظر الاسترداد'])]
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
        abort_unless(auth()->check() && in_array($value, ['0', '1'], true), 403);
        $waiting = (int) $value;

        $rows = DB::table('v_recovery_requests')->whereIn('request_id', $ids)->get()
            ->filter(fn ($r) => (int) $r->is_waiting !== $waiting)
            ->map(fn ($r) => [
                'request_id' => $r->request_id,
                'status_history_id' => $r->history_id,
                'is_waiting' => $waiting,
                'user_id' => auth()->id(),
                'created_at' => now(),
            ])->values()->all();

        if ($rows) {
            DB::table('request_recovery_marks')->insert($rows);
        }

        return count($rows);
    }

    public function render()
    {
        $summary = DB::table('v_recovery_requests as v')
            ->leftJoin('centers as c', 'c.id', '=', 'v.center_id')
            ->where('v.is_waiting', 1)
            ->groupBy('c.id', 'c.name', 'c.sort_order')
            ->orderBy('c.sort_order')
            ->selectRaw('c.name, count(*) as total')
            ->get();

$words = preg_split('/\s+/u', trim($this->search), -1, PREG_SPLIT_NO_EMPTY);
        $requests = DB::table('v_recovery_requests as v')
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
})
            ->when($this->center !== '', fn ($q) => $q->where('v.center_id', $this->center))
            ->when($this->filter !== '', fn ($q) => $q->where('v.is_waiting', (int) $this->filter))
            ->orderByDesc('v.is_waiting')->orderBy('c.sort_order')->orderBy('r.request_number')
            ->select('v.*', 'r.request_number', 'r.applicant_name', 'r.shiakha',
                'c.name as center_name', 'u.name as user_name')
            ->paginate(50);

        return view('livewire.recovery.index', [
            'summary' => $summary,
            'requests' => $requests,
            'centers' => Center::orderBy('sort_order')->get(),
        ]);
    }
}