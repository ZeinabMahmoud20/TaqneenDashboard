<?php

namespace App\Livewire\ManualEntries;

use App\Models\Center;
use App\Models\CenterManualEntry;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'الإدخال اليدوي'])]
class Edit extends Component
{
    public string $entry_date = '';

    /** [center_id => [field => int]] */
    public array $rows = [];

    public array $negatives = [];

    public function mount(): void
    {
        $this->entry_date = now()->toDateString();
        $this->load();
    }

    public function updatedEntryDate(): void
    {
        $this->load();
    }

    /** يبدأ بقيم هذا التاريخ إن وُجدت، وإلا بقيم آخر إدخال سابق، وإلا أصفار. */
    private function load(): void
    {
        $fields = array_keys($this->fields());
        $this->rows = [];

        foreach (Center::orderBy('sort_order')->get() as $c) {
            $entry = CenterManualEntry::where('center_id', $c->id)->where('entry_date', $this->entry_date)->first()
                ?? CenterManualEntry::where('center_id', $c->id)->where('entry_date', '<', $this->entry_date)->orderByDesc('entry_date')->first();

            foreach ($fields as $f) {
                $this->rows[$c->id][$f] = (int) ($entry->$f ?? 0);
            }
        }
    }

    public function save(): void
    {
        $this->authorize('manual_entry');

        $rules = ['entry_date' => 'required|date'];
        foreach (array_keys($this->fields()) as $f) {
            $rules["rows.*.$f"] = 'required|integer|min:0';
        }
        $this->validate($rules, [
            'rows.*.*.required' => 'كل الخانات مطلوبة (أعداد صحيحة).',
            'rows.*.*.integer' => 'الخانات أعداد صحيحة فقط.',
            'rows.*.*.min' => 'لا يُقبل عدد سالب.',
        ]);

        DB::transaction(function () {
            foreach ($this->rows as $centerId => $vals) {
                CenterManualEntry::updateOrCreate(
                    ['entry_date' => $this->entry_date, 'center_id' => $centerId],
                    $vals + ['entered_by' => auth()->id()]
                );
            }
        });

        // تنبيه لو ظهرت قيمة سالبة في «مرسل للمساحة العسكرية» (H)
        $this->negatives = DB::table('v_stats_168')->where('sent_to_military', '<', 0)->pluck('center_name')->all();
        session()->flash('ok', 'تم حفظ الإدخال بتاريخ '.$this->entry_date.'.');
    }

    public function render()
    {
        return view('livewire.manual-entries.edit', [
            'centers' => Center::orderBy('sort_order')->get(),
            'fields' => $this->fields(),
        ]);
    }

        private function fields(): array
        {
            return array_diff_key(CenterManualEntry::FIELDS, array_flip([
                'waiting_inspection_centers',
                'waiting_survey_upload',
                'deferred_at_centers',
                'changes_received',
                'under_decision',
                'contracting_in_progress',
                
            ]));
        }
}
