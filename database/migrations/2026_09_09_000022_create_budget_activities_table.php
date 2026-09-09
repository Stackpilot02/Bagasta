<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budget_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('budget_program_id')->constrained();
            $table->string('code', 50);
            $table->text('name');
            $table->boolean('is_active')->default(true);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_activities');
    }
};
