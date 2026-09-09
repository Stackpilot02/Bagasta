<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('performance_entry_pics', function (Blueprint $table) {
            $table->foreignId('performance_entry_id')->constrained()->onDelete('cascade');
            $table->foreignId('employee_id')->constrained();
            $table->timestamp('created_at')->nullable();

            $table->primary(['performance_entry_id', 'employee_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('performance_entry_pics');
    }
};
