<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        // Drop the FK first so we can freely update orders.customer_id
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['customer_id']);
        });

        $role = Role::firstOrCreate(['name' => 'customer', 'guard_name' => 'web']);

        $customers = DB::table('customers')->get();

        foreach ($customers as $customer) {
            // Avoid duplicating a user that already has the same phone
            $existingUserId = DB::table('users')->where('phone', $customer->phone)->value('id');

            if ($existingUserId) {
                // Link orders to the existing user
                DB::table('orders')->where('customer_id', $customer->id)->update(['customer_id' => $existingUserId]);
            } else {
                $password = substr(str_shuffle('abcdefghjkmnpqrstuvwxyz23456789'), 0, 4);

                $userId = DB::table('users')->insertGetId([
                    'name' => $customer->name,
                    'email' => $customer->email,
                    'phone' => $customer->phone,
                    'status' => $customer->status ?? 'active',
                    'notes' => $customer->notes,
                    'bg_color' => $customer->bg_color,
                    'password' => Hash::make($password),
                    'created_at' => $customer->created_at,
                    'updated_at' => $customer->updated_at,
                ]);

                DB::table('model_has_roles')->insert([
                    'role_id' => $role->id,
                    'model_type' => 'App\\Models\\User',
                    'model_id' => $userId,
                ]);

                DB::table('orders')->where('customer_id', $customer->id)->update(['customer_id' => $userId]);
            }
        }
    }

    public function down(): void
    {
        // Intentionally left empty — this migration is not safely reversible
    }
};
