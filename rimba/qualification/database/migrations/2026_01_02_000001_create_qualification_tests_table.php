<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $prefix = config('operations-qualification.table_prefix', 'oq_');

        Schema::create($prefix . 'qualification_tests', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('assessment_type')->default('multiple_choice');
            $table->json('schema_definition')->nullable();
            $table->json('questions')->nullable();
            $table->boolean('is_questions_shuffleable')->default(true);
            $table->boolean('is_answers_shuffleable')->default(true);
            $table->unsignedTinyInteger('passing_score')->default(80);
            $table->unsignedInteger('time_limit_minutes')->nullable();
            $table->unsignedInteger('validity_days')->nullable()->comment('Null means non-expiring');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        $prefix = config('operations-qualification.table_prefix', 'oq_');
        Schema::dropIfExists($prefix . 'qualification_tests');
    }
};
