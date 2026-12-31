<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** طبقة واحدة تحسب المؤشرات حتى لا تتكرر القواعد في الواجهة. المصدر: v_stats_168 وما يرتبط بها. */
class StatsService
{
    /** أعمدة شيت «قانون 168» بالترتيب: key => العنوان */
    public const COLUMNS = [
        'total_requests' => 'إجمالي الطلبات المقدمة',
        'examined' => 'تم الفحص',
        'waiting_fee' => 'منتظر سداد رسوم المعاينة',
        'waiting_inspection_system' => 'منتظر المعاينة بالمنظومة',
        'waiting_inspection_centers' => 'منتظر المعاينة بالمراكز',
        'waiting_survey_upload' => 'منتظر الرفع المساحي',
        'sent_to_military' => 'مرسل للمساحة العسكرية',
        'deferred_at_centers' => 'البت: إرجاء بالمراكز',
        'changes_received' => 'البت: متغيرات',
        'under_decision' => 'البت: تحت البت',
        'waiting_decision' => 'منتظر البت',
        'decided_approved' => 'منتهي بالبت: مستوفي',
        'decided_rejected' => 'منتهي بالبت: غير مستوفي',
        'contracting_in_progress' => 'التعاقد: جاري',
        'contracted' => 'تم التعاقد',
        'waiting_recovery' => 'منتظر الاسترداد',
        'recovered' => 'تم الاسترداد',
        'benefit_collected' => 'مقابل ما عاد من نفع محصل',
        'closed' => 'مغلق',
        'remaining' => 'متبقي دراسته',
    ];

    /** صفوف المراكز + صف الإجمالي (يُجمع هنا ولا يُخزَّن). @return Collection<int, array> */
    public function centerRows(): Collection
    {
        $rows = DB::table('v_stats_168')->get()->map(fn ($r) => $this->normalize((array) $r));

        return $rows->push($this->totalRow($rows));
    }

    public function totalRow(Collection $rows): array
    {
        $total = ['center_id' => null, 'center_name' => 'الإجمالي'];
        foreach (array_keys(self::COLUMNS) as $k) {
            $total[$k] = $rows->sum($k);
        }
        $done = $total['contracted'] + $total['recovered'] + $total['benefit_collected'] + $total['closed'];
        $total['progress_ratio'] = $total['total_requests'] > 0 ? $done / $total['total_requests'] : 0.0;

        return $total;
    }

    /** Status codes counted as completed (same formula as progress_ratio in v_stats_168). */
    public const DONE_STATUS_CODES = ['finished_contract', 'finished_recovery', 'finished_benefit', 'closed'];

