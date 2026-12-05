<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('centers', function (Blueprint $t) {
            $t->smallIncrements('id');
            $t->string('name', 100)->unique();
            $t->unsignedSmallInteger('sort_order')->default(0);
        });

        Schema::create('center_aliases', function (Blueprint $t) {
            $t->increments('id');
            $t->string('raw_center', 100);
            $t->string('raw_shiakha', 150)->nullable(); // NULL = أي شياخة
            $t->unsignedSmallInteger('center_id');
            $t->unique(['raw_center', 'raw_shiakha'], 'uq_alias');
            $t->foreign('center_id')->references('id')->on('centers');
        });

        Schema::create('stages', function (Blueprint $t) {
            $t->tinyIncrements('id');
            $t->string('code', 30)->unique();
            $t->string('name_ar', 100);
            $t->unsignedTinyInteger('sort_order');
        });

        Schema::create('statuses', function (Blueprint $t) {
            $t->smallIncrements('id');
            $t->string('code', 40)->unique();
            $t->string('name', 200)->unique(); // النص كما يظهر في الإكسيل (بعد TRIM)
            $t->unsignedTinyInteger('stage_id');
            $t->boolean('is_final')->default(false);
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->foreign('stage_id')->references('id')->on('stages');
        });

        Schema::create('compliance_statuses', function (Blueprint $t) {
            $t->tinyIncrements('id');
            $t->string('name', 100)->unique();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('compliance_statuses');
        Schema::dropIfExists('statuses');
        Schema::dropIfExists('stages');
        Schema::dropIfExists('center_aliases');
        Schema::dropIfExists('centers');
    }
};
