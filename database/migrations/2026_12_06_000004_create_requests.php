<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('requests', function (Blueprint $t) {
            $t->id();
            $t->string('request_number', 30)->unique(); // نص - مفتاح الـ upsert

            // البيانات الأساسية (الحقول الحساسة: applicant_name, national_id, mobile, next_of_kin_phone)
            $t->string('applicant_name')->nullable();
            $t->string('national_id', 20)->nullable();
            $t->date('request_date')->nullable();
            $t->string('governorate', 100)->nullable();
            $t->string('city', 100)->nullable();
            $t->string('center_raw', 100);
            $t->unsignedSmallInteger('center_id')->nullable();
            $t->string('shiakha', 150)->nullable();
            $t->string('activity', 50)->nullable();
            $t->string('mobile', 30)->nullable();
            $t->string('next_of_kin_phone', 30)->nullable();
            $t->decimal('area_feddan', 14, 4)->nullable();
            $t->decimal('area_meter', 14, 2)->nullable();
            $t->text('authorization_text')->nullable();   // O-12: القيم لم تُفحص بعد
            $t->dateTime('received_at')->nullable();

            $t->unsignedSmallInteger('status_id');        // الموقف (العمود Q)

            // المعاينة
            $t->date('inspection_date')->nullable();
            $t->decimal('agricultural_area', 14, 4)->nullable();
            $t->decimal('building_area', 14, 4)->nullable();
            $t->string('inspection_decision', 50)->nullable();
            $t->text('inspection_notes')->nullable();

            // المساحة العسكرية
            $t->dateTime('replied_at')->nullable();
            $t->unsignedTinyInteger('compliance_status_id')->nullable(); // الموقف (العمود Y)
            $t->text('reason')->nullable();
            $t->text('review_notes')->nullable();

            // البت
            $t->string('decision', 30)->nullable();
            $t->date('decision_date')->nullable();

            // التعاقد
            $t->date('contract_date')->nullable();
            $t->decimal('feddan_price', 14, 2)->nullable();
            $t->decimal('meter_price', 14, 2)->nullable();
            $t->string('contract_type', 255)->nullable();
            $t->unsignedSmallInteger('installments_count')->nullable();
            $t->decimal('contract_area_feddan', 14, 4)->nullable();
            $t->decimal('contract_area_meter', 14, 2)->nullable();

            // تتبع الاستيراد
            $t->char('row_hash', 40)->nullable();         // بصمة الصف: لاكتشاف التغيّر وضمان idempotency
            $t->unsignedInteger('last_batch_id')->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $t->index(['center_id', 'status_id'], 'ix_requests_center_status');
            $t->index('status_id');
            $t->index('compliance_status_id');
            $t->index('request_date');
            $t->index('decision');
            $t->index('contract_date');

            $t->foreign('center_id')->references('id')->on('centers');
            $t->foreign('status_id')->references('id')->on('statuses');
            $t->foreign('compliance_status_id')->references('id')->on('compliance_statuses');
            $t->foreign('last_batch_id')->references('id')->on('import_batches');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('requests');
    }
};
