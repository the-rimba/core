<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hierarchy_scopes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('hierarchy_scopes')->nullOnDelete();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('level');
            $table->timestamps();
        });

        Schema::create('job_roles', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('tier')->index();
            $table->string('domain')->index();
            $table->string('anchor_type')->index();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('specifications', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->json('parameters')->nullable();
            $table->timestamps();
        });

        Schema::table('equipment', function (Blueprint $table) {
            $table->foreignId('hierarchy_scope_id')->nullable()->constrained('hierarchy_scopes')->nullOnDelete();
            $table->string('status')->default('operational');
        });

        Schema::table('person_qualifications', function (Blueprint $table) {
            $table->foreignId('job_role_id')->nullable()->constrained('job_roles')->nullOnDelete();
            $table->foreignId('hierarchy_scope_id')->nullable()->constrained('hierarchy_scopes')->nullOnDelete();
        });

        Schema::create('process_segments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hierarchy_scope_id')->nullable()->constrained('hierarchy_scopes')->nullOnDelete();
            $table->foreignId('work_instruction_id')->nullable()->constrained('work_instructions')->nullOnDelete();
            $table->string('code')->unique();
            $table->string('name');
            $table->unsignedInteger('sequence')->default(10);
            $table->unsignedInteger('standard_duration_seconds')->nullable();
            $table->timestamps();
        });

        Schema::create('work_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hierarchy_scope_id')->constrained('hierarchy_scopes')->cascadeOnDelete();
            $table->foreignId('equipment_id')->nullable()->constrained('equipment')->nullOnDelete();
            $table->foreignId('process_segment_id')->nullable()->constrained('process_segments')->nullOnDelete();
            $table->string('order_number')->unique();
            $table->string('status')->default('planned');
            $table->timestamps();
        });

        $tableNames = config('permission.table_names');

        Schema::table($tableNames['roles'], function (Blueprint $table) {
            $table->string('tier')->nullable()->index();
            $table->string('domain')->nullable()->index();
            $table->string('anchor_type')->nullable();
            $table->string('display_name')->nullable();
        });

        Schema::table($tableNames['permissions'], function (Blueprint $table) {
            $table->string('verb')->nullable()->index();
            $table->string('resource')->nullable()->index();
        });
    }

    public function down(): void
    {
        $tableNames = config('permission.table_names');

        Schema::table($tableNames['permissions'], function (Blueprint $table) {
            $table->dropIndex(['verb']);
            $table->dropIndex(['resource']);
            $table->dropColumn(['verb', 'resource']);
        });

        Schema::table($tableNames['roles'], function (Blueprint $table) {
            $table->dropIndex(['tier']);
            $table->dropIndex(['domain']);
            $table->dropColumn(['tier', 'domain', 'anchor_type', 'display_name']);
        });

        Schema::dropIfExists('work_orders');
        Schema::dropIfExists('process_segments');

        Schema::table('person_qualifications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('job_role_id');
            $table->dropConstrainedForeignId('hierarchy_scope_id');
        });

        Schema::table('equipment', function (Blueprint $table) {
            $table->dropConstrainedForeignId('hierarchy_scope_id');
            $table->dropColumn('status');
        });

        Schema::dropIfExists('specifications');
        Schema::dropIfExists('job_roles');
        Schema::dropIfExists('hierarchy_scopes');
    }
};
