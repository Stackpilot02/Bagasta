<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budget_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('budget_year_id')->constrained();
            $table->foreignId('budget_activity_id')->constrained();
            $table->foreignId('budget_account_id')->nullable()->constrained();
            $table->decimal('amount', 18, 2);
            $table->date('effective_date');
            $table->bigInteger('source_revision_id')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_allocations');
    }
};
