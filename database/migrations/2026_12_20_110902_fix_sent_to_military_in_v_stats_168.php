<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE VIEW v_stats_168 AS
SELECT
  x.center_id,
  x.center_name,
  x.total_requests,
  x.total_requests                                  AS examined,
  x.waiting_fee,
  x.waiting_inspection_centers + x.waiting_survey_upload AS waiting_inspection_system,
  x.waiting_inspection_centers,
  x.waiting_survey_upload,
  x.sent_to_military,
  x.deferred_at_centers,
  x.changes_received,
  x.under_decision,
  x.decided_approved,
  x.decided_rejected,
  x.contracting_in_progress,
  x.contracted,
  x.waiting_recovery,
  x.recovered,
  x.benefit_collected,
  x.closed,
  x.total_requests - x.contracted - x.recovered - x.benefit_collected - x.closed AS remaining,
  CASE WHEN x.total_requests = 0 THEN 0
       ELSE (x.closed + x.benefit_collected + x.recovered + x.contracted) / x.total_requests
  END AS progress_ratio
FROM (
  SELECT
    c.id AS center_id, c.name AS center_name, c.sort_order,
    COALESCE(t.total_requests, 0)   AS total_requests,
    COALESCE(t.waiting_fee, 0)      AS waiting_fee,
    COALESCE(t.sent_to_military, 0) AS sent_to_military,
    COALESCE(t.decided_approved, 0) AS decided_approved,
    COALESCE(t.decided_rejected, 0) AS decided_rejected,
    COALESCE(t.contracted, 0)       AS contracted,
    COALESCE(t.recovered, 0)        AS recovered,
    COALESCE(t.benefit_collected, 0) AS benefit_collected,
    COALESCE(t.closed, 0)           AS closed,
    COALESCE(m.waiting_inspection_centers, 0) AS waiting_inspection_centers,
    COALESCE(m.waiting_survey_upload, 0)      AS waiting_survey_upload,
    COALESCE(m.deferred_at_centers, 0)        AS deferred_at_centers,
    COALESCE(m.changes_received, 0)           AS changes_received,
    COALESCE(m.under_decision, 0)             AS under_decision,
    COALESCE(m.contracting_in_progress, 0)    AS contracting_in_progress,
    COALESCE(m.waiting_recovery, 0)           AS waiting_recovery
  FROM centers c
  LEFT JOIN (
    SELECT r.center_id,
           COUNT(*) AS total_requests,
           SUM(s.code = 'fee_pending') AS waiting_fee,
           SUM(s.code IN ('audit_pending','military_study','military_study_legalization')) AS sent_to_military,
           SUM(s.code = 'post_decision_pending' AND r.decision = 'موافقة') AS decided_approved,
           SUM(s.code = 'post_decision_pending' AND r.decision = 'رفض')    AS decided_rejected,
           SUM(s.code = 'finished_contract') AS contracted,
           SUM(s.code = 'finished_recovery') AS recovered,
           SUM(s.code = 'finished_benefit')  AS benefit_collected,
           SUM(s.code = 'closed')            AS closed
    FROM requests r
    JOIN statuses s ON s.id = r.status_id
    WHERE r.center_id IS NOT NULL
    GROUP BY r.center_id
  ) t ON t.center_id = c.id
  LEFT JOIN v_manual_latest m ON m.center_id = c.id
) x
ORDER BY x.sort_order
SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE VIEW v_stats_168 AS
SELECT
  x.center_id,
  x.center_name,
  x.total_requests,
  x.total_requests                                  AS examined,
  x.waiting_fee,
  x.waiting_inspection_centers + x.waiting_survey_upload AS waiting_inspection_system,
  x.waiting_inspection_centers,
  x.waiting_survey_upload,
  x.total_requests - x.waiting_fee
    - (x.waiting_inspection_centers + x.waiting_survey_upload)
    - x.deferred_at_centers - x.changes_received - x.under_decision
    - x.decided_approved - x.decided_rejected
    - x.contracting_in_progress - x.contracted - x.waiting_recovery
    - x.recovered - x.benefit_collected - x.closed  AS sent_to_military,
  x.deferred_at_centers,
  x.changes_received,
  x.under_decision,
  x.decided_approved,
  x.decided_rejected,
  x.contracting_in_progress,
  x.contracted,
  x.waiting_recovery,
  x.recovered,
  x.benefit_collected,
  x.closed,
  x.total_requests - x.contracted - x.recovered - x.benefit_collected - x.closed AS remaining,
  CASE WHEN x.total_requests = 0 THEN 0
       ELSE (x.closed + x.benefit_collected + x.recovered + x.contracted) / x.total_requests
  END AS progress_ratio
FROM (
  SELECT
    c.id AS center_id, c.name AS center_name, c.sort_order,
    COALESCE(t.total_requests, 0)   AS total_requests,
    COALESCE(t.waiting_fee, 0)      AS waiting_fee,
    COALESCE(t.decided_approved, 0) AS decided_approved,
    COALESCE(t.decided_rejected, 0) AS decided_rejected,
    COALESCE(t.contracted, 0)       AS contracted,
    COALESCE(t.recovered, 0)        AS recovered,
    COALESCE(t.benefit_collected, 0) AS benefit_collected,
    COALESCE(t.closed, 0)           AS closed,
    COALESCE(m.waiting_inspection_centers, 0) AS waiting_inspection_centers,
    COALESCE(m.waiting_survey_upload, 0)      AS waiting_survey_upload,
    COALESCE(m.deferred_at_centers, 0)        AS deferred_at_centers,
    COALESCE(m.changes_received, 0)           AS changes_received,
    COALESCE(m.under_decision, 0)             AS under_decision,
    COALESCE(m.contracting_in_progress, 0)    AS contracting_in_progress,
    COALESCE(m.waiting_recovery, 0)           AS waiting_recovery
  FROM centers c
  LEFT JOIN (
    SELECT r.center_id,
           COUNT(*) AS total_requests,
           SUM(s.code = 'fee_pending') AS waiting_fee,
           SUM(s.code = 'post_decision_pending' AND r.decision = 'موافقة') AS decided_approved,
           SUM(s.code = 'post_decision_pending' AND r.decision = 'رفض')    AS decided_rejected,
           SUM(s.code = 'finished_contract') AS contracted,
           SUM(s.code = 'finished_recovery') AS recovered,
           SUM(s.code = 'finished_benefit')  AS benefit_collected,
           SUM(s.code = 'closed')            AS closed
    FROM requests r
    JOIN statuses s ON s.id = r.status_id
    WHERE r.center_id IS NOT NULL
    GROUP BY r.center_id
  ) t ON t.center_id = c.id
  LEFT JOIN v_manual_latest m ON m.center_id = c.id
) x
ORDER BY x.sort_order
SQL);
    }
};