<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class BuatAdmin extends Command
{
    protected $signature = 'lokastudio:buat-admin {email} {password} {name=Admin}';

    protected $description = 'Buat atau perbarui akun admin LokaStudio';

    public function handle(): int
    {
        $user = User::firstOrNew(['email' => $this->argument('email')]);
        $user->name = $this->argument('name');
        $user->password = $this->argument('password');
        $user->role = 'admin';
        $user->is_blocked = false;
        $user->save();

        $this->info('Admin siap: ' . $user->email);

        return self::SUCCESS;
    }
}
