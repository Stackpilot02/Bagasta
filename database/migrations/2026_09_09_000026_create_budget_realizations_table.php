<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budget_realizations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('budget_year_id')->constrained();
            $table->foreignId('budget_activity_id')->constrained();
            $table->foreignId('budget_account_id')->nullable()->constrained();
            $table->date('realization_date');
            $table->decimal('amount', 18, 2);
            $table->string('source', 100)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();

            $table->index('realization_date');
            $table->index('budget_activity_id');
            $table->index('budget_account_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_realizations');
    }
};
