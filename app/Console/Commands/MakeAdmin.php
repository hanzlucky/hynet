<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

#[Signature('hynet:admin {email} {--name=Admin Hynet} {--role=admin}')]
#[Description('Buat atau jadikan user sebagai admin. Password diminta secara interaktif (tidak tersimpan di history shell).')]
class MakeAdmin extends Command
{
    public function handle(): int
    {
        $email = strtolower($this->argument('email'));
        $user = User::firstWhere('email', $email);

        if (! $user) {
            $password = $this->secret('Password admin (min. 12 karakter)');
            $v = Validator::make(['password' => $password], ['password' => ['required', Password::min(12)->letters()->numbers()->symbols()]]);
            if ($v->fails()) {
                $this->error($v->errors()->first());

                return self::FAILURE;
            }
            $user = User::create(['name' => $this->option('name'), 'email' => $email, 'password' => $password, 'phone' => '-']);
        }

        $user->forceFill(['role' => $this->option('role'), 'is_active' => true, 'email_verified_at' => now()])->save();
        $this->info("{$email} sekarang berperan {$user->role}. Login di /admin");

        return self::SUCCESS;
    }
}
