<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('phone')->nullable()->change();
            $table->text('totp_secret')->nullable();
            $table->unsignedBigInteger('totp_step')->nullable();
        });
        Schema::table('tickets', fn (Blueprint $table) => $table->text('guest_name')->nullable()->change());

        DB::transaction(function () {
            foreach (['users' => 'phone', 'tickets' => 'guest_name'] as $table => $column) {
                DB::table($table)->select('id', $column)->whereNotNull($column)->chunkById(200, function ($rows) use ($table, $column) {
                    foreach ($rows as $row) {
                        DB::table($table)->where('id', $row->id)->update([$column => Crypt::encryptString($row->$column)]);
                    }
                });
            }
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Restaure o backup prévio para reverter esta migração.');
    }
};
