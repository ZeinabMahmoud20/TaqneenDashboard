<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE request_inspection_choices MODIFY choice
            ENUM('center','survey','deferred','changes','under_decision') NULL");

        DB::statement(<<<'SQL'
CREATE OR REPLACE VIEW v_decision_requests AS
select r.id as request_id, r.center_id, coalesce(h.history_id, 0) as history_id,
       c.choice, c.user_id, c.created_at as chosen_at
from requests r
join statuses s on s.id = r.status_id and s.code = 'committee_pending'
left join (select request_id, max(id) as history_id from status_history group by request_id) h
       on h.request_id = r.id
left join request_inspection_choices c on c.id = (
       select max(c2.id) from request_inspection_choices c2
       where c2.request_id = r.id and c2.status_history_id = coalesce(h.history_id, 0))
       and c.choice in ('deferred','changes','under_decision')
where r.deleted_at is null
SQL);

        foreach (['deferred_at_centers', 'changes_received', 'under_decision'] as $col) {
            DB::statement("ALTER TABLE center_manual_entries ALTER COLUMN $col SET DEFAULT 0");
        }
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS v_decision_requests');
    }
};