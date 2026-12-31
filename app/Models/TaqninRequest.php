<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** جدول requests (الاسم TaqninRequest لتفادي التعارض مع Illuminate\Http\Request). */
class TaqninRequest extends Model
{
    use SoftDeletes;
    protected $table = 'requests';
    protected $guarded = [];

    protected $casts = [
        'request_date' => 'date',
        'received_at' => 'datetime',
        'inspection_date' => 'date',
        'replied_at' => 'datetime',
        'decision_date' => 'date',
        'contract_date' => 'date',
    ];

    /** الحقول الحساسة - لا تُعرض إلا بصلاحية view_sensitive. */
    public const SENSITIVE = ['applicant_name', 'national_id', 'mobile', 'next_of_kin_phone'];

    /** تواريخ الفلترة والعرض: مفتاح الفلتر => [العمود، العنوان]. */
    public const DATE_FILTERS = [
        'received' => ['received_at', 'تاريخ استلام الطلب'],
        'inspection' => ['inspection_date', 'تاريخ المعاينة'],
        'replied' => ['replied_at', 'تاريخ الرد'],
        'decision' => ['decision_date', 'تاريخ البت'],
        'contract' => ['contract_date', 'تاريخ التعاقد'],
    ];

    public function center() { return $this->belongsTo(Center::class); }
    public function status() { return $this->belongsTo(Status::class); }
    public function compliance() { return $this->belongsTo(ComplianceStatus::class, 'compliance_status_id'); }
    public function history() { return $this->hasMany(StatusHistory::class, 'request_id')->orderBy('changed_at')->orderBy('id'); }

    /** فلاتر القائمة والتصدير: search, center_id, stage_id, status_id, compliance, activity, {date}_from, {date}_to */
    public function scopeFilter(Builder $q, array $f): Builder
    {
        $q->when(!empty($f['search']), fn ($q) => $q->where('request_number', 'like', trim($f['search']).'%'))
            ->when(!empty($f['center_id']), fn ($q) => $f['center_id'] === 'none'
                ? $q->whereNull('center_id') : $q->where('center_id', $f['center_id']))
            ->when(!empty($f['stage_id']), fn ($q) => $q->whereHas('status', fn ($s) => $s->where('stage_id', $f['stage_id'])))
            ->when(!empty($f['status_id']), fn ($q) => $q->where('status_id', $f['status_id']))
            ->when(!empty($f['compliance']), fn ($q) => $f['compliance'] === 'none'
                ? $q->whereNull('compliance_status_id') : $q->where('compliance_status_id', $f['compliance']))
            ->when(!empty($f['activity']), fn ($q) => $q->where('activity', $f['activity']));

        foreach (self::DATE_FILTERS as $key => [$column]) {
            $q->when(!empty($f["{$key}_from"]), fn ($q) => $q->whereDate($column, '>=', $f["{$key}_from"]))
                ->when(!empty($f["{$key}_to"]), fn ($q) => $q->whereDate($column, '<=', $f["{$key}_to"]));
        }

        return $q;
    }
    public function payments() { return $this->hasMany(RequestPayment::class, 'request_id'); }
}