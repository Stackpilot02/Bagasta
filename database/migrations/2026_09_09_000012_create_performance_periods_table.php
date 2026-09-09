<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('performance_periods', function (Blueprint $table) {
            $table->id();
            $table->smallInteger('year');
            $table->smallInteger('quarter');
            $table->foreignId('team_leader_id')->constrained('employees');
            $table->foreignId('team_id')->nullable()->constrained();
            $table->timestamps();

            $table->unique(['year', 'quarter', 'team_leader_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('performance_periods');
    }
};
