<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\Admin\EmergencyAlertController;
use App\Http\Controllers\Admin\SchoolDateController;
use App\Http\Controllers\Admin\TemporaryPasswordController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminSuggestionController;
use App\Http\Controllers\BadgeController;
use App\Http\Controllers\BannedWordController;
use App\Http\Controllers\BlockController;
use App\Http\Controllers\ClubController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\ContentFlagController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\DataExportController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\FriendController;
use App\Http\Controllers\GroupTaskController;
use App\Http\Controllers\LostFoundController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PollController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProfileViewController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SchoolGroupController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SuggestionController;
use App\Http\Controllers\TutoringController;
use App\Http\Controllers\WrapUpController;
use App\Models\Event;
use App\Models\SchoolGroup;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : view('welcome');
});

Route::get('/dashboard', function () {
    return app(FeedController::class)->index(request());
})->middleware(['auth', 'approved', 'verified'])->name('dashboard');

Route::get('/account/pending', function () {
    abort_unless(auth()->check(), 401);

    return view('auth.pending');
})->middleware(['auth', 'approved'])->name('account.pending');

Route::view('/account/restricted', 'auth.restricted')->name('account.restricted');

Route::get('/terms', fn () => view('terms'))->name('terms');

Route::middleware(['auth', 'approved', 'verified', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/users', [AdminController::class, 'users'])->name('users');
    Route::patch('/users/{user}', [AdminController::class, 'updateUser'])->name('users.update');
    Route::delete('/users/{user}', [AdminController::class, 'deleteUser'])->name('users.delete');
    Route::post('/users/{user}/temporary-password', [TemporaryPasswordController::class, 'store'])->middleware('throttle:20,1,temporary-passwords')->name('users.temporary-password');
    Route::post('/users/import', [AdminController::class, 'importUsers'])->name('users.import');
    Route::get('/reports', [AdminController::class, 'reports'])->name('reports');
    Route::patch('/reports/{report}', [AdminController::class, 'updateReport'])->name('reports.update');
    Route::get('/flags', [ContentFlagController::class, 'index'])->name('flags');
    Route::patch('/flags/{flag}', [ContentFlagController::class, 'update'])->name('flags.update');
    Route::get('/posts', [AdminController::class, 'posts'])->name('posts');
    Route::delete('/posts/{post}', [AdminController::class, 'deletePost'])->name('posts.delete');
    Route::get('/groups', fn () => view('admin.groups', ['groups' => SchoolGroup::with('owner')->withCount('members')->latest()->paginate(20)]))->name('groups');
    Route::get('/events', fn () => view('admin.events', ['events' => Event::with('creator')->withCount('rsvps')->latest('starts_at')->paginate(20)]))->name('events');
    Route::get('/banned-words', [BannedWordController::class, 'index'])->name('banned-words');
    Route::post('/banned-words', [BannedWordController::class, 'store'])->name('banned-words.store');
    Route::delete('/banned-words/{word}', [BannedWordController::class, 'destroy'])->name('banned-words.delete');
    Route::get('/suggestions', [AdminSuggestionController::class, 'index'])->name('suggestions');
    Route::patch('/suggestions/{suggestion}', [AdminSuggestionController::class, 'update'])->name('suggestions.update');
    Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs');
    Route::get('/settings', [AdminController::class, 'settings'])->name('settings');
    Route::post('/school-dates', [SchoolDateController::class, 'store'])->name('school-dates.store');
    Route::delete('/school-dates/{date}', [SchoolDateController::class, 'destroy'])->name('school-dates.destroy');
    Route::post('/emergency-alert', [EmergencyAlertController::class, 'store'])->name('emergency-alert.store');
    Route::delete('/emergency-alert', [EmergencyAlertController::class, 'destroy'])->name('emergency-alert.destroy');
    Route::patch('/settings', [AdminController::class, 'updateSettings'])->name('settings.update');
});

Route::middleware(['auth', 'approved', 'verified'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->middleware('throttle:10,1,profile-updates')->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/profile/export', [DataExportController::class, 'download'])->middleware(['password.confirm', 'throttle:5,60,data-export'])->name('profile.export');
    Route::get('/profiles/{user}', [ProfileViewController::class, 'show'])->name('profile.show');
});

