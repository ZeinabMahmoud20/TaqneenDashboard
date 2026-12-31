<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->timestamps();
        });

        Schema::create('payment_batches', function (Blueprint $table) {
            $table->id();
            $table->string('file_name');
            $table->string('stored_path')->nullable();
            $table->string('status', 20)->default('queued');
            $table->unsignedInteger('rows_total')->default(0);
            $table->unsignedInteger('rows_inserted')->default(0);
            $table->unsignedInteger('rows_updated')->default(0);
            $table->unsignedInteger('rows_unchanged')->default(0);
            $table->unsignedInteger('rows_rejected')->default(0);
            $table->json('summary')->nullable();
            $table->text('error')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('finished_at')->nullable();
        });

        Schema::create('request_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->constrained('requests')->cascadeOnDelete();
            $table->foreignId('fee_type_id')->constrained('fee_types');
            $table->dateTime('permission_at', 3);
            $table->decimal('amount', 12, 2)->nullable();
            $table->boolean('is_paid')->default(false);
            $table->string('issuer', 100)->nullable();
            $table->string('branch', 150)->nullable();
            $table->date('issued_at')->nullable();
            $table->string('document_number', 50)->nullable()->index();
            $table->string('authorization_entity', 150)->nullable();
            $table->foreignId('last_batch_id')->nullable()->constrained('payment_batches')->nullOnDelete();
            $table->timestamps();

            $table->unique(['request_id', 'permission_at', 'fee_type_id'], 'request_payments_row_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('request_payments');
        Schema::dropIfExists('payment_batches');
        Schema::dropIfExists('fee_types');
    }
};
