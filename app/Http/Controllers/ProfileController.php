<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\GroupFile;
use App\Models\Message;
use App\Support\GroupHandover;
use App\Support\ImageSanitizer;
use App\Support\Media;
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
    public function update(ProfileUpdateRequest $request, ImageSanitizer $images): RedirectResponse
    {
        $request->user()->fill($request->validated());
        if ($request->hasFile('avatar')) {
            $old = $request->user()->avatar;
            $request->user()->avatar = $images->store($request->file('avatar'), 'avatars', Media::publicDisk(), 'avatar');
            if ($old) {
                Storage::disk(Media::publicDisk())->delete($old);
            }
        }
        if ($request->hasFile('cover')) {
            $old = $request->user()->cover;
            $request->user()->cover = $images->store($request->file('cover'), 'covers', Media::publicDisk(), 'cover');
            if ($old) {
                Storage::disk(Media::publicDisk())->delete($old);
            }
        }

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        $fromProfileForm = $request->hasAny(['name', 'email']);

        // The privacy form sits further down the page, so return the user to it.
        return Redirect::to(route('profile.edit').($fromProfileForm ? '' : '#privacy'))
            ->with('status', $fromProfileForm ? 'profile-updated' : 'privacy-updated');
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
            Storage::disk(Media::publicDisk())->delete($user->avatar);
        }
        if ($user->cover) {
            Storage::disk(Media::publicDisk())->delete($user->cover);
        }
        foreach ($user->posts()->with('images')->get() as $post) {
            foreach ($post->images as $image) {
                $disk = str_starts_with($image->path, 'posts-private/') ? Media::privateDisk() : Media::publicDisk();
                Storage::disk($disk)->delete($image->path);
            }
        }
        foreach (Message::where('sender_id', $user->id)->get() as $message) {
            if ($message->image) {
                Storage::disk(Media::publicDisk())->delete($message->image);
            }
            if ($message->image) {
                Storage::disk(Media::privateDisk())->delete($message->image);
            }
        }
        foreach (GroupFile::where('uploaded_by', $user->id)->get() as $file) {
            Storage::disk(Media::privateDisk())->delete($file->path);
        }
        // Groups they own go to another teacher in the group (or an administrator) instead of
        // being deleted for every member along with the account.
        GroupHandover::handOverAll($user);
        $user->forceDelete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
