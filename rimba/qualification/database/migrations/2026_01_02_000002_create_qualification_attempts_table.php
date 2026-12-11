<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $prefix = config('operations-qualification.table_prefix', 'oq_');

        Schema::create($prefix . 'qualification_attempts', function (Blueprint $table) use ($prefix) {
            $table->id();
            $table->string('attempt_code', 32)->unique();
            $table->foreignId('qualification_test_id')
                ->constrained($prefix . 'qualification_tests')
                ->cascadeOnDelete();
            $table->unsignedBigInteger('person_id')->index();
            $table->string('status', 32)->default('in_progress');
            $table->json('presented_questions')->nullable();
            $table->json('submitted_answers')->nullable();
            $table->decimal('score', 5, 2)->nullable();
            $table->boolean('is_passed')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        $prefix = config('operations-qualification.table_prefix', 'oq_');
        Schema::dropIfExists($prefix . 'qualification_attempts');
    }
};
