<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CenterManualEntry extends Model
{
    protected $guarded = [];
    protected $casts = ['entry_date' => 'date'];

    /** حقول الإدخال اليدوي بالترتيب مع حرف العمود في شيت «قانون 168». */
    public const FIELDS = [
        'waiting_inspection_centers' => 'F · منتظر المعاينة بالمراكز',
        'waiting_survey_upload' => 'G · منتظر الرفع المساحي',
        'deferred_at_centers' => 'I · إرجاء بالمراكز',
        'changes_received' => 'J · متغيرات',
        'under_decision' => 'K · تحت البت',
        'contracting_in_progress' => 'N · التعاقد جاري',
        'waiting_recovery' => 'P · منتظر الاسترداد',
    ];
}
