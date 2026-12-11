<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('processes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('work_category')->index();
            $table->string('version')->default('1.0');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('process_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('process_id')->constrained()->cascadeOnDelete();
            $table->foreignId('equipment_id')->nullable()->constrained('equipment')->nullOnDelete();
            $table->unsignedInteger('sequence');
            $table->string('name');
            $table->unsignedInteger('standard_minutes')->default(10);
            $table->timestamps();
        });

        Schema::create('bom_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('process_id')->constrained()->cascadeOnDelete();
            $table->foreignId('material_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 10, 4);
            $table->timestamps();
        });

        Schema::create('work_instructions', function (Blueprint $table) {
            $table->id();
            $table->string('doc_number')->unique();
            $table->string('title');
            $table->string('revision')->default('1.0');
            $table->string('status')->default('approved')->index();
            $table->text('summary')->nullable();
            $table->timestamps();
        });

        Schema::create('work_instruction_scopes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_instruction_id')->constrained()->cascadeOnDelete();
            $table->string('role_type')->index();
            $table->string('work_category')->index();
            $table->morphs('scopable');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_instruction_scopes');
        Schema::dropIfExists('work_instructions');
        Schema::dropIfExists('bom_items');
        Schema::dropIfExists('process_steps');
        Schema::dropIfExists('processes');
    }
};
