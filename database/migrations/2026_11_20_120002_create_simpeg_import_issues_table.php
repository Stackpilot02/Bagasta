<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('simpeg_import_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('simpeg_import_id')->constrained()->cascadeOnDelete();
            $table->string('nip', 30)->nullable()->index();
            $table->string('field', 64);
            $table->text('reason');
            $table->string('received_value', 255)->nullable();
            $table->timestamps();

            $table->index(['simpeg_import_id', 'field']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('simpeg_import_issues');
    }
};
