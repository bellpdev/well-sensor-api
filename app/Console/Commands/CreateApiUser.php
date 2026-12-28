<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class CreateApiUser extends Command
{
    protected $signature = 'user:create {email : Email akun} {--name= : Nama akun}';

    protected $description = 'Buat akun akses API secara interaktif tanpa endpoint registrasi publik';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Alamat email tidak valid.');
            return self::FAILURE;
        }
        if (User::where('email', $email)->exists()) {
            $this->error('Email sudah digunakan.');
            return self::FAILURE;
        }

        $name = (string) ($this->option('name') ?: $this->ask('Nama pengguna'));
        $password = $this->secret('Password (minimal 12 karakter)');
        if (strlen((string) $password) < 12 || trim($name) === '') {
            $this->error('Nama wajib diisi dan password minimal 12 karakter.');
            return self::FAILURE;
        }

        User::create(['name' => $name, 'email' => $email, 'password' => $password]);
        $this->info('Akun berhasil dibuat.');
        return self::SUCCESS;
    }
}
