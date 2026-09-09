<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('performance_evidences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('performance_entry_id')->constrained()->onDelete('cascade');
            $table->foreignId('file_id')->constrained();
            $table->string('title', 255)->nullable();
            $table->text('description')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('performance_evidences');
    }
};
