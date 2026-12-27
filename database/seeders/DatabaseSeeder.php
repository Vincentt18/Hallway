<?php

namespace Database\Seeders;

use App\Models\BannedWord;
use App\Models\Comment;
use App\Models\Event;
use App\Models\GroupMember;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\Post;
use App\Models\SchoolGroup;
use App\Models\SchoolRoster;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Demo data seeding is disabled in production.');

            return;
        }
        for ($i = 1; $i <= 27; $i++) {
            SchoolRoster::create([
                'student_id' => 'STU-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'name' => 'Imported Student '.$i,
                'grade' => 'Grade '.(($i % 6) + 7),
                'section' => fake()->randomElement(['A', 'B', 'C', 'D']),
            ]);
        }
        $admin = User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@school.test',
            'student_id' => 'ADM-001',
            'role' => 'admin',
            'status' => 'approved',
            'password' => Hash::make('password'),
        ]);

        $teachers = collect();
        for ($i = 1; $i <= 3; $i++) {
            $teachers->push(User::factory()->create([
                'name' => fake()->name(),
                'email' => "teacher{$i}@school.test",
                'student_id' => 'TCH-'.str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                'role' => 'teacher',
                'status' => 'approved',
                'password' => Hash::make('password'),
            ]));
        }

        $students = collect();
        for ($i = 1; $i <= 30; $i++) {
            $students->push(User::factory()->create([
                'name' => fake()->name(),
                'email' => "student{$i}@school.test",
                'student_id' => 'STU-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'role' => 'student',
                'status' => $i <= 27 ? 'approved' : 'pending',
                'password' => Hash::make('password'),
                'grade' => 'Grade '.fake()->numberBetween(7, 12),
                'section' => fake()->randomElement(['A', 'B', 'C', 'D']),
            ]));
        }

        $group = SchoolGroup::create([
            'owner_id' => $teachers->first()->id,
            'name' => 'Campus Science Club',
            'description' => 'Experiments, events, and discoveries for curious students.',
            'type' => 'club',
            'is_private' => false,
        ]);
        // The owner is a member too, as when a teacher creates a group in the app.
        GroupMember::create([
            'group_id' => $group->id,
            'user_id' => $group->owner_id,
            'role' => 'owner',
            'status' => 'approved',
        ]);

        foreach ($students->take(12) as $student) {
            GroupMember::create([
                'group_id' => $group->id,
                'user_id' => $student->id,
                'role' => 'member',
                'status' => 'approved',
            ]);
        }

        $post = Post::create([
            'user_id' => $teachers->first()->id,
            'body' => 'Welcome to Hallway! Please review the school rules and make this community kind and safe.',
            'visibility' => 'public',
            'is_announcement' => true,
            'is_pinned' => true,
        ]);

        Comment::create([
            'post_id' => $post->id,
            'user_id' => $students->first()->id,
            'body' => 'Thanks! Excited to be here.',
        ]);

        foreach ($students->take(8) as $student) {
            Post::create([
                'user_id' => $student->id,
                'body' => fake()->randomElement([
                    'Study group tonight in the library!',
                    'Our art exhibit looks amazing.',
                    'Does anyone have notes from today?',
                    'Great game today, team!',
                ]),
                'visibility' => 'public',
            ]);
        }

        Event::create([
            'creator_id' => $admin->id,
            'title' => 'Foundation Day Celebration',
            'description' => 'A whole-school celebration with performances and exhibits.',
            'location' => 'School Gymnasium',
            'starts_at' => now()->addDays(10)->setTime(9, 0),
            'ends_at' => now()->addDays(10)->setTime(15, 0),
        ]);

        $poll = Poll::create([
            'created_by' => $admin->id,
            'question' => 'Which club fair event should we add?',
            'closes_at' => now()->addDays(7),
        ]);

        foreach (['Talent Showcase', 'Food Bazaar', 'Esports Tournament'] as $option) {
            PollOption::create(['poll_id' => $poll->id, 'label' => $option]);
        }

        foreach (['idiot', 'stupid', 'bitch', 'crap'] as $word) {
            BannedWord::create(['word' => $word, 'severity' => 'block']);
        }

        Setting::insert([
            ['key' => 'school_name', 'value' => 'Riverside Senior School', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'theme_color', 'value' => '#4F46E5', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'registration_open', 'value' => '1', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }
}