    /**
     * Completion percentage per center (sorted descending by ratio) + total row,
     * with an optional filter on the request received date (received_at).
     *
     * @return array{centers: Collection<int, array>, total: array}
     */
    public function completionByCenter(?string $from = null, ?string $to = null): array
    {
        $placeholders = implode(',', array_fill(0, count(self::DONE_STATUS_CODES), '?'));

        $stats = DB::table('requests as r')
            ->join('statuses as s', 's.id', '=', 'r.status_id')
            ->whereNotNull('r.center_id')
            ->whereNull('r.deleted_at')
            ->when($from, fn ($q) => $q->whereDate('r.received_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('r.received_at', '<=', $to))
            ->groupBy('r.center_id')
            ->selectRaw("r.center_id, COUNT(*) as total_requests, SUM(s.code IN ({$placeholders})) as completed", self::DONE_STATUS_CODES)
            ->get()->keyBy('center_id');

        $centers = DB::table('centers')->orderBy('sort_order')->orderBy('id')->get()
            ->map(function ($c) use ($stats) {
                $total = (int) ($stats[$c->id]->total_requests ?? 0);
                $completed = (int) ($stats[$c->id]->completed ?? 0);

                return [
                    'center_id' => $c->id,
                    'center_name' => $c->name,
                    'total' => $total,
                    'completed' => $completed,
                    'remaining' => $total - $completed,
                    'ratio' => $total > 0 ? $completed / $total : 0.0,
                ];
            });

        $totalAll = (int) $centers->sum('total');
        $completedAll = (int) $centers->sum('completed');

        return [
            'centers' => $centers->sortBy([
                ['ratio', 'desc'],
                ['total', 'desc'],
                ['center_name', 'asc'],
            ])->values(),
            'total' => [
                'center_id' => null,
                'center_name' => 'الإجمالي',
                'total' => $totalAll,
                'completed' => $completedAll,
                'remaining' => $totalAll - $completedAll,
                'ratio' => $totalAll > 0 ? $completedAll / $totalAll : 0.0,
            ],
        ];
    }

    public function kpis(): array
    {
        $t = $this->centerRows()->last();

        return [
            'total' => $t['total_requests'],
            'finished' => $t['total_requests'] - $t['remaining'],
            'remaining' => $t['remaining'],
            'ratio' => $t['progress_ratio'],
            'contracted' => $t['contracted'],
            // الطلبات بلا مركز تدخل الإجمالي العام فقط
           'overall_total' => (int) DB::table('requests')->whereNull('deleted_at')->count(),
        ];
    }

    /** توزيع الطلبات على المراحل مع المواقف داخل كل مرحلة. */
  /** توزيع الطلبات على المراحل مع المواقف داخل كل مرحلة. */
public function stages(): Collection
{
    $rows = DB::table('stages as g')
        ->join('statuses as s', 's.stage_id', '=', 'g.id')
        ->leftJoin('requests as r', function ($j) {
            $j->on('r.status_id', '=', 's.id')->whereNotNull('r.center_id')
            ->whereNull('r.deleted_at');
        })
        ->groupBy('g.id', 'g.code', 'g.name_ar', 'g.sort_order', 's.id', 's.code', 's.name', 's.sort_order')
        ->get(['g.id as stage_id', 'g.code', 'g.name_ar', 'g.sort_order',
            's.id as status_id', 's.code as status_code', 's.name as status_name', 's.sort_order as status_sort',
            DB::raw('COUNT(r.id) as cnt')]);

    // المساحة العسكرية = تدقيق الخريطة الرقمية + دراسة المساحة العسكرية + دراسة تقنين الطلب
    $militaryCodes = ['audit_pending', 'military_study', 'military_study_legalization'];
    $fields = ['stage_id', 'code', 'name_ar', 'sort_order'];

    $pick = fn ($code) => collect($rows->firstWhere('status_code', $code))->only($fields)->all();
    $militaryStage = $pick('military_study');
    $auditStage = $pick('resend_after_audit'); // مرحلة «التدقيق والرفع المساحي»

    $rows = $rows->map(function ($s) use ($militaryCodes, $militaryStage, $auditStage) {
        if (in_array($s->status_code, $militaryCodes, true)) {
            foreach ($militaryStage as $f => $v) {
                $s->$f = $v;
            }
        } elseif ($s->status_code === 'send_to_military') {
            foreach ($auditStage as $f => $v) {
                $s->$f = $v;
            }
        }

        return $s;
    })->sortBy([['sort_order', 'asc'], ['status_sort', 'asc']]);

    return $rows->groupBy('stage_id')->map(fn ($g) => [
        'code' => $g->first()->code,
        'name' => $g->first()->name_ar,
        'count' => (int) $g->sum('cnt'),
        'statuses' => $g->map(fn ($s) => ['name' => $s->status_name, 'count' => (int) $s->cnt])->values()->all(),
    ])->filter(fn ($s) => $s['code'] !== 'unclassified' || $s['count'] > 0)->values();
}

    /** تنبيهات جودة البيانات (v_data_checks) - الأعداد غير الصفرية فقط. */
    public function alerts(): array
    {
        $labels = [
            'requests_without_center' => 'طلبات بدون مركز معروف',
            'post_decision_without_valid_decision' => 'طلبات «ما بعد البت» بلا قرار بت صالح (موافقة/رفض)',
            'unclassified_status' => 'طلبات بموقف غير مصنف',
            'negative_sent_to_military_centers' => 'مراكز فيها «مرسل للمساحة العسكرية» سالب (راجع الإدخال اليدوي)',
            'unclassified_inspection' => 'طلبات معاينة غير مصنفة (بالمراكز / رفع مساحي)', // السطر الجديد
            'unclassified_decision' => 'طلبات بت غير مصنفة',
            'contracting_decision_changed' => 'طلبات تعاقد جاري تغير قرارها',
        ];

        return DB::table('v_data_checks')->get()
            ->filter(fn ($c) => $c->cnt > 0)
            ->map(fn ($c) => ['label' => $labels[$c->check_name] ?? $c->check_name, 'count' => (int) $c->cnt])
            ->values()->all();
    }

    /** ما تغيّر في آخر رفعة ناجحة. */
    public function lastChanges(int $limit = 25): array
    {
        $batch = DB::table('import_batches')->where('status', 'done')->orderByDesc('report_date')->orderByDesc('id')->first();
        if (! $batch) {
            return ['batch' => null, 'total' => 0, 'rows' => collect()];
        }

        $q = DB::table('status_history as h')
            ->join('requests as r', 'r.id', '=', 'h.request_id')
            ->join('statuses as o', 'o.id', '=', 'h.old_status_id')
            ->join('statuses as n', 'n.id', '=', 'h.new_status_id')
            ->where('h.batch_id', $batch->id)
            ->whereNull('r.deleted_at');

        return [
            'batch' => $batch,
            'total' => (clone $q)->count(),
            'rows' => $q->orderByDesc('h.id')->limit($limit)
                ->get(['h.request_id', 'r.request_number', 'o.name as old_name', 'n.name as new_name']),
        ];
    }

    /** الاتجاه الزمني: عدد الطلبات في كل مرحلة عبر لقطات آخر $days تاريخ. */
    public function trend(int $days = 10): array
    {
        $dates = DB::table('daily_snapshots')->distinct()->orderByDesc('snapshot_date')->limit($days)->pluck('snapshot_date')->sort()->values();
        if ($dates->isEmpty()) {
            return ['dates' => [], 'stages' => []];
        }

        $data = DB::table('daily_snapshots as d')
            ->join('statuses as s', 's.id', '=', 'd.status_id')
            ->join('stages as g', 'g.id', '=', 's.stage_id')
            ->whereIn('d.snapshot_date', $dates)
            ->groupBy('g.id', 'g.name_ar', 'g.sort_order', 'd.snapshot_date')
            ->orderBy('g.sort_order')
            ->get(['g.name_ar', 'g.sort_order', 'd.snapshot_date', DB::raw('SUM(d.requests_count) as cnt')]);

        $stages = [];
        foreach ($data->groupBy('name_ar') as $name => $g) {
            $stages[$name] = $dates->mapWithKeys(fn ($d) => [$d => (int) ($g->firstWhere('snapshot_date', $d)->cnt ?? 0)])->all();
        }

        return ['dates' => $dates->all(), 'stages' => $stages];
    }

    private function normalize(array $r): array
    {
        foreach ($r as $k => $v) {
            if ($k === 'center_name') {
                continue;
            }
            $r[$k] = $k === 'progress_ratio' ? (float) $v : (int) $v;
        }

        return $r;
    }
}
