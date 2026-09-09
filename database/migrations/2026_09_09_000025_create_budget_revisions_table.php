<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budget_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('budget_year_id')->constrained();
            $table->integer('revision_number');
            $table->date('revision_date');
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->decimal('amount_before', 18, 2);
            $table->decimal('amount_change', 18, 2);
            $table->decimal('amount_after', 18, 2);
            $table->foreignId('document_file_id')->nullable()->constrained('files');
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();

            $table->unique(['budget_year_id', 'revision_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_revisions');
    }
};
