<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('operations_tables', function (Blueprint $table) {
            Schema::table('hierarchy_scopes', function (Blueprint $table) {
                $table->string('timezone')->nullable();
                $table->boolean('is_active')->default(true);
            });

            Schema::table('job_roles', function (Blueprint $table) {
                $table->foreignId('operations_role_id')->nullable()->constrained(config('permission.table_names.roles'))->nullOnDelete();
                $table->foreignId('hierarchy_scope_id')->nullable()->constrained()->nullOnDelete();
            });

            Schema::table('asset_models', function (Blueprint $table) {
                $table->string('model_number')->nullable();
                $table->string('category')->nullable();
                $table->json('specs')->nullable();
            });

            Schema::table('assets', function (Blueprint $table) {
                $table->foreignId('hierarchy_scope_id')->nullable()->constrained()->nullOnDelete();
                $table->date('commissioned_at')->nullable();
            });

            Schema::table('materials', function (Blueprint $table) {
                $table->boolean('lot_tracked')->default(false);
                $table->unsignedInteger('shelf_life_days')->nullable();
            });

            Schema::table('products', function (Blueprint $table) {
                $table->string('package_type')->nullable();
                $table->unsignedInteger('standard_batch_size')->nullable();
                $table->boolean('is_active')->default(true);
            });

            Schema::table('bom_items', function (Blueprint $table) {
                $table->string('uom')->nullable();
                $table->decimal('scrap_factor_pct', 8, 4)->nullable();
            });

            Schema::table('work_instructions', function (Blueprint $table) {
                $table->date('effective_date')->nullable();
            });

            Schema::table('work_instruction_scopes', function (Blueprint $table) {
                $table->boolean('is_mandatory')->default(false);
            });

            Schema::table('process_steps', function (Blueprint $table) {
                $table->foreignId('process_segment_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('work_instruction_id')->nullable()->constrained()->nullOnDelete();
            });

            Schema::table('people', function (Blueprint $table) {
                $table->string('email')->nullable();
                $table->foreignId('job_role_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('hierarchy_scope_id')->nullable()->constrained()->nullOnDelete();
                $table->boolean('is_active')->default(true);
            });

            Schema::table('work_orders', function (Blueprint $table) {
                $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('process_id')->nullable()->constrained()->nullOnDelete();
                $table->unsignedInteger('target_quantity')->nullable();
                $table->unsignedInteger('completed_quantity')->nullable();
                $table->timestamp('scheduled_start')->nullable();
                $table->timestamp('scheduled_end')->nullable();
            });

            Schema::table('task_assignments', function (Blueprint $table) {
                $table->foreignId('work_order_id')->nullable()->constrained()->nullOnDelete();
                $table->string('work_category')->nullable();
                $table->timestamp('assigned_at')->nullable();
            });

            Schema::table('person_qualifications', function (Blueprint $table) {
                $table->string('qualification_code')->nullable();
                $table->timestamp('certified_at')->nullable();
            });
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('operations_tables', function (Blueprint $table) {
            Schema::table('person_qualifications', function (Blueprint $table) {
                $table->dropColumn(['qualification_code', 'certified_at']);
            });
            Schema::table('task_assignments', function (Blueprint $table) {
                $table->dropConstrainedForeignId('work_order_id');
                $table->dropColumn(['work_category', 'assigned_at']);
            });
            Schema::table('work_orders', function (Blueprint $table) {
                $table->dropConstrainedForeignId('product_id');
                $table->dropConstrainedForeignId('process_id');
                $table->dropColumn(['target_quantity', 'completed_quantity', 'scheduled_start', 'scheduled_end']);
            });
            Schema::table('people', function (Blueprint $table) {
                $table->dropConstrainedForeignId('job_role_id');
                $table->dropConstrainedForeignId('hierarchy_scope_id');
                $table->dropColumn(['email', 'is_active']);
            });
            Schema::table('process_steps', function (Blueprint $table) {
                $table->dropConstrainedForeignId('process_segment_id');
                $table->dropConstrainedForeignId('work_instruction_id');
            });
            Schema::table('work_instruction_scopes', fn (Blueprint $table) => $table->dropColumn('is_mandatory'));
            Schema::table('work_instructions', fn (Blueprint $table) => $table->dropColumn('effective_date'));
            Schema::table('bom_items', fn (Blueprint $table) => $table->dropColumn(['uom', 'scrap_factor_pct']));
            Schema::table('products', fn (Blueprint $table) => $table->dropColumn(['package_type', 'standard_batch_size', 'is_active']));
            Schema::table('materials', fn (Blueprint $table) => $table->dropColumn(['lot_tracked', 'shelf_life_days']));
            Schema::table('assets', function (Blueprint $table) {
                $table->dropConstrainedForeignId('hierarchy_scope_id');
                $table->dropColumn('commissioned_at');
            });
            Schema::table('asset_models', fn (Blueprint $table) => $table->dropColumn(['model_number', 'category', 'specs']));
            Schema::table('job_roles', function (Blueprint $table) {
                $table->dropConstrainedForeignId('operations_role_id');
                $table->dropConstrainedForeignId('hierarchy_scope_id');
            });
            Schema::table('hierarchy_scopes', fn (Blueprint $table) => $table->dropColumn(['timezone', 'is_active']));
        });
    }
};
