<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('nip', 30)->unique();
            $table->string('old_nip', 30)->nullable();
            $table->string('name', 200);
            $table->foreignId('team_id')->nullable()->constrained();
            $table->foreignId('position_id')->nullable()->constrained();
            $table->foreignId('rank_id')->nullable()->constrained();
            $table->foreignId('grade_id')->nullable()->constrained();
            $table->string('email', 255)->nullable();
            $table->string('phone', 50)->nullable();
            $table->date('birth_date')->nullable();
            $table->date('cpns_start_date')->nullable();
            $table->date('pns_start_date')->nullable();
            $table->date('rank_start_date')->nullable();
            $table->date('next_salary_review_date')->nullable();
            $table->date('retirement_date')->nullable();
            $table->string('employment_status', 50);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('team_id');
            $table->index('position_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