Route::middleware(['auth', 'approved', 'verified'])->group(function () {
    Route::post('/users/{user}/block', [BlockController::class, 'store'])->middleware('throttle:20,1,blocks')->name('users.block');
    Route::delete('/users/{user}/block', [BlockController::class, 'destroy'])->name('users.unblock');
    Route::post('/reports', [ReportController::class, 'store'])->middleware('throttle:10,1,reports')->name('reports.store');
    Route::post('/posts', [PostController::class, 'store'])->middleware('throttle:10,1,posts')->name('posts.store');
    Route::get('/posts/{post}', [PostController::class, 'show'])->name('posts.show');
    Route::patch('/posts/{post}', [PostController::class, 'update'])->name('posts.update');
    Route::get('/post-images/{image}', [PostController::class, 'image'])->name('posts.image');
    Route::delete('/posts/{post}', [PostController::class, 'destroy'])->name('posts.destroy');
    Route::post('/posts/{post}/like', [PostController::class, 'toggleLike'])->middleware('throttle:60,1,likes')->name('posts.like');
    Route::patch('/posts/{post}/publish-now', [PostController::class, 'publishNow'])->name('posts.publish-now');
    Route::post('/posts/{post}/pin', [PostController::class, 'pin'])->middleware('throttle:30,1,pins')->name('posts.pin');
    Route::post('/posts/{post}/save', [PostController::class, 'toggleSave'])->middleware('throttle:60,1,saves')->name('posts.save');
    Route::get('/saved', [PostController::class, 'saved'])->name('saved.index');
    Route::get('/wrap-up/{year?}', WrapUpController::class)->whereNumber('year')->name('wrap-up');
    Route::get('/posts/{post}/comments', [CommentController::class, 'index'])->name('posts.comments.index');
    Route::post('/posts/{post}/comments', [CommentController::class, 'store'])->middleware('throttle:30,1,comments')->name('posts.comments.store');
    Route::patch('/comments/{comment}', [CommentController::class, 'update'])->middleware('throttle:30,1,comments')->name('comments.update');
    Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');

    Route::get('/friends', [FriendController::class, 'index'])->name('friends.index');
    Route::post('/friends/{user}', [FriendController::class, 'send'])->middleware('throttle:10,1,friend-requests')->name('friends.send');
    Route::patch('/friendships/{friendship}/{status}', [FriendController::class, 'respond'])->name('friendships.respond');
    Route::delete('/friends/{user}', [FriendController::class, 'remove'])->middleware('throttle:10,1,friend-requests')->name('friends.remove');

    Route::get('/badges', BadgeController::class)->middleware('throttle:30,1,badges')->name('badges');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/dropdown', [NotificationController::class, 'dropdown'])->name('notifications.dropdown');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');
    Route::get('/notifications/{notification}/open', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::get('/search', SearchController::class)->name('search');

    Route::get('/messages', [ConversationController::class, 'index'])->name('messages.index');
    Route::post('/messages/direct/{user}', [ConversationController::class, 'direct'])->middleware('throttle:20,1,dm-open')->name('messages.direct');
    Route::get('/messages/{conversation}', [ConversationController::class, 'show'])->name('messages.show');
    Route::get('/messages/{conversation}/fetch', [MessageController::class, 'fetch'])->name('messages.fetch');
    Route::post('/messages/{conversation}', [MessageController::class, 'store'])->middleware('throttle:30,1,messages')->name('messages.store');
    Route::get('/messages/images/{message}', [MessageController::class, 'image'])->name('messages.image');

    Route::get('/groups', [SchoolGroupController::class, 'index'])->name('groups.index');
    Route::get('/clubs', ClubController::class)->name('clubs.index');
    Route::get('/groups/create', [SchoolGroupController::class, 'create'])->name('groups.create');
    Route::post('/groups', [SchoolGroupController::class, 'store'])->middleware('throttle:10,1,creations')->name('groups.store');
    Route::get('/groups/{group}', [SchoolGroupController::class, 'show'])->name('groups.show');
    Route::get('/groups/{group}/edit', [SchoolGroupController::class, 'edit'])->name('groups.edit');
    Route::patch('/groups/{group}', [SchoolGroupController::class, 'update'])->name('groups.update');
    Route::delete('/groups/{group}', [SchoolGroupController::class, 'destroy'])->name('groups.destroy');
    Route::post('/groups/{group}/join', [SchoolGroupController::class, 'join'])->middleware('throttle:20,1,group-joins')->name('groups.join');
    Route::delete('/groups/{group}/leave', [SchoolGroupController::class, 'leave'])->name('groups.leave');
    Route::patch('/groups/{group}/officers', [SchoolGroupController::class, 'officer'])->name('groups.officers.update');
    Route::post('/groups/{group}/transfer', [SchoolGroupController::class, 'transfer'])->name('groups.transfer');
    Route::patch('/groups/{group}/members/{member}/approve', [SchoolGroupController::class, 'approveMember'])->name('groups.members.approve');
    Route::delete('/groups/{group}/members/{member}', [SchoolGroupController::class, 'rejectMember'])->name('groups.members.reject');
    Route::post('/groups/{group}/files', [SchoolGroupController::class, 'upload'])->middleware('throttle:10,1,uploads')->name('groups.files.store');
    Route::get('/group-files/{file}', [SchoolGroupController::class, 'downloadFile'])->name('groups.files.download');
    Route::delete('/group-files/{file}', [SchoolGroupController::class, 'deleteFile'])->name('groups.files.destroy');
    Route::post('/groups/{group}/tasks', [GroupTaskController::class, 'store'])->middleware('throttle:30,1,group-tasks')->name('groups.tasks.store');
    Route::patch('/group-tasks/{task}', [GroupTaskController::class, 'toggle'])->middleware('throttle:60,1,group-tasks')->name('groups.tasks.toggle');
    Route::delete('/group-tasks/{task}', [GroupTaskController::class, 'destroy'])->name('groups.tasks.destroy');

    Route::get('/events', [EventController::class, 'index'])->name('events.index');
    Route::get('/events/create', [EventController::class, 'create'])->name('events.create');
    Route::post('/events', [EventController::class, 'store'])->middleware('throttle:10,1,creations')->name('events.store');
    Route::get('/events/{event}', [EventController::class, 'show'])->name('events.show');
    Route::get('/events/{event}/edit', [EventController::class, 'edit'])->name('events.edit');
    Route::patch('/events/{event}', [EventController::class, 'update'])->name('events.update');
    Route::delete('/events/{event}', [EventController::class, 'destroy'])->name('events.destroy');
    Route::post('/events/{event}/rsvp', [EventController::class, 'rsvp'])->name('events.rsvp');
    Route::get('/events/{event}/calendar.ics', [EventController::class, 'calendar'])->name('events.calendar');

    Route::get('/polls', [PollController::class, 'index'])->name('polls.index');
    Route::post('/polls', [PollController::class, 'store'])->middleware('throttle:10,1,creations')->name('polls.store');
    Route::post('/polls/{poll}/vote', [PollController::class, 'vote'])->name('polls.vote');
    Route::patch('/polls/{poll}', [PollController::class, 'update'])->name('polls.update');
    Route::post('/polls/{poll}/close', [PollController::class, 'close'])->name('polls.close');
    Route::delete('/polls/{poll}', [PollController::class, 'destroy'])->name('polls.destroy');

    Route::get('/lost-found', [LostFoundController::class, 'index'])->name('lost-found.index');
    Route::post('/lost-found', [LostFoundController::class, 'store'])->middleware('throttle:10,1,uploads')->name('lost-found.store');
    Route::patch('/lost-found/{item}/status', [LostFoundController::class, 'updateStatus'])->name('lost-found.status');
    Route::get('/lost-found/{item}/edit', [LostFoundController::class, 'edit'])->name('lost-found.edit');
    Route::patch('/lost-found/{item}', [LostFoundController::class, 'update'])->middleware('throttle:10,1,uploads')->name('lost-found.update');
    Route::delete('/lost-found/{item}', [LostFoundController::class, 'destroy'])->name('lost-found.destroy');

    Route::get('/questions', [QuestionController::class, 'index'])->name('questions.index');
    Route::post('/questions', [QuestionController::class, 'store'])->middleware('throttle:5,10,questions')->name('questions.store');
    Route::patch('/questions/{question}/answer', [QuestionController::class, 'answer'])->middleware('throttle:30,1,answers')->name('questions.answer');
    Route::delete('/questions/{question}', [QuestionController::class, 'destroy'])->name('questions.destroy');

    Route::get('/tutoring', [TutoringController::class, 'index'])->name('tutoring.index');
    Route::post('/tutoring', [TutoringController::class, 'store'])->middleware('throttle:10,10,tutoring')->name('tutoring.store');
    Route::patch('/tutoring/{post}/status', [TutoringController::class, 'updateStatus'])->name('tutoring.status');
    Route::delete('/tutoring/{post}', [TutoringController::class, 'destroy'])->name('tutoring.destroy');

    Route::get('/suggestions', [SuggestionController::class, 'index'])->name('suggestions.index');
    Route::post('/suggestions', [SuggestionController::class, 'store'])->middleware('throttle:10,1,suggestions')->name('suggestions.store');
});

require __DIR__.'/auth.php';
