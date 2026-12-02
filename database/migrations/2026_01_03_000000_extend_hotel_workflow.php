<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sectors', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('notification_topic', 100)->nullable();
            $table->timestamps();
        });
        Schema::create('request_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sector_id')->constrained();
            $table->string('name', 100)->unique();
            $table->string('guest_priority', 10)->nullable();
            $table->timestamps();
        });
        $now = now();
        $maintenance = DB::table('sectors')->insertGetId(['name' => 'Manutenção', 'created_at' => $now, 'updated_at' => $now]);
        $housekeeping = DB::table('sectors')->insertGetId(['name' => 'Governança', 'created_at' => $now, 'updated_at' => $now]);
        foreach ([
            ['Manutenção', $maintenance, 'alta'],
            ['Arrumação', $housekeeping, 'media'],
            ['Toalhas', $housekeeping, 'media'],
            ['Roupa de cama', $housekeeping, 'media'],
            ['Outro serviço', $maintenance, null],
        ] as [$name, $sectorId, $priority]) {
            DB::table('request_types')->insert([
                'sector_id' => $sectorId, 'name' => $name, 'guest_priority' => $priority,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('sector_id')->nullable()->constrained();
        });
        DB::table('users')->where('role', 'tecnico')->update(['sector_id' => $maintenance]);
        Schema::table('tickets', fn (Blueprint $table) => $table->dropForeign(['user_id']));
        Schema::table('tickets', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->foreign('user_id')->references('id')->on('users');
            $table->foreignId('sector_id')->nullable()->constrained();
            $table->foreignId('request_type_id')->nullable()->constrained();
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->foreignId('duplicate_of_id')->nullable()->constrained('tickets');
            $table->string('origin', 15)->default('funcionario');
            $table->string('guest_name', 100)->nullable();
            $table->string('photo_path')->nullable();
            $table->uuid('submission_key')->nullable()->unique();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('resolved_at')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->dateTime('alerted_at')->nullable();
        });
        DB::table('tickets')->update(['sector_id' => $maintenance, 'alerted_at' => $now]);
        DB::table('tickets')->where('status', 'andamento')->update(['started_at' => DB::raw('claimed_at')]);
        Schema::table('ticket_events', fn (Blueprint $table) => $table->dropForeign(['user_id']));
        Schema::table('ticket_events', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->foreign('user_id')->references('id')->on('users');
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Restaure a cópia de segurança anterior para reverter o MVP.');
    }
};
