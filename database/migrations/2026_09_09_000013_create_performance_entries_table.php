<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('performance_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('performance_period_id')->constrained()->onDelete('cascade');
            $table->foreignId('strategic_target_id')->constrained();
            $table->foreignId('performance_indicator_id')->constrained();
            $table->text('activity_text');
            $table->text('obstacle_text')->nullable();
            $table->text('solution_text')->nullable();
            $table->text('follow_up_plan')->nullable();
            $table->date('follow_up_deadline')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index('performance_period_id');
            $table->index('strategic_target_id');
            $table->index('performance_indicator_id');
            $table->index('follow_up_deadline');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('performance_entries');
    }
};
