<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class ResetItsaPassword extends Command
{
    protected $signature = 'itsa:reset-password {username}';
    protected $description = 'Mengatur ulang password akun Admin atau Kaprodi';

    public function handle(): int
    {
        $user = User::where('username',$this->argument('username'))->whereIn('role',['admin','kaprodi'])->first();
        if (! $user) { $this->error('Akun tidak ditemukan.'); return self::FAILURE; }
        $password = $this->secret('Password baru (minimal 10 karakter)');
        if (strlen((string)$password) < 10) { $this->error('Password minimal 10 karakter.'); return self::FAILURE; }
        $user->update(['password'=>$password]);
        $this->info('Password berhasil diperbarui.');
        return self::SUCCESS;
    }
}
