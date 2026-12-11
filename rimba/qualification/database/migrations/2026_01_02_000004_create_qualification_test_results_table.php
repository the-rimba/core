<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $prefix = config('operations-qualification.table_prefix', 'oq_');

        Schema::create($prefix . 'qualification_test_results', function (Blueprint $table) use ($prefix) {
            $table->id();
            $table->string('certificate_code', 32)->unique();
            $table->foreignId('qualification_test_id')
                ->constrained($prefix . 'qualification_tests')
                ->cascadeOnDelete();
            $table->foreignId('qualification_attempt_id')
                ->nullable()
                ->constrained($prefix . 'qualification_attempts')
                ->nullOnDelete();
            $table->unsignedBigInteger('person_id')->index();
            $table->string('status', 32)->default('qualified');
            $table->decimal('score', 5, 2);
            $table->timestamp('qualified_at');
            $table->timestamp('expires_at')->nullable();
            $table->unsignedBigInteger('verified_by_id')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        $prefix = config('operations-qualification.table_prefix', 'oq_');
        Schema::dropIfExists($prefix . 'qualification_test_results');
    }
};
