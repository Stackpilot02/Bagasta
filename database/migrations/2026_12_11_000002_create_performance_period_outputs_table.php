<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('performance_period_outputs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('performance_period_id')->constrained()->cascadeOnDelete();
            $table->foreignId('performance_output_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pic_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->date('follow_up_deadline')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->unique(
                ['performance_period_id', 'performance_output_id'],
                'perf_period_outputs_unique',
            );
            $table->index(['performance_period_id', 'sort_order'], 'perf_period_outputs_sort_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('performance_period_outputs');
    }
};
