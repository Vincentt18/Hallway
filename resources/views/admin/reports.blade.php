<x-app-layout :title="'Reports'">
    <div class="mx-auto max-w-5xl">
        <span class="text-xs font-bold text-primary-600 dark:text-primary-300">ADMINISTRATION</span>
        <h1 class="mt-1 text-2xl font-bold">Reports</h1>

        @if($errors->any())
            <div class="mt-4 rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $errors->first() }}</div>
        @endif

        <div class="mt-5 space-y-3">
            @forelse($reports as $report)
                @php
                    $content = $report->reportable;
                    $type = [
                        'LostFoundItem' => 'Lost & found',
                        'SchoolGroup' => 'Group',
                        'GroupFile' => 'Group file',
                        'Question' => 'Question to a teacher',
                        'TutoringPost' => 'Tutoring',
                    ][class_basename($report->reportable_type)] ?? class_basename($report->reportable_type);
                    $deleted = $content && method_exists($content, 'trashed') && $content->trashed();
                    $owner = $report->contentOwner();
                @endphp
                <article class="rounded-2xl bg-white p-5 shadow-sm dark:bg-slate-900" data-report="{{ $report->id }}">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="font-bold {{ $report->status === 'open' ? 'text-rose-600 dark:text-rose-400' : 'text-slate-500 dark:text-slate-400' }}">{{ ucfirst($report->status) }}</span>
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 font-bold dark:bg-slate-800">{{ $type }}</span>
                                <span class="text-slate-500 dark:text-slate-400">{{ $report->created_at->diffForHumans() }}</span>
                            </div>
                            <h2 class="mt-1 font-bold">{{ $report->reason }}</h2>
                            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $report->details ?: 'No details provided.' }}</p>
                            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Reported by {{ $report->reporter?->name ?? 'a deleted user' }}</p>

                            {{-- What was reported --}}
                            <div class="mt-3 rounded-xl border border-slate-100 bg-slate-50 p-3 text-sm dark:border-slate-800 dark:bg-slate-800/50" data-reported-content>
                                @if(! $content)
                                    <p class="italic text-slate-500 dark:text-slate-400">This content has been permanently deleted.</p>
                                @else
                                    <p class="text-xs text-slate-500 dark:text-slate-400">
                                        @if($content instanceof \App\Models\User)
                                            User account
                                        @elseif($owner)
                                            <a href="{{ route('profile.show', $owner) }}" class="font-semibold text-slate-700 hover:text-primary-600 dark:text-slate-200 dark:hover:text-primary-300">{{ $owner->name }}</a>
                                        @else
                                            Deleted user
                                        @endif
                                        @if($content instanceof \App\Models\Post && $content->group)
                                            · in {{ $content->group->name }}
                                        @elseif($content instanceof \App\Models\Comment && $content->post)
                                            · comment on {{ $content->post->author?->name ?? 'a deleted user' }}’s post
                                        @elseif($content instanceof \App\Models\Message)
                                            · private message
                                        @elseif($content instanceof \App\Models\LostFoundItem)
                                            · Lost & found post
                                        @elseif($content instanceof \App\Models\Event)
                                            · organised this event
                                        @elseif($content instanceof \App\Models\SchoolGroup)
                                            · owns this group
                                        @elseif($content instanceof \App\Models\GroupFile)
                                            · shared a file in {{ $content->group?->name ?? 'a deleted group' }}
                                        @elseif($content instanceof \App\Models\Question)
                                            · asked {{ $content->teacher->name }}{{ $content->is_anonymous ? ' (anonymously)' : '' }}{{ $content->isAnswered() ? ', answered' : ', not answered yet' }}
                                        @elseif($content instanceof \App\Models\TutoringPost)
                                            · {{ strtolower($content->headline()) }}
                                        @endif
                                        @if($deleted)
                                            <span class="ml-1 rounded-full bg-rose-100 px-2 py-0.5 font-bold text-rose-700">Deleted</span>
                                        @elseif($content instanceof \App\Models\Post && $content->isHidden())
                                            <span class="ml-1 rounded-full bg-amber-100 px-2 py-0.5 font-bold text-amber-800 dark:bg-amber-500/20 dark:text-amber-200" data-auto-hidden title="Closing the report without deleting the post shows it again">Hidden automatically · {{ $content->hidden_at->diffForHumans() }}</span>
                                        @endif
                                    </p>

                                    @if($content instanceof \App\Models\User)
                                        <p class="mt-1">
                                            @if($content->trashed())
                                                <span class="font-semibold">{{ $content->name }}</span>
                                            @else
                                                <a href="{{ route('profile.show', $content) }}" class="font-semibold hover:text-primary-600 dark:hover:text-primary-300">{{ $content->name }}</a>
                                            @endif
                                            <span class="text-xs text-slate-500 dark:text-slate-400">· {{ ucfirst($content->role) }} · {{ ucfirst($content->status) }}</span>
                                        </p>
                                        @if($content->bio)<p class="mt-1 whitespace-pre-wrap break-words text-slate-600 dark:text-slate-300">{{ $content->bio }}</p>@endif
                                    @elseif($content instanceof \App\Models\LostFoundItem || $content instanceof \App\Models\Event || $content instanceof \App\Models\SchoolGroup || $content instanceof \App\Models\GroupFile)
                                        @php
                                            $name = $content->title ?? $content->name;
                                            $link = $deleted ? null : match (true) {
                                                $content instanceof \App\Models\LostFoundItem => route('lost-found.index', ['status' => $content->status]).'#item-'.$content->id,
                                                $content instanceof \App\Models\Event => route('events.show', $content),
                                                $content instanceof \App\Models\SchoolGroup => route('groups.show', $content),
                                                default => route('groups.files.download', $content),
                                            };
                                        @endphp
                                        <p class="mt-1 font-semibold">
                                            @if($link)<a href="{{ $link }}" class="hover:text-primary-600 dark:hover:text-primary-300">{{ $name }}</a>@else{{ $name }}@endif
                                        </p>
                                        @if($content->description ?? null)
                                            <p class="mt-1 line-clamp-6 whitespace-pre-wrap break-words text-slate-700 dark:text-slate-200">{{ $content->description }}</p>
                                        @endif
                                        @if($content instanceof \App\Models\GroupFile)
                                            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ Number::fileSize($content->size) }} · {{ $content->mime_type }}</p>
                                        @elseif(($content->photo ?? $content->cover ?? null))
                                            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Photo attached</p>
                                        @endif
                                    @else
                                        @if($content->body)
                                            <p class="mt-1 whitespace-pre-wrap break-words text-slate-700 dark:text-slate-200">{{ $content->body }}</p>
                                        @endif
                                        @if($content instanceof \App\Models\Question && $content->answer)
                                            <p class="mt-1 whitespace-pre-wrap break-words text-xs text-slate-500 dark:text-slate-400">Answer: {{ $content->answer }}</p>
                                        @endif
                                        @if($content instanceof \App\Models\Post && $content->link)
                                            <p class="mt-1 break-all text-xs text-slate-500 dark:text-slate-400">Link: {{ $content->link }}</p>
                                        @endif
                                        @if($content instanceof \App\Models\Post && $content->images->isNotEmpty())
                                            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $content->images->count() }} {{ Str::plural('image', $content->images->count()) }} attached</p>
                                        @elseif($content instanceof \App\Models\Message && $content->image)
                                            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Image attached</p>
                                        @endif
                                    @endif
                                @endif
                            </div>

                            @if($report->status !== 'open' && $report->reviewer)
                                <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">Reviewed by {{ $report->reviewer->name }}</p>
                            @endif
                            @if($report->response)
                                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400" data-report-response>Reply sent: “{{ $report->response }}”</p>
                            @endif
                        </div>

                        <form method="POST" action="{{ route('admin.reports.update',$report) }}" class="grid gap-2">
                            @csrf @method('PATCH')
                            <select name="status" aria-label="Report status" class="rounded-lg border-slate-200 text-xs dark:border-slate-700 dark:bg-slate-800">
                                <option value="open" @selected($report->status==='open')>Open</option>
                                <option value="dismissed" @selected($report->status==='dismissed')>Dismiss</option>
                                <option value="resolved" @selected($report->status==='resolved')>Resolve</option>
                            </select>
                            <select name="action" aria-label="Action to take" class="rounded-lg border-slate-200 text-xs dark:border-slate-700 dark:bg-slate-800">
                                <option value="none">No action</option>
                                @if($content && ! $deleted)
                                    <option value="delete_content">{{ $content instanceof \App\Models\User ? 'Delete account' : 'Delete content' }}</option>
                                @endif
                                @if($owner)
                                    <option value="warn">Warn user</option>
                                    <option value="suspend">Suspend user</option>
                                    <option value="ban">Ban user</option>
                                @endif
                            </select>
                            @if($report->status === 'open')
                                {{-- What the person who reported it is told when the report is closed. --}}
                                <select name="reply" aria-label="Reply to the person who reported it" data-reply-select class="max-w-56 rounded-lg border-slate-200 text-xs dark:border-slate-700 dark:bg-slate-800">
                                    <option value="">Standard reply</option>
                                    @foreach(config('moderation.replies') as $key => $text)
                                        <option value="{{ $key }}" title="{{ $text }}">{{ Str::limit($text, 38) }}</option>
                                    @endforeach
                                    <option value="custom">Write my own…</option>
                                </select>
                                <textarea name="reply_text" rows="2" maxlength="500" aria-label="Your own reply" placeholder="Your own reply (with “Write my own”)" class="max-w-56 rounded-lg border-slate-200 text-xs dark:border-slate-700 dark:bg-slate-800"></textarea>
                            @endif
                            <button class="rounded-lg bg-primary-500 px-3 py-2 text-xs font-bold text-white">Apply</button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="rounded-2xl bg-white p-8 text-center text-sm text-slate-500 dark:bg-slate-900 dark:text-slate-400">No reports.</div>
            @endforelse
        </div>

        <div class="mt-5">{{ $reports->links() }}</div>
    </div>
</x-app-layout>
