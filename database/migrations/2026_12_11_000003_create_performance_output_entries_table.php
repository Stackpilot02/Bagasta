<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('performance_output_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('performance_period_output_id')->constrained()->cascadeOnDelete();
            $table->string('type', 40);
            $table->text('content');
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index(['performance_period_output_id', 'type', 'sort_order'], 'perf_output_entries_type_order_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('performance_output_entries');
    }
};
