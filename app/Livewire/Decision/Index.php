<?php

namespace App\Livewire\Decision;

use App\Models\Center;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app', ['title' => 'تصنيف طلبات البت'])]
class Index extends Component
{
    use WithPagination;

    public const CHOICES = [
        'deferred' => 'إرجاء بالمراكز',
        'changes' => 'متغيرات',
        'under_decision' => 'تحت البت',
    ];

    public string $search = '';
    public string $center = '';
    public string $choiceFilter = '';
    public array $selected = [];
    public string $bulkChoice = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['center', 'search', 'choiceFilter'], true)) {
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
        session()->flash('ok', "تم تصنيف {$count} طلب.");
    }

    private function store(array $ids, string $value): int
    {
        abort_unless(auth()->check() && ($value === '' || isset(self::CHOICES[$value])), 403);
        $choice = $value ?: null;

        // الطلبات التي خرجت من الحالة تُتجاهل، وكذلك ما لم يتغير
        $rows = DB::table('v_decision_requests')->whereIn('request_id', $ids)->get()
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
         $this->applyDefaultChoice();

        $summary = DB::table('v_decision_requests as d')
            ->leftJoin('centers as c', 'c.id', '=', 'd.center_id')
            ->groupBy('c.id', 'c.name', 'c.sort_order')
            ->orderBy('c.sort_order')
            ->selectRaw("c.name, count(*) as total,
                sum(case when d.choice = 'deferred' then 1 else 0 end) as deferred,
                sum(case when coalesce(d.choice, 'changes') = 'changes' then 1 else 0 end) as changes,
                sum(case when d.choice = 'under_decision' then 1 else 0 end) as under_decision")
            ->get();

$words = preg_split('/\s+/u', trim($this->search), -1, PREG_SPLIT_NO_EMPTY);

$normalize = fn (string $s) => str_replace(['أ', 'إ', 'آ', 'ة', 'ى'], ['ا', 'ا', 'ا', 'ه', 'ي'], $s);
$name = "replace(replace(replace(replace(replace(r.applicant_name, 'أ', 'ا'), 'إ', 'ا'), 'آ', 'ا'), 'ة', 'ه'), 'ى', 'ي')";

$requests = DB::table('v_decision_requests as d')
    ->join('requests as r', 'r.id', '=', 'd.request_id')
    ->leftJoin('centers as c', 'c.id', '=', 'd.center_id')
    ->leftJoin('users as u', 'u.id', '=', 'd.user_id')
    ->where(function ($q) use ($words, $normalize, $name) {
        foreach ($words as $word) {
            $word = addcslashes($word, '%_\\');

                $q->where(fn ($w) => $w
                    ->where('r.request_number', 'like', "%{$word}%")
                    ->orWhereRaw("{$name} like ?", ['%'.$normalize($word).'%']));
            }
            })
            ->when($this->center !== '', fn ($q) => $q->where('d.center_id', $this->center))
            ->when(isset(self::CHOICES[$this->choiceFilter]), fn ($q) => $q->whereRaw("coalesce(d.choice, 'changes') = ?", [$this->choiceFilter]))
            ->orderBy('c.sort_order')->orderBy('r.request_number')
            ->select('d.*', 'r.request_number', 'r.applicant_name', 'r.shiakha', 'r.activity',
                'c.name as center_name', 'u.name as user_name')
            ->paginate(50);

        return view('livewire.decision.index', [
            'summary' => $summary,
            'requests' => $requests,
            'centers' => Center::orderBy('sort_order')->get(),
            'choices' => self::CHOICES,
        ]);
    }

private function applyDefaultChoice(): void
{
    if (! auth()->check()) {
        return;
    }

    DB::table('request_inspection_choices')->insertUsing(
        ['request_id', 'status_history_id', 'choice', 'user_id', 'created_at'],
        DB::table('v_decision_requests')
            ->whereNull('choice')
            ->selectRaw('request_id, history_id, ?, ?, ?', ['changes', auth()->id(), now()])
    );
}
}