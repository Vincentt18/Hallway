<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * For someone who forgot their password when email can't reach them (or isn't set up): an
 * administrator gives them a temporary password, which works once, at their next sign-in,
 * to choose their own. Their other sign-ins end straight away.
 */
class TemporaryPasswordController extends Controller
{
    public function store(Request $request, User $user): RedirectResponse
    {
        abort_if($request->user()->is($user), 422, 'Change your own password in Settings.');
        abort_if(in_array($user->status, ['banned'], true), 422, 'This account is banned: unban it first.');

        $password = self::generate();
        $user->forceFill([
            'password' => $password, // hashed by the model
            'must_change_password' => true,
            'remember_token' => Str::random(60),
        ])->save();
        // Signed in somewhere else (perhaps by whoever has the old password): signed out now.
        DB::table('sessions')->where('user_id', $user->id)->delete();
        DB::table('password_reset_tokens')->where('email', $user->email)->delete();

        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => 'set_temporary_password',
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'metadata' => ['name' => $user->name],
        ]);

        // Shown once, on the next page, for the admin to pass on in person.
        return back()->with('temporary_password', [
            'name' => $user->name,
            'email' => $user->email,
            'password' => $password,
        ]);
    }

    /** Easy to read out and type: no 0/O or 1/l/I, in three groups of four. */
    public static function generate(): string
    {
        $characters = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $groups = [];
        for ($group = 0; $group < 3; $group++) {
            $chunk = '';
            for ($i = 0; $i < 4; $i++) {
                $chunk .= $characters[random_int(0, strlen($characters) - 1)];
            }
            $groups[] = $chunk;
        }

        return implode('-', $groups);
    }
}
