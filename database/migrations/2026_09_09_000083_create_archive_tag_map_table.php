<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('archive_tag_map', function (Blueprint $table) {
            $table->foreignId('archive_id')->constrained();
            $table->foreignId('archive_tag_id')->constrained();

            $table->unique(['archive_id', 'archive_tag_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('archive_tag_map');
    }
};
