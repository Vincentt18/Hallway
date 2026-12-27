<?php

namespace Database\Seeders;

use App\Models\BannedWord;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;

/**
 * What a new school's database starts with: one administrator and a starter list of blocked
 * words. Safe in production (unlike DatabaseSeeder's demo data). The account comes from
 * HALLWAY_ADMIN_NAME, HALLWAY_ADMIN_EMAIL and HALLWAY_ADMIN_PASSWORD.
 *
 *     php artisan db:seed --class=FirstAdminSeeder
 */
class FirstAdminSeeder extends Seeder
{
    public const BANNED_WORDS = ['idiot', 'stupid', 'bitch', 'crap'];

    public function run(): void
    {
        $email = (string) env('HALLWAY_ADMIN_EMAIL', '');
        $password = (string) env('HALLWAY_ADMIN_PASSWORD', '');
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 12) {
            throw new InvalidArgumentException('Set HALLWAY_ADMIN_EMAIL and a HALLWAY_ADMIN_PASSWORD of at least 12 characters.');
        }

        User::withTrashed()->updateOrCreate(['email' => $email], [
            'name' => (string) env('HALLWAY_ADMIN_NAME', 'School Administrator'),
            'role' => 'admin',
            'status' => 'approved',
            'password' => Hash::make($password),
        ])->forceFill(['email_verified_at' => now(), 'deleted_at' => null])->save();

        foreach (self::BANNED_WORDS as $word) {
            BannedWord::firstOrCreate(['word' => $word], ['severity' => 'block']);
        }
    }
}
