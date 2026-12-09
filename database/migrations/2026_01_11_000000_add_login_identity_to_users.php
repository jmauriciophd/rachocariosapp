<?php

use App\Services\LoginIdentity;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $master = mb_strtolower(trim((string) config('hotel.master_email')));
        $pending = [];
        $counts = [];
        $used = [];
        // Never choose an account automatically if multiple records carry the same phone.
        foreach (DB::table('users')->select('id', 'name', 'email', 'phone')->lazyById(500) as $user) {
            if ($master !== '' && $master === mb_strtolower(trim($user->email))) {
                continue;
            }
            $phone = $user->phone === null ? null : Crypt::decryptString($user->phone);
            $digits = $phone === null ? null : LoginIdentity::phone($phone);
            $key = $digits === null ? null : LoginIdentity::phoneKey($digits);
            if ($key !== null) {
                $counts[$key] = ($counts[$key] ?? 0) + 1;
            }

            $base = LoginIdentity::nickname($user->name);
            $nickname = $base;
            $suffix = 0;
            while (isset($used[$nickname])) {
                $nickname = $base.'.'.$user->id.($suffix ? '.'.$suffix : '');
                $suffix++;
            }
            $used[$nickname] = true;
            $pending[$user->id] = [$nickname, $key];
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('nickname', 96)->nullable()->unique();
            $table->char('phone_login_key', 64)->nullable()->unique();
        });

        DB::transaction(function () use ($pending, $counts) {
            foreach ($pending as $id => [$nickname, $key]) {
                DB::table('users')->where('id', $id)->update([
                    'nickname' => $nickname,
                    'phone_login_key' => $key !== null && $counts[$key] === 1 ? $key : null,
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['nickname']);
            $table->dropUnique(['phone_login_key']);
            $table->dropColumn(['nickname', 'phone_login_key']);
        });
    }
};
