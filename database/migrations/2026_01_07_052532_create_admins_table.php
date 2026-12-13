<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admins', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        // Insert default admin only in local/testing environments or when explicitly configured via env
        $defaultEmail = env('ADMIN_DEFAULT_EMAIL', 'admin@dimzzy.com');
        $defaultPassword = env('ADMIN_DEFAULT_PASSWORD', app()->environment('local', 'testing') ? 'admin123' : null);

        if ($defaultPassword) {
            DB::table('admins')->insert([
                'name' => 'Admin Dimzzy',
                'email' => $defaultEmail,
                'password' => Hash::make($defaultPassword),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('admins');
    }
};
