@php
    $privacyChoices = [
        'profile_privacy' => [
            'legend' => 'Who can see my profile',
            'options' => [
                'everyone' => ['Everyone at school', 'Anyone signed in can open your profile and see your bio.'],
                'friends' => ['Friends only', 'Only your friends can open your profile. Others can still send you a friend request.'],
                'only_me' => ['Only me', 'Nobody else can open your profile.'],
            ],
        ],
        'message_privacy' => [
            'legend' => 'Who can message me',
            'options' => [
                'everyone' => ['Everyone at school', 'Anyone can start a chat with you.'],
                'friends' => ['Friends only', 'Only people you have accepted as friends.'],
                'none' => ['No one', 'Nobody can start a new chat with you.'],
            ],
        ],
    ];
@endphp
<section id="privacy" class="scroll-mt-24 rounded-2xl bg-white p-5 shadow-sm sm:p-6 dark:bg-slate-900">
    <header>
        <h2 class="text-lg font-bold">Privacy</h2>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Your name and photo still show next to your posts and comments, which follow each post's own setting.</p>
    </header>

    <form method="post" action="{{ route('profile.update') }}" class="mt-5 space-y-6">
        @csrf
        @method('patch')

        @foreach($privacyChoices as $field => $choice)
            <fieldset>
                <legend class="text-sm font-semibold text-slate-700 dark:text-slate-200">{{ $choice['legend'] }}</legend>
                <div class="mt-2 grid gap-2 sm:grid-cols-3">
                    @foreach($choice['options'] as $value => [$title, $hint])
                        <label class="flex cursor-pointer gap-3 rounded-xl border border-slate-200 p-3 hover:bg-slate-50 has-[:checked]:border-primary-500 has-[:checked]:bg-primary-50 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-primary-500 dark:border-slate-700 dark:hover:bg-slate-800 dark:has-[:checked]:border-primary-400 dark:has-[:checked]:bg-primary-500/10">
                            <input type="radio" name="{{ $field }}" value="{{ $value }}" @checked(old($field, $user->{$field}) === $value) class="mt-0.5 border-slate-300 text-primary-500 focus:ring-primary-500 dark:border-slate-600 dark:bg-slate-800 dark:text-primary-400">
                            <span>
                                <span class="block text-sm font-semibold">{{ $title }}</span>
                                <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">{{ $hint }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                <x-input-error class="mt-2" :messages="$errors->get($field)" />
            </fieldset>
        @endforeach

        <div class="flex justify-end">
            <button type="submit" class="rounded-xl bg-primary-500 px-5 py-2.5 text-sm font-bold text-white hover:bg-primary-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900">Save privacy</button>
        </div>
    </form>
</section>
