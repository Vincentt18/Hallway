<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdmin extends Command
{
    protected $signature = 'app:create-admin';

    protected $description = 'Create an administrator account interactively';

    public function handle(): int
    {
        $name = trim((string) $this->ask('Administrator name'));
        $email = strtolower(trim((string) $this->ask('Administrator email')));
        $password = $this->secret('Password (minimum 12 characters)');
        $passwordConfirmation = $this->secret('Confirm password');

        // Admins need longer passwords than the site-wide 10 characters; same leak check.
        $passwordRule = Password::min(12)->max(72);
        if (config('auth.password_breach_check')) {
            $passwordRule->uncompromised();
        }

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', $passwordRule],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $admin = User::create([
            'name' => $name,
            'email' => $email,
            'role' => 'admin',
            'status' => 'approved',
            'password' => Hash::make($password),
        ]);

        // Whoever runs this command already has server access, so the address is trusted.
        // Marking it verified keeps the first admin from being locked out before SMTP works.
        $admin->forceFill(['email_verified_at' => now()])->save();

        $this->info("Administrator account created for {$email}. You can sign in now.");

        return self::SUCCESS;
    }
}
