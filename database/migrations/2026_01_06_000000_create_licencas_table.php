<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('licencas', function (Blueprint $table) {
            $table->id();
            $table->text('codigo')->nullable();
            $table->date('data_ativacao')->nullable();
            $table->date('data_expiracao')->nullable();
            $table->boolean('ativa')->default(false);
            $table->timestamps();
        });
        DB::table('licencas')->insert(['id' => 1, 'ativa' => false]);
    }

    public function down(): void
    {
        Schema::dropIfExists('licencas');
    }
};
