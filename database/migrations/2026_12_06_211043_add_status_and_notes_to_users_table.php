<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('status', ['pending', 'active', 'blocked'])->default('active')->after('password');
            $table->text('notes')->nullable()->after('status');
        });

        $devRole = Role::firstOrCreate(['name' => 'dev', 'guard_name' => 'web']);

        $devUserRow = DB::table('users')->where('email', 'deherfi25@gmail.com')->first();
        if ($devUserRow) {
            DB::table('users')->where('id', $devUserRow->id)->update(['status' => 'active']);
            $devUser = User::withoutGlobalScopes()->find($devUserRow->id);
            $devUser?->assignRole($devRole);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['status', 'notes']);
        });
    }
};
