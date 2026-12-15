<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('access_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 100)->unique();
            $table->string('base_role', 20);
            $table->json('permissions');
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('access_profile_key', 40)->nullable();
        });

        foreach (User::ROLES as $code => $label) {
            DB::table('access_profiles')->insert([
                'code' => $code, 'name' => $label, 'base_role' => $code,
                'permissions' => json_encode(User::defaultPermissions($code)),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('access_profile_key'));
        Schema::dropIfExists('access_profiles');
    }
};
