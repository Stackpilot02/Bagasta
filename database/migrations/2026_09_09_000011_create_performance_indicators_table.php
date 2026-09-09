<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('performance_indicators', function (Blueprint $table) {
            $table->id();
            $table->foreignId('strategic_target_id')->constrained();
            $table->smallInteger('year');
            $table->string('code', 50);
            $table->text('name');
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['year', 'strategic_target_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('performance_indicators');
    }
};
