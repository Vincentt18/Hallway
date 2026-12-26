<?php

use App\Models\Conversation;
use App\Models\Event;
use App\Models\Message;
use App\Models\User;

beforeEach(function () {
    $this->student = User::factory()->create(['status' => 'approved', 'name' => 'Sam Student']);
    $this->friend = User::factory()->create(['status' => 'approved', 'name' => 'Fran Friend', 'grade' => 'Grade 10', 'section' => '10-B']);
    $this->admin = User::factory()->create(['role' => 'admin', 'status' => 'approved']);
});

function chatBetween(User ...$users): Conversation
{
    $conversation = Conversation::create(['type' => count($users) > 2 ? 'group' : 'direct', 'title' => count($users) > 2 ? 'Study group' : null]);
    $conversation->users()->attach(collect($users)->pluck('id')->all());

    return $conversation;
}

function sayAt(Conversation $conversation, User $sender, string $body, $when): Message
{
    $message = $conversation->messages()->create(['sender_id' => $sender->id, 'body' => $body]);
    $message->forceFill(['created_at' => $when])->save();

    return $message;
}

/*
 * Settings
 */

test('the settings page is split into titled sections with jump links and no starter-kit styling', function () {
    $html = $this->actingAs($this->student)->get(route('profile.edit'))->assertOk()->getContent();

    foreach (['profile', 'privacy', 'password', 'delete-account'] as $anchor) {
        expect($html)->toContain('id="'.$anchor.'"')->toContain('href="#'.$anchor.'"');
    }
    expect($html)->toContain('<h1 class="text-2xl font-bold">Settings</h1>')
        ->and($html)->not->toContain('uppercase tracking-widest')
        ->and($html)->toContain('data-image-preview="avatar"')
        ->and($html)->toContain('data-preview="avatar"')
        ->and($html)->toContain('data-image-preview="cover"')
        ->and($html)->toContain('Change profile photo');
});

