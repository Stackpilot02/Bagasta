<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monitoring_items', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('slug', 150)->unique();
            $table->string('description', 500)->nullable();
            $table->string('type', 20);
            $table->string('period_type', 20);
            $table->decimal('target_value', 8, 2)->default(1);
            $table->string('unit_label', 30)->nullable();
            $table->string('source_module_key', 50)->nullable();
            $table->foreignId('source_folder_id')->nullable()->constrained('module_folders')->nullOnDelete();
            $table->string('icon', 50)->default('o-clipboard-document-check');
            $table->string('accent', 20)->default('bps-blue');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['is_active', 'sort_order']);
        });

        Schema::create('monitoring_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('monitoring_item_id')->constrained('monitoring_items')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->smallInteger('period_year');
            $table->unsignedTinyInteger('period_month')->nullable();
            $table->string('title', 255);
            $table->date('activity_date')->nullable();
            $table->decimal('value', 8, 2);
            $table->foreignId('file_id')->nullable()->constrained('files')->nullOnDelete();
            $table->string('status', 20)->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_note', 500)->nullable();
            $table->timestamps();
            $table->index(['monitoring_item_id', 'employee_id', 'status'], 'monitoring_submissions_status_index');
        });

        Schema::create('monitoring_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('monitoring_item_id')->constrained('monitoring_items')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->smallInteger('period_year');
            $table->unsignedTinyInteger('period_month')->nullable();
            $table->string('title', 255);
            $table->decimal('value', 8, 2);
            $table->string('source', 20)->default('manual');
            $table->foreignId('monitoring_submission_id')->nullable()->constrained('monitoring_submissions')->nullOnDelete();
            $table->string('note', 500)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['monitoring_item_id', 'period_year', 'period_month'], 'monitoring_entries_period_index');
            $table->index('employee_id');
        });

        Schema::create('monitoring_overrides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('monitoring_item_id')->constrained('monitoring_items')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->smallInteger('period_year');
            $table->unsignedTinyInteger('period_month')->nullable();
            $table->string('status', 20);
            $table->string('note', 500)->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['monitoring_item_id', 'employee_id', 'period_year', 'period_month'], 'monitoring_overrides_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monitoring_overrides');
        Schema::dropIfExists('monitoring_entries');
        Schema::dropIfExists('monitoring_submissions');
        Schema::dropIfExists('monitoring_items');
    }
};
