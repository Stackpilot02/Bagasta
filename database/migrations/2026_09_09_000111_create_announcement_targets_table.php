<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcement_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('announcement_id')->constrained();
            $table->string('target_type', 30);
            $table->bigInteger('team_id')->nullable();
            $table->bigInteger('user_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcement_targets');
    }
};
