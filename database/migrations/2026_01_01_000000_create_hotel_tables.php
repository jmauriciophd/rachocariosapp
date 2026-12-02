<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role', 20);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('assignee_id')->nullable()->constrained('users');
            $table->string('area', 20);
            $table->string('location', 100);
            $table->string('category', 30);
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->string('priority', 10);
            $table->string('occupancy', 10);
            $table->boolean('important')->default(false);
            $table->string('status', 20)->default('aguardando')->index();
            $table->dateTime('due_at')->nullable();
            $table->dateTime('claimed_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->timestamps();
            $table->index('created_at');
        });

        Schema::create('ticket_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->string('action', 60);
            $table->text('note')->nullable();
            $table->unsignedInteger('minutes')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_events');
        Schema::dropIfExists('tickets');
        Schema::dropIfExists('users');
    }
};
