<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('simpeg_imports', function (Blueprint $table) {
            $table->id();
            $table->string('batch_id', 36)->unique();
            $table->string('source', 32);
            $table->string('status', 32);
            $table->unsignedInteger('total_records')->default(0);
            $table->unsignedInteger('updated_records')->default(0);
            $table->unsignedInteger('issue_records')->default(0);
            $table->timestamp('started_at');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('simpeg_imports');
    }
};
