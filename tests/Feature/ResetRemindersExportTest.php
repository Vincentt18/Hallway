<?php

use App\Http\Controllers\Admin\TemporaryPasswordController;
use App\Models\ActivityLog;
use App\Models\Comment;
use App\Models\Conversation;
use App\Models\Event;
use App\Models\EventRsvp;
use App\Models\Message;
use App\Models\Post;
use App\Models\User;
use App\Notifications\EventReminderNotification;
use App\Support\Maintenance;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin', 'name' => 'Ada Admin']);
    $this->student = User::factory()->create(['name' => 'Sam Student', 'email' => 'sam@school.test', 'grade' => 'Grade 8', 'section' => 'B']);
    $this->teacher = User::factory()->create(['role' => 'teacher', 'name' => 'Tess Teacher']);
    config(['auth.password_breach_check' => false]);
});

function rreTemporaryPassword(User $admin, User $user)
{
    return test()->actingAs($admin)->from(route('admin.users'))->post(route('admin.users.temporary-password', $user));
}

function rreChat(User ...$people): Conversation
{
    $conversation = Conversation::create(['type' => count($people) > 2 ? 'group' : 'direct', 'title' => count($people) > 2 ? 'Study group' : null]);
    foreach ($people as $person) {
        $conversation->users()->attach($person->id, ['last_read_at' => null]);
    }

    return $conversation;
}

// ---- Temporary passwords ----------------------------------------------------------------

test('an admin can give someone a temporary password, shown once, and their old password stops working', function () {
    $this->student->update(['password' => 'old-password-123']);
    DB::table('sessions')->insert(['id' => 'old-session', 'user_id' => $this->student->id, 'payload' => '', 'last_activity' => time()]);

    rreTemporaryPassword($this->admin, $this->student)->assertRedirect(route('admin.users'))
        ->assertSessionHas('temporary_password', fn ($temporary) => $temporary['name'] === 'Sam Student'
            && preg_match('/^[A-Za-z2-9]{4}-[A-Za-z2-9]{4}-[A-Za-z2-9]{4}$/', $temporary['password']) === 1);
    $password = session('temporary_password')['password'];

    $this->actingAs($this->admin)->get(route('admin.users'))->assertSee($password)->assertSee('data-temporary-password', false);
    $this->actingAs($this->admin)->get(route('admin.users'))->assertDontSee($password); // only once

    $student = $this->student->fresh();
    expect($student->must_change_password)->toBeTrue()
        ->and(Hash::check($password, $student->password))->toBeTrue()
        ->and(Hash::check('old-password-123', $student->password))->toBeFalse()
        ->and(DB::table('sessions')->where('user_id', $student->id)->exists())->toBeFalse()
        ->and(ActivityLog::where('action', 'set_temporary_password')->where('subject_id', $student->id)->exists())->toBeTrue();
});

