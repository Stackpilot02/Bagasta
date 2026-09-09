<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->string('asset_code', 100);
            $table->string('nup', 50);
            $table->string('name', 255);
            $table->string('brand', 100)->nullable();
            $table->string('type_model', 150)->nullable();
            $table->smallInteger('acquisition_year')->nullable();
            $table->decimal('acquisition_value', 18, 2)->nullable();
            $table->foreignId('room_id')->nullable()->constrained();
            $table->foreignId('responsible_employee_id')->nullable()->constrained('employees');
            $table->string('condition', 30);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['asset_code', 'nup']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assets');
    }
};
