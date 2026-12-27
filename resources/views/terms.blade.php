<x-guest-layout title="Terms and rules">
    <h1 class="text-2xl font-bold">{{ config('app.name') }} Terms and Rules</h1>
    <ul class="mt-5 space-y-3 text-sm leading-6 text-slate-600 dark:text-slate-300">
        <li>Use respectful, age-appropriate language and protect everyone's privacy.</li>
        <li>Do not share personal information, harassment, threats, or harmful content.</li>
        <li>Use the report tools to help moderators respond to unsafe content.</li>
        <li>Admin activity may be logged when moderation or safety is involved.</li>
    </ul>
    <a href="{{ route('register') }}" class="mt-6 inline-flex rounded-xl bg-primary-500 px-5 py-3 text-sm font-semibold text-white">Back to registration</a>
</x-guest-layout>