test('privacy can be saved on its own without resending name and email', function () {
    $this->actingAs($this->student)
        ->patch(route('profile.update'), ['profile_privacy' => 'friends', 'message_privacy' => 'none'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit').'#privacy')
        ->assertSessionHas('status', 'privacy-updated');

    $this->student->refresh();
    expect($this->student->profile_privacy)->toBe('friends')
        ->and($this->student->message_privacy)->toBe('none')
        ->and($this->student->name)->toBe('Sam Student');
});

test('the profile form still needs a name and an email', function () {
    $this->actingAs($this->student)
        ->patch(route('profile.update'), ['name' => '', 'email' => $this->student->email])
        ->assertSessionHasErrors('name');
});

test('the selected privacy choice is checked', function () {
    $this->student->update(['message_privacy' => 'friends']);

    $html = $this->actingAs($this->student)->get(route('profile.edit'))->getContent();

    expect(preg_match('/name="message_privacy" value="friends"\s+checked/', $html))->toBe(1);
});

test('saved settings are confirmed in plain words', function (string $code, string $message) {
    $this->actingAs($this->student)
        ->withSession(['status' => $code])
        ->get(route('profile.edit'))
        ->assertSee($message)
        ->assertDontSee('>Saved.<', false);
})->with([
    ['profile-updated', 'Profile saved.'],
    ['privacy-updated', 'Privacy settings saved.'],
    ['password-updated', 'Password changed. Your other devices have been signed out.'],
]);

/*
 * Chat
 */

test('the chat page shows the other chats beside it, a way back and who you are talking to', function () {
    $chat = chatBetween($this->student, $this->friend);
    $other = chatBetween($this->student, $this->admin);
    sayAt($other, $this->admin, 'Unread elsewhere', now());

    $html = $this->actingAs($this->student)->get(route('messages.show', $chat))->assertOk()->getContent();

    expect($html)->toContain('aria-label="Back to chats"')
        ->and(preg_match('#href="'.preg_quote(route('messages.show', $chat), '#').'"\s+aria-current="page"#', $html))->toBe(1)
        ->and($html)->toContain('href="'.route('messages.show', $other).'"')
        ->and($html)->toContain('Unread elsewhere')
        ->and($html)->toContain(route('profile.show', $this->friend))
        ->and($html)->toContain('Grade 10 · 10-B')
        ->and($html)->toContain('Say hello to start the conversation');
});

test('messages are grouped by day and show their time', function () {
    $chat = chatBetween($this->student, $this->friend);
    sayAt($chat, $this->friend, 'From yesterday', now()->subDay()->setTime(9, 5));
    sayAt($chat, $this->student, 'From today', now()->setTime(8, 30));

    $this->actingAs($this->student)->get(route('messages.show', $chat))
        ->assertOk()
        ->assertSeeInOrder(['Yesterday', 'From yesterday', '9:05 AM', 'Today', 'From today', '8:30 AM'])
        ->assertDontSee('Say hello to start the conversation');
});

test('group chats name the sender of other people\'s messages', function () {
    $chat = chatBetween($this->student, $this->friend, $this->admin);
    sayAt($chat, $this->friend, 'Hi all', now());

    $this->actingAs($this->student)->get(route('messages.show', $chat))
        ->assertSee('3 members')
        ->assertSeeInOrder(['Fran Friend', 'Hi all']);
});

test('the chat list marks your own last message and gives unread counts', function () {
    $mine = chatBetween($this->student, $this->friend);
    sayAt($mine, $this->student, 'See you there', now());
    $theirs = chatBetween($this->student, $this->admin);
    sayAt($theirs, $this->admin, 'Please check', now());

    $this->actingAs($this->student)->get(route('messages.index'))
        ->assertSee('You: See you there')
        ->assertSee('1<span class="sr-only"> unread</span>', false);
});

test('sent and fetched messages carry their time and day for the live chat', function () {
    $chat = chatBetween($this->student, $this->friend);

    $sent = $this->actingAs($this->student)
        ->postJson(route('messages.store', $chat), ['body' => "Line one\nLine two"])
        ->assertCreated()
        ->json('message');

    expect($sent)->toHaveKeys(['id', 'time', 'day', 'day_label', 'iso', 'sender'])
        ->and($sent['day_label'])->toBe('Today')
        ->and($sent['sender'])->toBe('Sam Student');

    $fetched = $this->actingAs($this->friend)
        ->getJson(route('messages.fetch', $chat))
        ->assertOk()
        ->json('messages.0');

    expect($fetched['id'])->toBe($sent['id'])
        ->and($fetched['body'])->toBe("Line one\nLine two")
        ->and($fetched['time'])->toBe($sent['time']);
});

test('day labels read naturally', function () {
    $message = new Message;

    $message->created_at = now();
    expect($message->chatDayLabel())->toBe('Today');
    $message->created_at = now()->subDay();
    expect($message->chatDayLabel())->toBe('Yesterday');
    $message->created_at = now()->subYears(2)->setDate(now()->year - 2, 3, 4);
    expect($message->chatDayLabel())->toBe('Mar 4, '.(now()->year - 2));
});

/*
 * Calendar
 */

test('phones get the month as a list of days, in time order', function () {
    $month = now()->addMonth()->startOfMonth();
    Event::create(['creator_id' => $this->admin->id, 'title' => 'Late Lecture', 'location' => 'Hall', 'starts_at' => $month->copy()->addDays(4)->setTime(15, 0)]);
    Event::create(['creator_id' => $this->admin->id, 'title' => 'Early Assembly', 'starts_at' => $month->copy()->addDays(4)->setTime(8, 0)]);
    Event::create(['creator_id' => $this->admin->id, 'title' => 'Opening Day', 'starts_at' => $month->copy()->setTime(9, 0)]);

    $html = $this->actingAs($this->student)
        ->get(route('events.index', ['month' => $month->format('Y-m')]))
        ->assertOk()
        ->getContent();

    $list = substr($html, strpos($html, 'data-month-list'), strpos($html, 'data-month-grid') - strpos($html, 'data-month-list'));
    expect($list)->toContain('Opening Day')
        ->and(strpos($list, 'Opening Day'))->toBeLessThan(strpos($list, 'Early Assembly'))
        ->and(strpos($list, 'Early Assembly'))->toBeLessThan(strpos($list, 'Late Lecture'))
        ->and($list)->toContain('3:00 PM · Hall');
    expect($html)->toContain('class="hidden sm:block" data-month-grid')
        ->and($html)->toContain('>Today</a>');
});

test('a busy day in the grid says how many more events there are', function () {
    $day = now()->startOfMonth()->addDays(10);
    foreach (range(1, 5) as $i) {
        Event::create(['creator_id' => $this->admin->id, 'title' => "Event {$i}", 'starts_at' => $day->copy()->setTime(8 + $i, 0)]);
    }

    $this->actingAs($this->student)->get(route('events.index'))
        ->assertSee('+2 more')
        ->assertDontSee('>Today</a>', false);
});

test('an empty month on a phone still shows what is coming up later', function () {
    $html = $this->actingAs($this->student)
        ->get(route('events.index', ['month' => now()->addMonths(3)->format('Y-m')]))
        ->getContent();

    expect($html)->not->toContain('data-month-list')
        ->and($html)->toContain('<aside class=" rounded-2xl');
});
