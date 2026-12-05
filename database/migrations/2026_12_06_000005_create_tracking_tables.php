<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('status_history', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('request_id');
            $t->unsignedSmallInteger('old_status_id')->nullable(); // NULL = أول ظهور
            $t->unsignedSmallInteger('new_status_id');
            $t->unsignedInteger('batch_id')->nullable();
            $t->timestamp('changed_at')->useCurrent();
            $t->index(['request_id', 'changed_at'], 'ix_hist_request');
            $t->index('new_status_id');
            $t->index('batch_id');
            $t->foreign('request_id')->references('id')->on('requests')->cascadeOnDelete();
            $t->foreign('old_status_id')->references('id')->on('statuses');
            $t->foreign('new_status_id')->references('id')->on('statuses');
            $t->foreign('batch_id')->references('id')->on('import_batches');
        });

        Schema::create('daily_snapshots', function (Blueprint $t) {
            $t->date('snapshot_date');
            $t->unsignedSmallInteger('center_id');
            $t->unsignedSmallInteger('status_id');
            $t->unsignedInteger('requests_count');
            $t->unsignedInteger('batch_id')->nullable();
            $t->primary(['snapshot_date', 'center_id', 'status_id']);
            $t->foreign('center_id')->references('id')->on('centers');
            $t->foreign('status_id')->references('id')->on('statuses');
            $t->foreign('batch_id')->references('id')->on('import_batches');
        });

        Schema::create('center_manual_entries', function (Blueprint $t) {
            $t->increments('id');
            $t->date('entry_date');
            $t->unsignedSmallInteger('center_id');
            $t->unsignedInteger('waiting_inspection_centers')->default(0); // F
            $t->unsignedInteger('waiting_survey_upload')->default(0);      // G
            $t->unsignedInteger('deferred_at_centers')->default(0);        // I
            $t->unsignedInteger('changes_received')->default(0);           // J
            $t->unsignedInteger('under_decision')->default(0);             // K
            $t->unsignedInteger('contracting_in_progress')->default(0);    // N
            $t->unsignedInteger('waiting_recovery')->default(0);           // P
            $t->foreignId('entered_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('created_at')->useCurrent();
            $t->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $t->unique(['entry_date', 'center_id'], 'uq_manual_date_center');
            $t->foreign('center_id')->references('id')->on('centers');
        });

        // سجل تدقيق: الاطلاع على البيانات الشخصية وغيره
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action', 50);
            $t->unsignedBigInteger('request_id')->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['action', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('center_manual_entries');
        Schema::dropIfExists('daily_snapshots');
        Schema::dropIfExists('status_history');
    }
};
