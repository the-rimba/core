<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $prefix = config('operations-qualification.table_prefix', 'oq_');

        Schema::create($prefix . 'qualification_attempt_logs', function (Blueprint $table) use ($prefix) {
            $table->id();
            $table->foreignId('qualification_attempt_id')
                ->constrained($prefix . 'qualification_attempts')
                ->cascadeOnDelete();
            $table->unsignedBigInteger('person_id')->index();
            $table->string('event', 64);
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->json('context')->nullable();
            $table->timestamp('logged_at')->useCurrent();
        });
    }

    public function down(): void
    {
        $prefix = config('operations-qualification.table_prefix', 'oq_');
        Schema::dropIfExists($prefix . 'qualification_attempt_logs');
    }
};
