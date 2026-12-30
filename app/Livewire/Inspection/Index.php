<?php

namespace App\Livewire\Inspection;

use App\Models\Center;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'تصنيف طلبات المعاينة'])]
class Index extends Component
{
    use WithPagination;

    public string $center = '';
    public string $search = '';
    public string $choiceFilter = '';

public function updated(string $property): void
{
    if (in_array($property, ['center', 'search', 'choiceFilter'], true)) {
        $this->resetPage();
    }
}

public function choose(int $requestId, string $value): void
{
    abort_unless(auth()->check() && in_array($value, ['center', 'survey'], true), 403);

    $current = DB::table('v_inspection_requests')->where('request_id', $requestId)->first();

    // الطلب خرج من الحالة، أو لم يتغير الاختيار
    if (! $current || ($current->choice ?? 'center') === $value) {
        return;
    }

    DB::table('request_inspection_choices')->insert([
        'request_id' => $requestId,
        'status_history_id' => $current->history_id,
        'choice' => $value,
        'user_id' => auth()->id(),
        'created_at' => now(),
    ]);
}

    public function render()
    {
        $this->applyDefaultChoice();
        
        $summary = DB::table('v_inspection_requests as i')
            ->leftJoin('centers as c', 'c.id', '=', 'i.center_id')
            ->groupBy('c.id', 'c.name', 'c.sort_order')
            ->orderBy('c.sort_order')
            ->selectRaw("c.name, count(*) as total,
                sum(case when i.choice = 'survey' then 0 else 1 end) as at_center,
                sum(case when i.choice = 'survey' then 1 else 0 end) as survey")
            ->get();

            $requests = DB::table('v_inspection_requests as i')
                ->join('requests as r', 'r.id', '=', 'i.request_id')
                ->leftJoin('centers as c', 'c.id', '=', 'i.center_id')
                ->leftJoin('users as u', 'u.id', '=', 'i.user_id')
                ->when($this->center !== '', fn ($q) => $q->where('i.center_id', $this->center))
                ->when(trim($this->search) !== '', function ($q) {
                    $term = '%'.addcslashes(trim($this->search), '%_\\').'%';

                    $q->where(fn ($w) => $w->where('r.request_number', 'like', $term)
                        ->orWhere('r.applicant_name', 'like', $term));
                })                ->when(in_array($this->choiceFilter, ['center', 'survey'], true),
                fn ($q) => $q->whereRaw("coalesce(i.choice, 'center') = ?", [$this->choiceFilter]))                ->orderBy('c.sort_order')->orderBy('r.request_number')
                // السطر دا هو اللي هيتغير
                ->select('i.*', 'r.request_number', 'r.applicant_name', 'r.shiakha', 'r.activity',
                    'c.name as center_name', 'u.name as user_name')
                ->paginate(50);

        return view('livewire.inspection.index', [
            'summary' => $summary,
            'requests' => $requests,
            'centers' => Center::orderBy('sort_order')->get(),
        ]);
    }

    private function applyDefaultChoice(): void
{
    if (! auth()->check()) {
        return;
    }

    DB::table('request_inspection_choices')->insertUsing(
        ['request_id', 'status_history_id', 'choice', 'user_id', 'created_at'],
        DB::table('v_inspection_requests')
            ->whereNull('choice')
            ->selectRaw('request_id, history_id, ?, ?, ?', ['center', auth()->id(), now()])
    );
}
}