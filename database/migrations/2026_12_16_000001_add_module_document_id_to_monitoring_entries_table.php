<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('monitoring_entries', function (Blueprint $table) {
            $table->foreignId('module_document_id')
                ->nullable()
                ->after('monitoring_submission_id')
                ->constrained('module_documents')
                ->cascadeOnDelete();
            $table->unique(['module_document_id', 'monitoring_item_id'], 'monitoring_entries_document_item_unique');
        });
    }

    public function down(): void
    {
        Schema::table('monitoring_entries', function (Blueprint $table) {
            $table->dropUnique('monitoring_entries_document_item_unique');
            $table->dropConstrainedForeignId('module_document_id');
        });
    }
};
