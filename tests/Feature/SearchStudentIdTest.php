<?php

use App\Models\Post;
use App\Models\SchoolGroup;
use App\Models\User;

beforeEach(function () {
    $this->target = User::factory()->create([
        'name' => 'Maria Santos',
        'student_id' => '2024-00123',
        'status' => 'approved',
        'profile_privacy' => 'everyone',
    ]);
});

test('students cannot find people by student ID, full or partial', function (string $query) {
    $student = User::factory()->create(['status' => 'approved']);

    $this->actingAs($student)->get(route('search', ['q' => $query]))
        ->assertOk()
        ->assertDontSee('Maria Santos');
})->with(['2024-00123', '2024-001', '2024']);

test('students can still find people by name', function () {
    $student = User::factory()->create(['status' => 'approved']);

    $this->actingAs($student)->get(route('search', ['q' => 'Santos']))->assertSee('Maria Santos');
});

test('teachers and admins can find people by student ID', function (string $role) {
    $staff = User::factory()->create(['role' => $role, 'status' => 'approved']);

    $this->actingAs($staff)->get(route('search', ['q' => '2024-001']))->assertSee('Maria Santos');
})->with(['teacher', 'admin']);

test('% and _ in a search are matched literally, not as wildcards', function (string $query) {
    $student = User::factory()->create(['status' => 'approved']);
    SchoolGroup::create(['owner_id' => $student->id, 'name' => 'Chess Club', 'type' => 'club', 'is_private' => false]);
    Post::create(['user_id' => $student->id, 'body' => 'Plain post', 'visibility' => 'public']);

    $this->actingAs($student)->get(route('search', ['q' => $query]))
        ->assertOk()
        ->assertDontSee('Maria Santos')
        ->assertDontSee('Chess Club')
        ->assertDontSee('Plain post');
})->with(['%', '_', '!%']);

test('a search for text containing % finds it', function () {
    $student = User::factory()->create(['status' => 'approved']);
    Post::create(['user_id' => $student->id, 'body' => 'Grades went up 100% this term', 'visibility' => 'public']);
    Post::create(['user_id' => $student->id, 'body' => 'Grades went up 1000 points', 'visibility' => 'public']);

    $this->actingAs($student)->get(route('search', ['q' => '100%']))
        ->assertSee('Grades went up 100% this term')
        ->assertDontSee('1000 points');
});
