<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('generated_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_template_id')->constrained();
            $table->foreignId('generated_by')->constrained('users');
            $table->string('related_type', 100)->nullable();
            $table->bigInteger('related_id')->nullable();
            $table->foreignId('output_file_id')->constrained('files');
            $table->timestamp('generated_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('generated_documents');
    }
};