test('signing in with a temporary password leads straight to choosing a new one', function () {
    rreTemporaryPassword($this->admin, $this->student);
    $password = session('temporary_password')['password'];
    auth()->logout();

    $this->post(route('login'), ['email' => 'sam@school.test', 'password' => $password]);
    $this->assertAuthenticatedAs($this->student);
    foreach ([route('dashboard'), route('messages.index'), route('profile.edit')] as $page) {
        $this->get($page)->assertRedirect(route('password.required'));
    }
    $this->getJson(route('notifications.dropdown'))->assertForbidden()->assertJson(['message' => 'Choose a new password first.']);
    $this->get(route('password.required'))->assertOk()->assertSeeText('Choose a new password');

    // Not the temporary one again, and the usual rules apply.
    $this->put(route('password.required.update'), ['password' => $password, 'password_confirmation' => $password])
        ->assertSessionHasErrors(['password' => 'Choose a new password, not the temporary one.']);
    $this->put(route('password.required.update'), ['password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrors('password');

    $this->put(route('password.required.update'), ['password' => 'my-own-new-password', 'password_confirmation' => 'my-own-new-password'])
        ->assertRedirect(route('dashboard'));
    $student = $this->student->fresh();
    expect($student->must_change_password)->toBeFalse()->and(Hash::check('my-own-new-password', $student->password))->toBeTrue();
    $this->actingAs($student)->get(route('dashboard'))->assertOk();
    $this->get(route('password.required'))->assertRedirect(route('dashboard'));
});

test('they can sign out from the new-password page instead', function () {
    $this->student->forceFill(['must_change_password' => true])->save();
    $this->actingAs($this->student->fresh())->post(route('logout'))->assertRedirect('/');
    $this->assertGuest();
});

test('only admins can make temporary passwords, and not for themselves or banned accounts', function () {
    $this->actingAs($this->teacher)->post(route('admin.users.temporary-password', $this->student))->assertForbidden();
    $this->actingAs($this->student)->post(route('admin.users.temporary-password', $this->teacher))->assertForbidden();
    rreTemporaryPassword($this->admin, $this->admin)->assertStatus(422);
    $banned = User::factory()->create(['status' => 'banned']);
    rreTemporaryPassword($this->admin, $banned)->assertStatus(422);
    expect(User::where('must_change_password', true)->count())->toBe(0);

    $this->actingAs($this->admin)->get(route('admin.users'))
        ->assertSee(e(route('admin.users.temporary-password', $this->student)), false)
        ->assertDontSee(e(route('admin.users.temporary-password', $this->admin)), false);
});

test('temporary passwords are easy to read out: no look-alike characters', function () {
    foreach (range(1, 50) as $i) {
        expect(TemporaryPasswordController::generate())->toMatch('/^[a-km-zA-HJ-NP-Z2-9]{4}(-[a-km-zA-HJ-NP-Z2-9]{4}){2}$/');
    }
});

// ---- Event reminders --------------------------------------------------------------------

test("people going to tomorrow's event get one reminder; others don't", function () {
    Notification::fake();
    $tomorrow = Event::create(['creator_id' => $this->teacher->id, 'title' => 'Science Fair', 'location' => 'Gym', 'starts_at' => now()->addDay()->setTime(9, 0)]);
    $nextWeek = Event::create(['creator_id' => $this->teacher->id, 'title' => 'Sports Day', 'starts_at' => now()->addWeek()]);
    $past = Event::create(['creator_id' => $this->teacher->id, 'title' => 'Old Event', 'starts_at' => now()->subHour()]);
    $interested = User::factory()->create();
    $pending = User::factory()->create(['status' => 'pending']);
    foreach ([[$tomorrow, $this->student, 'going'], [$tomorrow, $interested, 'interested'], [$tomorrow, $pending, 'going'], [$nextWeek, $this->student, 'going'], [$past, $this->student, 'going']] as [$event, $user, $status]) {
        EventRsvp::create(['event_id' => $event->id, 'user_id' => $user->id, 'status' => $status]);
    }

    Artisan::call('events:remind');
    Artisan::call('events:remind'); // a second run sends nothing new

    Notification::assertSentToTimes($this->student, EventReminderNotification::class, 1);
    Notification::assertSentTo($this->student, EventReminderNotification::class, function ($notification) use ($tomorrow) {
        $data = $notification->toArray($this->student);

        return $data['type'] === 'event_reminder' && $data['event_id'] === $tomorrow->id
            && $data['message'] === '"Science Fair" is tomorrow at 9:00 AM at Gym. You said you\'re going.';
    });
    Notification::assertNotSentTo([$interested, $pending], EventReminderNotification::class);
    expect(EventRsvp::whereNotNull('reminded_at')->count())->toBe(1);
});

test('moving an event to a new time means a new reminder', function () {
    Notification::fake();
    $event = Event::create(['creator_id' => $this->teacher->id, 'title' => 'Science Fair', 'starts_at' => now()->addDay()->setTime(9, 0)]);
    EventRsvp::create(['event_id' => $event->id, 'user_id' => $this->student->id, 'status' => 'going']);
    Artisan::call('events:remind');

    $this->actingAs($this->teacher)->patch(route('events.update', $event), [
        'title' => 'Science Fair', 'starts_at' => now()->addDay()->setTime(14, 0)->format('Y-m-d\TH:i'),
    ])->assertRedirect();
    Artisan::call('events:remind');

    Notification::assertSentToTimes($this->student, EventReminderNotification::class, 2);
});

test('reminders run with the daily maintenance and open the event', function () {
    expect(array_keys(Maintenance::COMMANDS))->toContain('events:remind');

    $event = Event::create(['creator_id' => $this->teacher->id, 'title' => 'Science Fair', 'starts_at' => now()->addDay()]);
    EventRsvp::create(['event_id' => $event->id, 'user_id' => $this->student->id, 'status' => 'going']);
    Artisan::call('events:remind');
    $notification = $this->student->notifications()->sole();

    $this->actingAs($this->student)->get(route('notifications.open', $notification->id))->assertRedirect(route('events.show', $event));
    $event->delete();
    $this->actingAs($this->student)->get(route('notifications.open', $notification->id))->assertRedirect(route('notifications.index'));
});

// ---- Download my data -------------------------------------------------------------------

test('downloading your data asks for your password first', function () {
    $this->actingAs($this->student)->get(route('profile.edit'))->assertSee(route('profile.export'), false)->assertSeeText('Download your data');
    $this->actingAs($this->student)->get(route('profile.export'))->assertRedirect(route('password.confirm'));
});

test('the download has your posts, comments, chats and photos, but not other people\'s photos', function () {
    Storage::fake('public');
    Storage::fake('local');
    Storage::disk('public')->put('avatars/me.jpg', 'MY-AVATAR');
    $this->student->update(['avatar' => 'avatars/me.jpg']);
    $post = Post::create(['user_id' => $this->student->id, 'body' => 'My first post', 'visibility' => 'public']);
    Storage::disk('public')->put('posts/photo.jpg', 'POST-PHOTO');
    $post->images()->create(['path' => 'posts/photo.jpg', 'sort_order' => 0]);
    Comment::create(['post_id' => $post->id, 'user_id' => $this->student->id, 'body' => 'Nice one']);
    $friend = User::factory()->create(['name' => 'Fay Friend']);
    $chat = rreChat($this->student, $friend);
    Storage::disk('local')->put('messages/mine.jpg', 'MY-CHAT-PICTURE');
    Storage::disk('local')->put('messages/theirs.jpg', 'THEIR-PICTURE');
    Message::create(['conversation_id' => $chat->id, 'sender_id' => $this->student->id, 'body' => 'Hi Fay', 'image' => 'messages/mine.jpg']);
    Message::create(['conversation_id' => $chat->id, 'sender_id' => $friend->id, 'body' => 'Hi Sam', 'image' => 'messages/theirs.jpg']);
    Post::create(['user_id' => $friend->id, 'body' => 'Not mine', 'visibility' => 'public']);

    $response = $this->actingAs($this->student)->withSession(['auth.password_confirmed_at' => time()])->get(route('profile.export'));
    $response->assertOk()->assertHeader('content-type', 'application/zip');
    expect($response->headers->get('content-disposition'))->toContain('hallway-data-'.now()->format('Y-m-d').'.zip');

    $zipPath = $response->baseResponse->getFile()->getPathname();
    $zip = new ZipArchive;
    expect($zip->open($zipPath))->toBeTrue();
    $json = fn (string $name) => json_decode($zip->getFromName($name), true);

    expect($json('profile.json')['name'])->toBe('Sam Student')
        ->and($json('profile.json')['profile_photo'])->toBe('photos/profile/me.jpg')
        ->and($zip->getFromName('photos/profile/me.jpg'))->toBe('MY-AVATAR')
        ->and(collect($json('posts.json'))->pluck('post')->all())->toBe(['My first post'])
        ->and($json('posts.json')[0]['photos'])->toBe(['photos/posts/photo.jpg'])
        ->and($zip->getFromName('photos/posts/photo.jpg'))->toBe('POST-PHOTO')
        ->and($json('comments.json')[0]['comment'])->toBe('Nice one')
        ->and($json('messages.json')[0]['chat'])->toBe('Fay Friend')
        ->and(collect($json('messages.json')[0]['messages'])->pluck('message')->all())->toBe(['Hi Fay', 'Hi Sam'])
        ->and($json('messages.json')[0]['messages'][1]['picture'])->toBe('(a picture sent by Fay Friend)')
        ->and($zip->getFromName('photos/messages/mine.jpg'))->toBe('MY-CHAT-PICTURE')
        ->and($zip->locateName('photos/messages/theirs.jpg'))->toBeFalse()
        ->and($zip->getFromName('README.txt'))->toMatch('/posts\.json\s+1 item/');
    $zip->close();
    expect(ActivityLog::where('action', 'downloaded_own_data')->where('user_id', $this->student->id)->exists())->toBeTrue();
});

test('photos past the size limit are listed instead of included', function () {
    config(['uploads.export_photos_mb' => 0]);
    Storage::fake('public');
    Storage::disk('public')->put('avatars/me.jpg', 'MY-AVATAR');
    $this->student->update(['avatar' => 'avatars/me.jpg']);

    $response = $this->actingAs($this->student)->withSession(['auth.password_confirmed_at' => time()])->get(route('profile.export'))->assertOk();
    $zip = new ZipArchive;
    $zip->open($response->baseResponse->getFile()->getPathname());
    expect($zip->locateName('photos/profile/me.jpg'))->toBeFalse()
        ->and(json_decode($zip->getFromName('profile.json'), true)['profile_photo'])->toStartWith('(not included')
        ->and($zip->getFromName('README.txt'))->toContain('photos/profile/me.jpg');
    $zip->close();
});

// ---- "Seen" in chat ---------------------------------------------------------------------

test('a direct chat shows "Seen" once the other person opened it after your last message', function () {
    $friend = User::factory()->create();
    $chat = rreChat($this->student, $friend);
    $message = Message::create(['conversation_id' => $chat->id, 'sender_id' => $this->student->id, 'body' => 'Are you coming?']);
    $message->forceFill(['created_at' => now()->subMinutes(5)])->saveQuietly();

    expect($chat->seenLabelFor($this->student))->toBeNull();
    $this->actingAs($friend)->getJson(route('messages.fetch', $chat))->assertOk();

    $this->travel(1)->seconds();
    $label = $chat->fresh()->seenLabelFor($this->student);
    expect($label)->toStartWith('Seen ');
    $this->actingAs($this->student)->getJson(route('messages.fetch', $chat))->assertJson(['seen' => $label]);
    $this->actingAs($this->student)->get(route('messages.show', $chat))->assertSee('data-chat-seen', false)->assertSeeText($label);
    // The other person doesn't see "Seen" on someone else's message.
    expect($chat->seenLabelFor($friend))->toBeNull();

    // Once they reply, the last message isn't yours any more.
    Message::create(['conversation_id' => $chat->id, 'sender_id' => $friend->id, 'body' => 'Yes!']);
    expect($chat->seenLabelFor($this->student))->toBeNull();
});

test('a group chat counts who has seen your last message', function () {
    [$a, $b] = User::factory()->count(2)->create();
    $chat = rreChat($this->student, $a, $b);
    $message = Message::create(['conversation_id' => $chat->id, 'sender_id' => $this->student->id, 'body' => 'Meeting at 3']);
    $message->forceFill(['created_at' => now()->subMinutes(5)])->saveQuietly();

    $chat->users()->updateExistingPivot($a->id, ['last_read_at' => now()]);
    expect($chat->seenLabelFor($this->student))->toBe('Seen by 1');
    $chat->users()->updateExistingPivot($b->id, ['last_read_at' => now()]);
    expect($chat->seenLabelFor($this->student))->toBe('Seen by everyone');
});

// ---- Dashboard numbers ------------------------------------------------------------------

test('dashboard tiles show the real numbers without waiting for a script', function () {
    $html = $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk()->getContent();
    expect($html)->toMatch('/data-stat="users">.*?data-count="3">3<\/p>/s')
        ->and(file_exists(resource_path('js/admin.js')))->toBeFalse();
});

// ---- Announcements for one grade or section ---------------------------------------------

test('teachers can post an announcement for one grade or one section', function () {
    $sameGradeOtherSection = User::factory()->create(['grade' => 'Grade 8', 'section' => 'A']);
    $otherGrade = User::factory()->create(['grade' => 'Grade 9', 'section' => 'B']);

    $this->actingAs($this->teacher)->post(route('posts.store'), [
        'body' => 'Grade 8 B: bring your lab coats', 'visibility' => 'public', 'is_announcement' => '1',
        'audience_grade' => 'Grade 8', 'audience_section' => 'B',
    ])->assertRedirect();
    $this->actingAs($this->teacher)->post(route('posts.store'), [
        'body' => 'All of Grade 8: field trip forms', 'visibility' => 'public', 'is_announcement' => '1', 'audience_grade' => 'Grade 8',
    ])->assertRedirect();

    $sectionPost = Post::where('body', 'like', 'Grade 8 B%')->sole();
    expect($sectionPost->audience_grade)->toBe('Grade 8')->and($sectionPost->audience_section)->toBe('B')->and($sectionPost->is_pinned)->toBeTrue();

    $sees = fn (User $user) => Post::visibleTo($user)->pluck('body')->sort()->values()->all();
    expect($sees($this->student))->toBe(['All of Grade 8: field trip forms', 'Grade 8 B: bring your lab coats'])
        ->and($sees($sameGradeOtherSection))->toBe(['All of Grade 8: field trip forms'])
        ->and($sees($otherGrade))->toBe([])
        ->and($sees($this->admin))->toHaveCount(2)
        ->and($sees($this->teacher))->toHaveCount(2);

    // The section match ignores capitals ("b" typed at sign-up).
    $lowercase = User::factory()->create(['grade' => 'Grade 8', 'section' => 'b']);
    expect($sees($lowercase))->toHaveCount(2);

    $this->actingAs($this->student)->get(route('dashboard'))->assertSeeText('For Grade 8 · Section B');
    $this->actingAs($otherGrade)->get(route('posts.show', $sectionPost))->assertNotFound();
});

test('students cannot narrow a post, and only announcements can be narrowed', function () {
    $this->actingAs($this->student)->post(route('posts.store'), [
        'body' => 'Just for grade 9?', 'visibility' => 'public', 'is_announcement' => '1', 'audience_grade' => 'Grade 9',
    ]);
    $this->actingAs($this->teacher)->post(route('posts.store'), [
        'body' => 'Not an announcement', 'visibility' => 'public', 'audience_grade' => 'Grade 9',
    ]);

    expect(Post::whereNotNull('audience_grade')->count())->toBe(0);
});

test('the post box offers the grades and sections students actually have', function () {
    User::factory()->create(['grade' => 'Grade 10', 'section' => 'C']);
    User::factory()->create(['grade' => 'Grade 7', 'section' => 'b']); // same section as "B"
    User::factory()->create(['grade' => 'Grade 12', 'status' => 'pending']);

    expect(Post::audienceOptions())->toBe(['grades' => ['Grade 7', 'Grade 8', 'Grade 10'], 'sections' => ['B', 'C']]);
    $this->actingAs($this->teacher)->get(route('dashboard'))->assertSee('name="audience_grade"', false)->assertSee('Grade 10 only');
    $this->actingAs($this->student)->get(route('dashboard'))->assertDontSee('name="audience_grade"', false);
});

test('admins can find someone by name, email or student ID', function () {
    User::factory()->count(25)->create();
    $needle = User::factory()->create(['name' => 'Quinn Needle', 'email' => 'quinn@school.test', 'student_id' => 'STU-9999']);

    foreach (['Needle', 'quinn@', 'STU-9999'] as $search) {
        $this->actingAs($this->admin)->get(route('admin.users', ['q' => $search]))->assertOk()
            ->assertSeeText('Quinn Needle')->assertDontSeeText('Sam Student')
            ->assertSee(e(route('admin.users.temporary-password', $needle)), false);
    }
    $this->actingAs($this->admin)->get(route('admin.users', ['q' => '%']))->assertOk()->assertDontSeeText('Quinn Needle');
});
