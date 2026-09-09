<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained();
            $table->string('event_type', 50);
            $table->bigInteger('from_room_id')->nullable();
            $table->bigInteger('to_room_id')->nullable();
            $table->bigInteger('from_employee_id')->nullable();
            $table->bigInteger('to_employee_id')->nullable();
            $table->string('condition_before', 30)->nullable();
            $table->string('condition_after', 30)->nullable();
            $table->text('notes')->nullable();
            $table->date('event_date');
            $table->foreignId('created_by')->constrained('users');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_histories');
    }
};
