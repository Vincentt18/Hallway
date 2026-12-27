@php
    $isMe = auth()->id() === $user->id;
    // Staff have no grade or section; say what they are instead of showing an empty "·".
    $subtitle = match ($user->role) {
        'admin' => 'Administrator',
        'teacher' => 'Teacher',
        default => collect([$user->grade, $user->section ? 'Section '.$user->section : null])->filter()->implode(' · '),
    };
@endphp
<x-app-layout :title="$user->name">
    <x-page width="narrow" :back="route('dashboard')" back-history>
        <section class="overflow-hidden rounded-2xl bg-white shadow-sm dark:bg-slate-900">
            @if($user->cover)<img src="{{ \App\Support\Media::url($user->cover) }}" alt="{{ $user->name }} cover photo" class="h-48 w-full object-cover">@else<div class="h-48 bg-gradient-to-r from-indigo-100 to-teal-100 dark:from-indigo-950 dark:to-teal-950"></div>@endif
            <div class="-mt-10 px-6 pb-6">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <x-avatar :user="$user" size="xl" class="border-4 border-white dark:border-slate-900" />
                    @if($isMe)
                        <a href="{{ route('profile.edit') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold hover:bg-slate-50 dark:border-slate-700 dark:hover:bg-slate-800"><x-icon name="edit" class="h-4 w-4" />Edit profile</a>
                    @endif
                </div>
                <h1 class="mt-3 text-2xl font-bold">{{ $user->name }}</h1>
                @if($subtitle)<p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ $subtitle }}</p>@endif
                @if($user->bio)<p class="mt-3 whitespace-pre-line text-sm text-slate-700 dark:text-slate-200">{{ $user->bio }}</p>@endif

                <dl class="mt-4 flex flex-wrap gap-x-6 gap-y-1 text-sm">
                    @foreach(['posts' => 'post', 'friends' => 'friend', 'groups' => 'group'] as $key => $word)
                        <div class="flex gap-1"><dt class="sr-only">{{ ucfirst($key) }}</dt><dd><span class="font-bold">{{ $stats[$key] }}</span> <span class="text-slate-600 dark:text-slate-300">{{ Str::plural($word, $stats[$key]) }}</span></dd></div>
                    @endforeach
                </dl>

                @if($isMe && (! $user->bio || ! $user->avatar))
                    {{-- Gentle nudges while the profile is still bare; each opens Settings. --}}
                    <div class="mt-4 flex flex-wrap gap-2">
                        @unless($user->avatar)
                            <a href="{{ route('profile.edit') }}#profile" class="inline-flex items-center gap-1.5 rounded-xl border border-dashed border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:border-primary-400 hover:text-primary-700 dark:border-slate-600 dark:text-slate-200 dark:hover:text-primary-300"><x-icon name="camera" class="h-4 w-4" />Add a profile photo</a>
                        @endunless
                        @unless($user->bio)
                            <a href="{{ route('profile.edit') }}#bio" class="inline-flex items-center gap-1.5 rounded-xl border border-dashed border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:border-primary-400 hover:text-primary-700 dark:border-slate-600 dark:text-slate-200 dark:hover:text-primary-300"><x-icon name="edit" class="h-4 w-4" />Add a bio</a>
                        @endunless
                    </div>
                @endif

                @unless($isMe)
                    <div class="mt-4 flex flex-wrap items-center gap-2">
                        <x-friend-button :user="$user" />
                        @if($user->canBeMessagedBy(auth()->user()))
                            <x-message-button :user="$user" class="bg-primary-500 text-white hover:bg-primary-600" />
                        @endif
                        <button type="button" data-report="user" data-report-id="{{ $user->id }}" class="rounded-lg px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800">Report user</button>
                        <x-block-button :user="$user" />
                    </div>
                @endunless
            </div>
        </section>
        <div class="mt-5 space-y-4">
            @forelse($posts as $post)<x-post-card :post="$post" />@empty
                <div class="rounded-2xl bg-white p-8 text-center text-sm text-slate-600 dark:bg-slate-900 dark:text-slate-300">
                    @if($isMe)
                        You haven't posted yet. <a href="{{ route('dashboard') }}" class="font-semibold text-primary-700 hover:underline dark:text-primary-300">Share something on Home</a>
                    @else
                        {{ $user->name }} hasn't posted anything you can see yet.
                    @endif
                </div>
            @endforelse
            @if($posts->hasPages())<div class="mt-6">{{ $posts->links() }}</div>@endif
        </div>
    </x-page>
</x-app-layout>
