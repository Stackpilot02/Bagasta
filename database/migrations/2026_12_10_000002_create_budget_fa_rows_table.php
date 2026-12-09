<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budget_fa_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('budget_fa_import_id')->constrained('budget_fa_imports')->cascadeOnDelete();
            $table->string('code', 50);
            $table->text('label');
            $table->string('level', 20);
            $table->decimal('pagu_revisi', 18, 2)->default(0);
            $table->decimal('lock_pagu', 18, 2)->default(0);
            $table->decimal('realisasi_periode_lalu', 18, 2)->default(0);
            $table->decimal('realisasi_periode_ini', 18, 2)->default(0);
            $table->decimal('realisasi_kumulatif', 18, 2)->default(0);
            $table->decimal('persentase', 5, 2)->default(0);
            $table->decimal('sisa', 18, 2)->default(0);
            $table->boolean('is_included')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['budget_fa_import_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_fa_rows');
    }
};
