<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'username')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('username')->nullable()->unique();
            });

            foreach (DB::table('users')->whereNull('username')->get(['id', 'email']) as $user) {
                $username = Str::slug(Str::before($user->email, '@'), '');
                $username = $username !== '' ? $username : 'user'.$user->id;
                $baseUsername = $username;
                $suffix = 1;

                while (DB::table('users')->where('username', $username)->exists()) {
                    $username = $baseUsername.$suffix++;
                }

                DB::table('users')->where('id', $user->id)->update(['username' => $username]);
            }

            Schema::table('users', function (Blueprint $table) {
                $table->string('username')->nullable(false)->change();
            });
        }

        if (! Schema::hasColumn('roles', 'slug')) {
            Schema::table('roles', function (Blueprint $table) {
                $table->string('slug')->nullable();
            });

            $roleNameColumn = Schema::hasColumn('roles', 'role_name') ? 'role_name' : 'name';

            foreach (DB::table('roles')->whereNull('slug')->get(['id', $roleNameColumn]) as $role) {
                $slug = Str::slug($role->{$roleNameColumn} ?? 'role');
                $slug = $slug !== '' ? $slug : 'role';
                $baseSlug = $slug;
                $suffix = 1;

                while (DB::table('roles')->where('slug', $slug)->exists()) {
                    $slug = $baseSlug.'-'.$suffix++;
                }

                DB::table('roles')->where('id', $role->id)->update(['slug' => $slug]);
            }

            Schema::table('roles', function (Blueprint $table) {
                $table->unique('slug');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('roles', 'slug')
            && Schema::hasColumn('roles', 'role_name')
            && ! Schema::hasColumn('roles', 'name')) {
            Schema::table('roles', function (Blueprint $table) {
                $table->dropUnique(['slug']);
                $table->dropColumn('slug');
            });
        }

        if (Schema::hasColumn('users', 'username') && ! Schema::hasColumn('users', 'status')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropUnique(['username']);
                $table->dropColumn('username');
            });
        }
    }
};
