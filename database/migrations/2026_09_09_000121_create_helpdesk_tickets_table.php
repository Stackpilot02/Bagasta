<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('helpdesk_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_number', 50)->unique();
            $table->foreignId('category_id')->constrained('helpdesk_categories');
            $table->foreignId('requester_id')->constrained('employees');
            $table->foreignId('assigned_to_id')->nullable()->constrained('employees');
            $table->string('title', 255);
            $table->text('description');
            $table->string('status', 30);
            $table->timestamps();
            $table->timestamp('resolved_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('helpdesk_tickets');
    }
};
