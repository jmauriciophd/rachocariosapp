<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assistant_turns', function (Blueprint $table): void {
            $table->index(['ticket_id', 'tool', 'outcome'], 'assistant_ticket_opening_index');
        });
        Schema::table('ticket_events', function (Blueprint $table): void {
            $table->index(['ticket_id', 'action', 'offline_device'], 'ticket_offline_opening_index');
        });
    }

    public function down(): void
    {
        Schema::table('assistant_turns', fn (Blueprint $table) => $table->dropIndex('assistant_ticket_opening_index'));
        Schema::table('ticket_events', fn (Blueprint $table) => $table->dropIndex('ticket_offline_opening_index'));
    }
};
