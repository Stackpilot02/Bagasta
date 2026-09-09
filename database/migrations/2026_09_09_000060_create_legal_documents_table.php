<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('legal_documents', function (Blueprint $table) {
            $table->id();
            $table->string('category', 50);
            $table->string('number', 100)->nullable();
            $table->string('title', 255);
            $table->date('issued_date')->nullable();
            $table->date('effective_date')->nullable();
            $table->string('version', 30)->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('file_id')->constrained();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('legal_documents');
    }
};
