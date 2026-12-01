<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local') || ! config('itsa.demo_accounts', false)) {
            return;
        }

        $admin = config('itsa.demo_admin');
        $kaprodi = config('itsa.demo_kaprodi');

        if (blank($admin['password'] ?? null) || blank($kaprodi['password'] ?? null)) {
            throw new RuntimeException(
                'Akun demo diaktifkan tetapi password belum diisi. Isi ITSA_DEMO_ADMIN_PASSWORD dan ITSA_DEMO_KAPRODI_PASSWORD atau nonaktifkan ITSA_DEMO_ACCOUNTS.'
            );
        }

        User::updateOrCreate(['username' => $admin['username']], [
            'name' => $admin['name'],
            'email' => $admin['email'],
            'password' => $admin['password'],
            'role' => 'admin',
            'status' => 'active',
        ]);

        User::updateOrCreate(['username' => $kaprodi['username']], [
            'name' => $kaprodi['name'],
            'email' => $kaprodi['email'],
            'password' => $kaprodi['password'],
            'role' => 'kaprodi',
            'status' => 'active',
        ]);
    }
}
