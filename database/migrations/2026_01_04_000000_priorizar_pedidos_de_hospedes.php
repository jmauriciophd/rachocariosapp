<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            DB::table('tickets')
                ->where('origin', 'hospede')
                ->where(fn ($query) => $query->where('priority', '!=', 'alta')->orWhereNull('priority'))
                ->update(['priority' => 'alta']);

            DB::table('request_types')
                ->whereNotNull('guest_priority')
                ->where('guest_priority', '!=', 'alta')
                ->update(['guest_priority' => 'alta']);
        });
    }

    public function down(): void
    {
        // Prioridades anteriores não podem ser recuperadas sem uma cópia do banco.
    }
};
