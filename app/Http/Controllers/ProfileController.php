<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\GroupFile;
use App\Models\Message;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());
        if ($request->hasFile('avatar')) {
            if ($request->user()->avatar) {
                Storage::disk('public')->delete($request->user()->avatar);
            }
            $request->user()->avatar = $request->file('avatar')->store('avatars', 'public');
        }
        if ($request->hasFile('cover')) {
            if ($request->user()->cover) {
                Storage::disk('public')->delete($request->user()->cover);
            }
            $request->user()->cover = $request->file('cover')->store('covers', 'public');
        }

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
        }
        if ($user->cover) {
            Storage::disk('public')->delete($user->cover);
        }
        foreach ($user->posts()->with('images')->get() as $post) {
            foreach ($post->images as $image) {
                $disk = str_starts_with($image->path, 'posts-private/') ? 'local' : 'public';
                Storage::disk($disk)->delete($image->path);
            }
        }
        foreach (Message::where('sender_id', $user->id)->get() as $message) {
            if ($message->image) {
                Storage::disk('public')->delete($message->image);
            }
            if ($message->image) {
                Storage::disk('local')->delete($message->image);
            }
        }
        foreach (GroupFile::where('uploaded_by', $user->id)->get() as $file) {
            Storage::disk('local')->delete($file->path);
        }
        $user->forceDelete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
