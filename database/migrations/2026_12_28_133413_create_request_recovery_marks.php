<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('request_recovery_marks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('request_id')->constrained('requests');
            $t->unsignedBigInteger('status_history_id')->default(0);
            $t->boolean('is_waiting');
            $t->foreignId('user_id')->constrained('users');
            $t->timestamp('created_at')->useCurrent();
            $t->index(['request_id', 'status_history_id']);
        });

        DB::statement(<<<'SQL'
CREATE OR REPLACE VIEW v_recovery_requests AS
select r.id as request_id, r.center_id, s.name as status_name, coalesce(h.history_id, 0) as history_id,
       coalesce(m.is_waiting, 0) as is_waiting, m.user_id, m.created_at as marked_at
from requests r
join statuses s on s.id = r.status_id and s.code <> 'finished_recovery'
left join (select request_id, max(id) as history_id from status_history group by request_id) h
       on h.request_id = r.id
left join request_recovery_marks m on m.id = (
       select max(m2.id) from request_recovery_marks m2
       where m2.request_id = r.id and m2.status_history_id = coalesce(h.history_id, 0))
where r.deleted_at is null
SQL);
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS v_recovery_requests');
        Schema::dropIfExists('request_recovery_marks');
    }
};