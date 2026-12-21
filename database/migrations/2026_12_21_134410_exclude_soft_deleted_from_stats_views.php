<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement($this->statsView(' and r.deleted_at is null'));
        DB::statement($this->dataChecksView(' and r.deleted_at is null'));
        DB::statement($this->centerStatusCountsView(' and r.deleted_at is null'));
    }

    public function down(): void
    {
        // يرجع التعريف القديم (بدون استثناء المحذوف)
        DB::statement($this->statsView(''));
        DB::statement($this->dataChecksView(''));
        DB::statement($this->centerStatusCountsView(''));
    }

    private function statsView(string $f): string
    {
        return <<<SQL
CREATE OR REPLACE VIEW v_stats_168 AS
select
    x.center_id AS center_id,
    x.center_name AS center_name,
    x.total_requests AS total_requests,
    x.total_requests AS examined,
    x.waiting_fee AS waiting_fee,
    x.waiting_inspection_centers + x.waiting_survey_upload AS waiting_inspection_system,
    x.waiting_inspection_centers AS waiting_inspection_centers,
    x.waiting_survey_upload AS waiting_survey_upload,
    x.sent_to_military AS sent_to_military,
    x.deferred_at_centers AS deferred_at_centers,
    x.changes_received AS changes_received,
    x.under_decision AS under_decision,
    x.decided_approved AS decided_approved,
    x.decided_rejected AS decided_rejected,
    x.contracting_in_progress AS contracting_in_progress,
    x.contracted AS contracted,
    x.waiting_recovery AS waiting_recovery,
    x.recovered AS recovered,
    x.benefit_collected AS benefit_collected,
    x.closed AS closed,
    x.total_requests - x.contracted - x.recovered - x.benefit_collected - x.closed AS remaining,
    case when x.total_requests = 0 then 0
         else (x.closed + x.benefit_collected + x.recovered + x.contracted) / x.total_requests
    end AS progress_ratio
from (
    select
        c.id AS center_id,
        c.name AS center_name,
        c.sort_order AS sort_order,
        coalesce(t.total_requests, 0) AS total_requests,
        coalesce(t.waiting_fee, 0) AS waiting_fee,
        coalesce(t.sent_to_military, 0) AS sent_to_military,
        coalesce(t.decided_approved, 0) AS decided_approved,
        coalesce(t.decided_rejected, 0) AS decided_rejected,
        coalesce(t.contracted, 0) AS contracted,
        coalesce(t.recovered, 0) AS recovered,
        coalesce(t.benefit_collected, 0) AS benefit_collected,
        coalesce(t.closed, 0) AS closed,
        coalesce(m.waiting_inspection_centers, 0) AS waiting_inspection_centers,
        coalesce(m.waiting_survey_upload, 0) AS waiting_survey_upload,
        coalesce(m.deferred_at_centers, 0) AS deferred_at_centers,
        coalesce(m.changes_received, 0) AS changes_received,
        coalesce(m.under_decision, 0) AS under_decision,
        coalesce(m.contracting_in_progress, 0) AS contracting_in_progress,
        coalesce(m.waiting_recovery, 0) AS waiting_recovery
    from centers c
    left join (
        select
            r.center_id AS center_id,
            count(0) AS total_requests,
            sum(s.code = 'fee_pending') AS waiting_fee,
            sum(s.code in ('audit_pending','military_study','military_study_legalization')) AS sent_to_military,
            sum(s.code = 'post_decision_pending' and r.decision = 'موافقة') AS decided_approved,
            sum(s.code = 'post_decision_pending' and r.decision = 'رفض') AS decided_rejected,
            sum(s.code = 'finished_contract') AS contracted,
            sum(s.code = 'finished_recovery') AS recovered,
            sum(s.code = 'finished_benefit') AS benefit_collected,
            sum(s.code = 'closed') AS closed
        from requests r
        join statuses s on s.id = r.status_id
        where r.center_id is not null{$f}
        group by r.center_id
    ) t on t.center_id = c.id
    left join v_manual_latest m on m.center_id = c.id
) x
order by x.sort_order
SQL;
    }

    private function dataChecksView(string $f): string
    {
        return <<<SQL
CREATE OR REPLACE VIEW v_data_checks AS
select 'requests_without_center' AS check_name, count(0) AS cnt
from requests r
where r.center_id is null{$f}
union all
select 'post_decision_without_valid_decision', count(0)
from requests r
join statuses s on s.id = r.status_id
where s.code = 'post_decision_pending'
  and (r.decision is null or r.decision not in ('موافقة','رفض')){$f}
union all
select 'unclassified_status', count(0)
from requests r
join statuses s on s.id = r.status_id
join stages g on g.id = s.stage_id
where g.code = 'unclassified'{$f}
union all
select 'negative_sent_to_military_centers', count(0)
from v_stats_168
where v_stats_168.sent_to_military < 0
SQL;
    }

    private function centerStatusCountsView(string $f): string
{
    return <<<SQL
CREATE OR REPLACE VIEW v_center_status_counts AS
select
    c.id AS center_id,
    c.name AS center_name,
    s.id AS status_id,
    s.name AS status_name,
    g.code AS stage_code,
    g.name_ar AS stage_name,
    count(r.id) AS requests_count
from centers c
join statuses s
join stages g on g.id = s.stage_id
left join requests r
    on r.center_id = c.id and r.status_id = s.id{$f}
group by c.id, c.name, s.id, s.name, g.code, g.name_ar
SQL;
}
};