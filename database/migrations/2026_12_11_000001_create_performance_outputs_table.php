<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('performance_outputs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('performance_indicator_id')->constrained()->cascadeOnDelete();
            $table->string('code', 50);
            $table->text('name');
            $table->text('description')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['performance_indicator_id', 'code']);
            $table->index(['performance_indicator_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('performance_outputs');
    }
};
