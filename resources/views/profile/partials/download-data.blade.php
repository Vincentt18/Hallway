<section id="your-data" class="scroll-mt-24 rounded-2xl bg-white p-5 shadow-sm sm:p-6 dark:bg-slate-900">
    <header>
        <h2 class="text-lg font-bold">Download your data</h2>
        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
            Get a copy of everything you added to Hallway as one zip file: your profile, posts,
            comments, chats, friends, groups, events, Lost &amp; found items, suggestions and your photos.
            You'll be asked for your password first.
        </p>
    </header>
    <a href="{{ route('profile.export') }}" class="mt-4 inline-flex items-center gap-2 rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:border-slate-700 dark:hover:bg-slate-800">
        <x-icon name="download" class="h-4 w-4" />Download my data
    </a>
</section>
