<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1) جدول الطلبات: حذف ناعم + hash للصف
        // (الفهرس الفريد على request_number موجود مسبقاً، لا نضيفه)
        Schema::table('requests', function (Blueprint $table) {
            if (! Schema::hasColumn('requests', 'deleted_at')) {
                $table->softDeletes();
            }
            if (! Schema::hasColumn('requests', 'row_hash')) {
                $table->char('row_hash', 40)->nullable();
            }
        });

// 2) جدول مؤقت لمفاتيح الملف المرفوع
if (! Schema::hasTable('import_keys')) {
    Schema::create('import_keys', function (Blueprint $table) {
        $table->unsignedInteger('import_batch_id');   // نفس نوع import_batches.id
        $table->string('request_number');
        $table->char('row_hash', 40);

        $table->primary(['import_batch_id', 'request_number']);

        $table->foreign('import_batch_id')
            ->references('id')->on('import_batches')
            ->cascadeOnDelete();
    });
}

        // 3) نتائج التحليل في جدول الرفعات
        Schema::table('import_batches', function (Blueprint $table) {
            foreach (['rows_total', 'rows_new', 'rows_changed', 'rows_restored', 'rows_missing'] as $col) {
                if (! Schema::hasColumn('import_batches', $col)) {
                    $table->unsignedInteger($col)->nullable();
                }
            }
            if (! Schema::hasColumn('import_batches', 'diff_sample')) {
                $table->json('diff_sample')->nullable();
            }
        });
    }

    public function down(): void
    {
        // متعمّد: لا نحذف أعمدة قد تكون موجودة من قبل
        Schema::dropIfExists('import_keys');

        Schema::table('import_batches', function (Blueprint $table) {
            foreach (['rows_total', 'rows_new', 'rows_changed', 'rows_restored', 'rows_missing', 'diff_sample'] as $col) {
                if (Schema::hasColumn('import_batches', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};