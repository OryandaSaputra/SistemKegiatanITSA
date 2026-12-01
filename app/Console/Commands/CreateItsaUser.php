<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class CreateItsaUser extends Command
{
    protected $signature = 'itsa:create-user {role : admin atau kaprodi} {name} {email} {username}';
    protected $description = 'Membuat akun Admin atau Kaprodi secara aman dari terminal';

    public function handle(): int
    {
        $role = $this->argument('role');
        if (! in_array($role,['admin','kaprodi'],true)) {
            $this->error('Role harus admin atau kaprodi.');
            return self::FAILURE;
        }
        $password = $this->secret('Masukkan password (minimal 10 karakter)');
        if (strlen((string)$password) < 10) {
            $this->error('Password minimal 10 karakter.');
            return self::FAILURE;
        }
        $user = User::updateOrCreate(['username'=>$this->argument('username')], [
            'name'=>$this->argument('name'),'email'=>strtolower($this->argument('email')),
            'password'=>$password,'role'=>$role,'status'=>'active',
        ]);
        $this->info("Akun {$user->username} ({$role}) berhasil disimpan.");
        return self::SUCCESS;
    }
}
