<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('files', function (Blueprint $table) {
            $table->string('source_module', 50)->nullable()->after('size_bytes')->index();
            $table->string('source_label', 255)->nullable()->after('source_module');
            $table->string('visibility', 20)->default('internal')->after('source_label')->index();
            $table->string('external_url', 500)->nullable()->after('visibility');
        });
    }

    public function down(): void
    {
        Schema::table('files', function (Blueprint $table) {
            $table->dropIndex(['source_module']);
            $table->dropIndex(['visibility']);
            $table->dropColumn(['source_module', 'source_label', 'visibility', 'external_url']);
        });
    }
};
