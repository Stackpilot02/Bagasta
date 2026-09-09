<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('performance_evidences', function (Blueprint $table) {
            $table->foreignId('file_id')->nullable()->change();
            $table->text('external_url')->nullable()->after('file_id');
        });
    }

    public function down(): void
    {
        Schema::table('performance_evidences', function (Blueprint $table) {
            $table->dropColumn('external_url');
        });
    }
};
