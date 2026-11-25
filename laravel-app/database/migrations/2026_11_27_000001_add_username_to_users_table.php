<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Users sign in with a username instead of an e-mail address; e-mail becomes optional.
     * Existing accounts get a username from the part of their e-mail before "@"
     * (e.g. sok@example.com -> sok; a number is added when two would collide).
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 50)->nullable()->after('name');
        });

        $taken = [];
        foreach (DB::table('users')->orderBy('id')->get(['id', 'email']) as $user) {
            $base = Str::lower(preg_replace('/[^A-Za-z0-9._-]/', '', Str::before((string) $user->email, '@'))) ?: 'user';
            $base = Str::limit($base, 40, '');
            $username = $base;
            for ($i = 2; in_array($username, $taken, true); $i++) {
                $username = $base . $i;
            }
            $taken[] = $username;
            DB::table('users')->where('id', $user->id)->update(['username' => $username]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 50)->nullable(false)->change();
            $table->unique('username');
            $table->string('email')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Accounts without an e-mail get a placeholder so the old NOT NULL column can come back
        foreach (DB::table('users')->whereNull('email')->get(['id', 'username']) as $user) {
            DB::table('users')->where('id', $user->id)->update(['email' => "{$user->username}@localhost"]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
            $table->string('email')->nullable(false)->change();
        });
    }
};
