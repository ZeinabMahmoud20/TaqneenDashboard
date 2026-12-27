<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('request_inspection_choices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('request_id')->constrained('requests');
            $t->unsignedBigInteger('status_history_id')->default(0);
            $t->enum('choice', ['center', 'survey'])->nullable();
            $t->foreignId('user_id')->constrained('users');
            $t->timestamp('created_at')->useCurrent();
            $t->index(['request_id', 'status_history_id']);
        });

        DB::statement(<<<'SQL'
CREATE OR REPLACE VIEW v_inspection_requests AS
select r.id as request_id, r.center_id, coalesce(h.history_id, 0) as history_id,
       c.choice, c.user_id, c.created_at as chosen_at
from requests r
join statuses s on s.id = r.status_id and s.code = 'inspection_opinion'
left join (select request_id, max(id) as history_id from status_history group by request_id) h
       on h.request_id = r.id
left join request_inspection_choices c on c.id = (
       select max(c2.id) from request_inspection_choices c2
       where c2.request_id = r.id and c2.status_history_id = coalesce(h.history_id, 0))
where r.deleted_at is null
SQL);

        foreach (['waiting_inspection_centers', 'waiting_survey_upload'] as $col) {
            DB::statement("ALTER TABLE center_manual_entries ALTER COLUMN $col SET DEFAULT 0");
        }
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS v_inspection_requests');
        Schema::dropIfExists('request_inspection_choices');
    }
};