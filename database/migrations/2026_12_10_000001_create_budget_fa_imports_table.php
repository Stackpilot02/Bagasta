<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budget_fa_imports', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year');
            $table->string('period_label', 100);
            $table->date('period_date')->nullable();
            $table->unsignedSmallInteger('version')->default(1);
            $table->string('status', 20)->default('draft');
            $table->foreignId('source_file_id')->nullable()->constrained('files')->nullOnDelete();
            $table->decimal('total_pagu', 18, 2)->default(0);
            $table->decimal('total_lock', 18, 2)->default(0);
            $table->decimal('total_realisasi_lalu', 18, 2)->default(0);
            $table->decimal('total_realisasi_ini', 18, 2)->default(0);
            $table->decimal('total_realisasi', 18, 2)->default(0);
            $table->decimal('total_persentase', 5, 2)->default(0);
            $table->decimal('total_sisa', 18, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['year', 'status']);
            $table->index(['period_date', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_fa_imports');
    }
};
