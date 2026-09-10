<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sk_letters', function (Blueprint $table) {
            $table->id();
            $table->string('letter_number', 150);
            $table->date('letter_date');
            $table->string('recipient', 255)->nullable();
            $table->text('subject');
            $table->foreignId('file_id')->nullable()->constrained('files');
            $table->timestamps();
        });

        Schema::create('bast_letters', function (Blueprint $table) {
            $table->id();
            $table->string('letter_number', 150);
            $table->date('letter_date');
            $table->string('bast_type', 100);
            $table->text('subject');
            $table->foreignId('file_id')->nullable()->constrained('files');
            $table->timestamps();
        });

        Schema::create('spd_letters', function (Blueprint $table) {
            $table->id();
            $table->string('letter_number', 150);
            $table->date('letter_date');
            $table->string('recipient', 255);
            $table->date('departure_date')->nullable();
            $table->date('return_date')->nullable();
            $table->text('subject');
            $table->foreignId('file_id')->nullable()->constrained('files');
            $table->timestamps();
        });

        Schema::create('duty_letters', function (Blueprint $table) {
            $table->id();
            $table->string('letter_number', 150);
            $table->date('letter_date');
            $table->string('employee_name', 255);
            $table->text('subject');
            $table->foreignId('file_id')->nullable()->constrained('files');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('duty_letters');
        Schema::dropIfExists('spd_letters');
        Schema::dropIfExists('bast_letters');
        Schema::dropIfExists('sk_letters');
    }
};
