<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('files', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('original_name', 255);
            $table->string('storage_disk', 50);
            $table->text('storage_path');
            $table->string('mime_type', 150);
            $table->string('extension', 20)->nullable();
            $table->bigInteger('size_bytes');
            $table->string('checksum', 128)->nullable();
            $table->foreignId('uploaded_by')->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('files');
    }
};
