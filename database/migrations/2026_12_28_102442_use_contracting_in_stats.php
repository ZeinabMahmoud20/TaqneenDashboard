<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// شغّله بعد تحويل الطلبات الجارية، وبعد تشغيل 000004
return new class extends Migration
{
    public function up(): void
    {
        DB::statement($this->statsView(true));
        DB::statement($this->dataChecksView(true));
    }

    public function down(): void
    {
        DB::statement($this->statsView(false));
        DB::statement($this->dataChecksView(false));
    }

    private function statsView(bool $new): string
    {
        $join = $new
            ? "left join v_contracting_requests v on v.request_id = r.id and v.choice = 'contracting'"
            : '';
        $notRunning = $new ? 'and v.request_id is null' : '';
        $runningCount = $new ? 'sum(v.request_id is not null) AS contracting_in_progress,' : '';
        $running = $new ? 't.contracting_in_progress' : 'm.contracting_in_progress';

        return <<<SQL
CREATE OR REPLACE VIEW v_stats_168 AS
select
    x.center_id, x.center_name, x.total_requests, x.total_requests AS examined, x.waiting_fee,
    x.waiting_inspection_system, x.waiting_inspection_centers, x.waiting_survey_upload,
    x.sent_to_military, x.deferred_at_centers, x.changes_received, x.under_decision, x.waiting_decision,
    x.decided_approved, x.decided_rejected, x.contracting_in_progress, x.contracted,
    x.waiting_recovery, x.recovered, x.benefit_collected, x.closed,
    x.total_requests - x.contracted - x.recovered - x.benefit_collected - x.closed AS remaining,
    case when x.total_requests = 0 then 0
         else (x.closed + x.benefit_collected + x.recovered + x.contracted) / x.total_requests
    end AS progress_ratio
from (
    select
        c.id AS center_id, c.name AS center_name, c.sort_order,
        coalesce(t.total_requests, 0) AS total_requests,
        coalesce(t.waiting_fee, 0) AS waiting_fee,
        coalesce(t.sent_to_military, 0) AS sent_to_military,
        coalesce(t.decided_approved, 0) AS decided_approved,
        coalesce(t.decided_rejected, 0) AS decided_rejected,
        coalesce(t.contracted, 0) AS contracted,
        coalesce(t.recovered, 0) AS recovered,
        coalesce(t.benefit_collected, 0) AS benefit_collected,
        coalesce(t.closed, 0) AS closed,
        coalesce(i.at_center, 0) AS waiting_inspection_centers,
        coalesce(i.survey, 0) AS waiting_survey_upload,
        coalesce(i.total, 0) AS waiting_inspection_system,
        coalesce(d.deferred, 0) AS deferred_at_centers,
        coalesce(d.changes, 0) AS changes_received,
        coalesce(d.under_decision, 0) AS under_decision,
        coalesce(d.total, 0) AS waiting_decision,
        coalesce({$running}, 0) AS contracting_in_progress,
        coalesce(m.waiting_recovery, 0) AS waiting_recovery
    from centers c
    left join (
        select
            r.center_id,
            count(0) AS total_requests,
            sum(s.code = 'fee_pending') AS waiting_fee,
            sum(s.code in ('audit_pending','military_study','military_study_legalization')) AS sent_to_military,
            sum(s.code = 'post_decision_pending' and r.decision = 'موافقة' {$notRunning}) AS decided_approved,
            sum(s.code = 'post_decision_pending' and r.decision = 'رفض' {$notRunning}) AS decided_rejected,
            {$runningCount}
            sum(s.code = 'finished_contract') AS contracted,
            sum(s.code = 'finished_recovery') AS recovered,
            sum(s.code = 'finished_benefit') AS benefit_collected,
            sum(s.code = 'closed') AS closed
        from requests r
        join statuses s on s.id = r.status_id
        {$join}
        where r.center_id is not null and r.deleted_at is null
        group by r.center_id
    ) t on t.center_id = c.id
    left join v_manual_latest m on m.center_id = c.id
    left join (
        select center_id, count(0) AS total, sum(choice = 'center') AS at_center, sum(choice = 'survey') AS survey
        from v_inspection_requests group by center_id
    ) i on i.center_id = c.id
    left join (
        select center_id, count(0) AS total, sum(choice = 'deferred') AS deferred,
               sum(choice = 'changes') AS changes, sum(choice = 'under_decision') AS under_decision
        from v_decision_requests group by center_id
    ) d on d.center_id = c.id
) x
order by x.sort_order
SQL;
    }

    private function dataChecksView(bool $new): string
    {
        $extra = $new
            ? "union all
select 'contracting_decision_changed', count(0) from v_contracting_requests
where choice = 'contracting' and coalesce(decision, '') <> 'موافقة'"
            : '';

        return <<<SQL
CREATE OR REPLACE VIEW v_data_checks AS
select 'requests_without_center' AS check_name, count(0) AS cnt
from requests r where r.center_id is null and r.deleted_at is null
union all
select 'post_decision_without_valid_decision', count(0)
from requests r join statuses s on s.id = r.status_id
where s.code = 'post_decision_pending'
  and (r.decision is null or r.decision not in ('موافقة','رفض')) and r.deleted_at is null
union all
select 'unclassified_status', count(0)
from requests r join statuses s on s.id = r.status_id join stages g on g.id = s.stage_id
where g.code = 'unclassified' and r.deleted_at is null
union all
select 'negative_sent_to_military_centers', count(0)
from v_stats_168 where v_stats_168.sent_to_military < 0
union all
select 'unclassified_inspection', count(0) from v_inspection_requests where choice is null
union all
select 'unclassified_decision', count(0) from v_decision_requests where choice is null
{$extra}
SQL;
    }
};