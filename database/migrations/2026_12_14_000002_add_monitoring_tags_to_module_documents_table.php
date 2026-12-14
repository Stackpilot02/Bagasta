<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('module_documents', function (Blueprint $table) {
            $table->foreignId('employee_id')->nullable()->after('created_by')->constrained('employees')->nullOnDelete();
            $table->smallInteger('period_year')->nullable()->after('employee_id');
            $table->unsignedTinyInteger('period_month')->nullable()->after('period_year');
            $table->index(['employee_id', 'period_year', 'period_month'], 'module_documents_monitoring_index');
        });
    }

    public function down(): void
    {
        Schema::table('module_documents', function (Blueprint $table) {
            $table->dropIndex('module_documents_monitoring_index');
            $table->dropConstrainedForeignId('employee_id');
            $table->dropColumn(['period_year', 'period_month']);
        });
    }
};
