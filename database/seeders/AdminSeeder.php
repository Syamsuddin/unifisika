<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('app.admin_email');
        $password = config('app.admin_password');

        // Tanpa kredensial default: admin tanpa .env yang terisi tidak boleh tercipta diam-diam.
        if (blank($email) || blank($password)) {
            throw new RuntimeException('UNIFISIKA_ADMIN_EMAIL dan UNIFISIKA_ADMIN_PASSWORD wajib diisi di .env.');
        }

        $admin = User::firstOrNew(['email' => $email]);
        $admin->name = $admin->name ?? 'Admin';
        $admin->password = $password;
        $admin->forceFill(['role' => 'admin', 'email_verified_at' => $admin->email_verified_at ?? now()]);
        $admin->save();
    }
}
