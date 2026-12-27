<?php

use App\Models\Friendship;
use App\Models\Poll;
use App\Models\PollVote;
use App\Models\SchoolGroup;
use App\Models\Setting;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->student = User::factory()->create(['name' => 'Student Sam', 'grade' => 'Grade 10', 'section' => 'B', 'bio' => null, 'avatar' => null]);
    $this->teacher = User::factory()->create(['role' => 'teacher', 'name' => 'Teacher Tia', 'grade' => null, 'section' => null]);
    $this->admin = User::factory()->create(['role' => 'admin', 'name' => 'Admin Ari', 'grade' => 'Grade 10', 'section' => 'B']);
});

function uf2Poll(User $creator, string $question, ?CarbonInterface $closesAt = null): Poll
{
    $poll = Poll::create(['created_by' => $creator->id, 'question' => $question, 'closes_at' => $closesAt]);
    $poll->options()->createMany([['label' => 'Yes'], ['label' => 'No']]);

    return $poll;
}

test('each page names the browser tab after itself', function () {
    $group = SchoolGroup::create(['owner_id' => $this->teacher->id, 'name' => 'Chess Club', 'type' => 'club']);

    $this->actingAs($this->student)->get(route('events.index'))->assertSee('<title>Events · Hallway</title>', false);
    $this->actingAs($this->student)->get(route('groups.show', $group))->assertSee('<title>Chess Club · Hallway</title>', false);
    $this->actingAs($this->student)->get(route('dashboard'))->assertSee('<title>Home · Hallway</title>', false);
    $this->actingAs($this->student)->get(route('profile.show', $this->teacher))->assertSee('<title>Teacher Tia · Hallway</title>', false);
    auth()->logout();
    $this->get(route('login'))->assertSee('<title>Log in · Hallway</title>', false);
});

test('the sign-up chart has a bar for each of the last 30 days, quiet days included', function () {
    User::factory()->create(['created_at' => now()->subDays(3)]);

    $html = $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertOk()->getContent();

    expect(preg_match_all('/ new accounts?<\/title><\/rect>/', $html))->toBe(30)
        ->and($html)->toContain('fill-slate-200')       // a day nobody joined
        ->and($html)->toContain('fill-primary-500')     // a day someone did
        ->and($html)->toContain('<span class="font-bold text-slate-900 dark:text-white">4</span> joined')
        ->and($html)->not->toContain('adminChartData');
});

test('site settings has linked labels, no theme colour, and can remove the logo', function () {
    Storage::fake('public');
    $this->actingAs($this->admin)->patch(route('admin.settings.update'), [
        'school_name' => 'Lincoln High',
        'logo' => UploadedFile::fake()->image('logo.png', 120, 120),
    ])->assertSessionHasNoErrors();
    $logo = Setting::where('key', 'logo')->value('value');
    Storage::disk('public')->assertExists($logo);

    $this->get(route('admin.settings'))->assertOk()
        ->assertSee('<title>Site settings · Hallway</title>', false)
        ->assertSee('for="school_name"', false)
        ->assertSee('Remove the logo')
        ->assertDontSee('theme_color');

    $this->patch(route('admin.settings.update'), ['school_name' => 'Lincoln High', 'remove_logo' => '1'])->assertSessionHasNoErrors();
    expect(Setting::where('key', 'logo')->exists())->toBeFalse();
    Storage::disk('public')->assertMissing($logo);
});

test('someone with no friends sees people to add first, without empty boxes', function () {
    User::factory()->create(['name' => 'Classmate Cal', 'grade' => 'Grade 10', 'section' => 'B']);

    $this->actingAs($this->student)->get(route('friends.index'))
        ->assertSee('Classmate Cal')
        ->assertSee("You haven't added any friends yet.", false)
        ->assertDontSee('Friend requests')
        ->assertDontSee('Your friends')
        ->assertDontSee('No new requests.');
});

test('students are not offered staff as friend suggestions', function () {
    User::factory()->create(['name' => 'Classmate Cal', 'grade' => 'Grade 10', 'section' => 'B']);

    $this->actingAs($this->student)->get(route('friends.index'))
        ->assertSee('Classmate Cal')->assertDontSee('Admin Ari');
});

test('your own profile has an edit button, counts and prompts to fill it in', function () {
    Friendship::create(['requester_id' => $this->student->id, 'addressee_id' => $this->admin->id, 'status' => 'accepted']);

    $this->actingAs($this->student)->get(route('profile.show', $this->student))
        ->assertSee('Edit profile')
        ->assertSee('Add a profile photo')
        ->assertSee('Add a bio')
        ->assertSeeText('1 friend')
        ->assertSeeText('0 posts')
        ->assertSeeText('Grade 10 · Section B')
        ->assertSee("You haven't posted yet.", false);

    $this->actingAs($this->admin)->get(route('profile.show', $this->student))
        ->assertDontSee('Edit profile')->assertDontSee('Add a bio')
        ->assertSeeText("Student Sam hasn't posted anything you can see yet.", false);
});

test('a teacher\'s profile says Teacher instead of an empty grade', function () {
    $this->actingAs($this->student)->get(route('profile.show', $this->teacher))
        ->assertSeeText('Teacher')->assertDontSee(' · </p>', false);
});

test('polls list open ones first, count down, and say when nobody voted', function () {
    $closed = uf2Poll($this->teacher, 'Old question?', now()->subDay());
    $open = uf2Poll($this->teacher, 'New question?', now()->addDays(2)->addHour());
    $answered = uf2Poll($this->teacher, 'Answered question?', now()->subHour());
    PollVote::create(['poll_id' => $answered->id, 'poll_option_id' => $answered->options->first()->id, 'user_id' => $this->admin->id]);
    $closed->update(['created_at' => now()->addMinute()]); // newest, but closed

    $html = $this->actingAs($this->student)->get(route('polls.index'))->assertOk()
        ->assertSee('Closes in 2 days')
        ->assertSee('Closed · nobody voted')
        ->assertSee('Most votes')
        ->assertSee('Tap an option to vote.')
        ->getContent();

    expect(strpos($html, 'Open polls'))->toBeLessThan(strpos($html, 'New question?'))
        ->and(strpos($html, 'New question?'))->toBeLessThan(strpos($html, 'Closed polls'))
        ->and(strpos($html, 'Closed polls'))->toBeLessThan(strpos($html, 'Old question?'));
});
