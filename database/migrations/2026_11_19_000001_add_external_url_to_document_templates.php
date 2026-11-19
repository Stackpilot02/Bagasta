<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('document_templates', function (Blueprint $table) {
            $table->foreignId('template_file_id')->nullable()->change();
            $table->string('external_url', 500)->nullable()->after('template_file_id');
        });
    }

    public function down(): void
    {
        Schema::table('document_templates', function (Blueprint $table) {
            $table->dropColumn('external_url');
            $table->foreignId('template_file_id')->nullable(false)->change();
        });
    }
};
