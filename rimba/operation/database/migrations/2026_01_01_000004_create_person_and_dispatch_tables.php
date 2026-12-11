<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('people', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('employee_code')->unique();
            $table->string('name');
            $table->string('role_type')->index();
            $table->string('shift')->default('Day');
            $table->timestamps();
        });

        Schema::create('person_qualifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id')->constrained('people')->cascadeOnDelete();
            $table->morphs('qualifiable');
            $table->date('valid_until')->nullable();
            $table->timestamps();
        });

        Schema::create('task_assignments', function (Blueprint $table) {
            $table->id();
            $table->string('task_number')->unique();
            $table->foreignId('process_id')->constrained();
            $table->foreignId('process_step_id')->nullable()->constrained();
            $table->foreignId('equipment_id')->nullable()->constrained('equipment');
            $table->foreignId('asset_id')->nullable()->constrained();
            $table->foreignId('person_id')->constrained('people');
            $table->string('status')->default('dispatched')->index();
            $table->json('dispatch_payload')->nullable();
            $table->timestamp('dispatched_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_assignments');
        Schema::dropIfExists('person_qualifications');
        Schema::dropIfExists('people');
    }
};
