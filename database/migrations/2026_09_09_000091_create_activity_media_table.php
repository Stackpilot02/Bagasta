<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_documentation_id')->constrained();
            $table->foreignId('file_id')->constrained();
            $table->string('media_type', 30);
            $table->text('caption')->nullable();
            $table->timestamp('captured_at')->nullable();
            $table->integer('sort_order')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_media');
    }
};
