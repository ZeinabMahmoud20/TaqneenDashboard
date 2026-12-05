<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_batches', function (Blueprint $t) {
            $t->increments('id');
            $t->string('file_name');
            $t->date('report_date')->nullable();
            $t->string('status', 20)->default('queued'); // queued | processing | done | failed
            $t->unsignedInteger('rows_total')->default(0);
            $t->unsignedInteger('rows_inserted')->default(0);
            $t->unsignedInteger('rows_updated')->default(0);
            $t->unsignedInteger('rows_status_changed')->default(0);
            $t->unsignedInteger('rows_missing')->default(0); // في القاعدة وغائبة عن الملف
            $t->json('summary')->nullable();                 // تحذيرات وأخطاء
            $t->text('error')->nullable();
            $t->string('stored_path')->nullable();           // يُحذف بعد المعالجة
            $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('created_at')->useCurrent();
            $t->timestamp('finished_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_batches');
    }
};
