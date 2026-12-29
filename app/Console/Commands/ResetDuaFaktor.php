<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class ResetDuaFaktor extends Command
{
    protected $signature = '2fa:reset {email}';

    protected $description = 'Matikan 2FA untuk satu user (bila HP dan kode cadangan hilang)';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();
        if (! $user) {
            $this->error('User tidak ditemukan.');

            return self::FAILURE;
        }

        $user->matikanDuaFaktor();
        $this->info('2FA dimatikan untuk ' . $user->email);

        return self::SUCCESS;
    }
}
