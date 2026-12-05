<?php

namespace App\Livewire\Requests;

use App\Models\AuditLog;
use App\Models\TaqninRequest;
use App\Support\Mask;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app', ['title' => 'تفاصيل الطلب'])]
class Show extends Component
{
    public TaqninRequest $taqninRequest;
    public bool $revealed = false;

    public function mount(TaqninRequest $taqninRequest): void
    {
        $this->taqninRequest = $taqninRequest;
    }

    /** كشف البيانات الشخصية كاملة: بصلاحية خاصة ويُسجَّل في سجل التدقيق. */
    public function reveal(): void
    {
        abort_unless(auth()->user()->can('view_sensitive'), 403);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => 'reveal_sensitive',
            'request_id' => $this->taqninRequest->id,
            'ip' => request()->ip(),
        ]);
        $this->revealed = true;
    }

    public function render()
    {
        $r = $this->taqninRequest->load(['center', 'status.stage', 'compliance', 'history.oldStatus', 'history.newStatus']);
        $canSee = auth()->user()->can('view_sensitive');

        $sensitive = [];
        if ($canSee) {
            $sensitive = [
                'مقدم الطلب' => $this->revealed ? $r->applicant_name : Mask::name($r->applicant_name),
                'الرقم القومي' => $this->revealed ? $r->national_id : Mask::partial($r->national_id),
                'الموبايل' => $this->revealed ? $r->mobile : Mask::partial($r->mobile),
                'رقم أقرب الأقارب' => $this->revealed ? $r->next_of_kin_phone : Mask::partial($r->next_of_kin_phone),
            ];
        }

        return view('livewire.requests.show', ['r' => $r, 'canSee' => $canSee, 'sensitive' => $sensitive]);
    }
}
