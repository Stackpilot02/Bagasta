<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('entity_links', function (Blueprint $table) {
            $table->id();
            $table->string('source_type', 100);
            $table->bigInteger('source_id');
            $table->string('target_type', 100);
            $table->bigInteger('target_id');
            $table->string('relation_type', 50);
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entity_links');
    }
};
