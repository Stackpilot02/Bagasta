<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('performance_output_entry_evidences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('performance_output_entry_id')
                ->constrained(indexName: 'perf_output_evidences_entry_foreign')
                ->cascadeOnDelete();
            $table->foreignId('file_id')->nullable()->constrained()->nullOnDelete();
            $table->text('external_url')->nullable();
            $table->string('title', 255)->nullable();
            $table->text('description')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index(['performance_output_entry_id', 'sort_order'], 'perf_output_entry_evidences_order_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('performance_output_entry_evidences');
    }
};
