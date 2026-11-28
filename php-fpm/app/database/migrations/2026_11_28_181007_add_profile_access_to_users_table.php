<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->string('login', 64)->nullable()->unique();
            $table->text('profile_read_token')->nullable();
            $table->boolean('allows_comparison')->default(false);
        });
    }

    public function down(): void
    {
        if (DB::table('users')->whereNull('email')->exists()) {
            throw new RuntimeException('Rolling back requires an email for every profile. Keep the migration and apply a forward fix.');
        }

        // Rolling back removes logins, shared tokens and comparison preferences.
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable(false)->change();
            $table->dropUnique(['login']);
            $table->dropColumn(['login', 'profile_read_token', 'allows_comparison']);
        });
    }
};
