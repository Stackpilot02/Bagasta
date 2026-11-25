<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('module_folders', function (Blueprint $table) {
            $table->id();
            $table->string('module_key', 50);
            $table->foreignId('parent_id')->nullable()->constrained('module_folders')->cascadeOnDelete();
            $table->string('name', 255);
            $table->string('description', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['module_key', 'parent_id']);
        });

        Schema::create('module_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('module_folder_id')->constrained('module_folders')->cascadeOnDelete();
            $table->string('title', 255);
            $table->string('description', 1000)->nullable();
            $table->foreignId('file_id')->nullable()->constrained('files')->nullOnDelete();
            $table->string('external_url', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('module_folder_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('module_documents');
        Schema::dropIfExists('module_folders');
    }
};
