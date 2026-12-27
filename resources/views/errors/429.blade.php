@php
    // Rate limits send how long to wait in Retry-After (seconds).
    $seconds = (int) (isset($exception) && method_exists($exception, 'getHeaders') ? ($exception->getHeaders()['Retry-After'] ?? 0) : 0);
    $wait = match (true) {
        $seconds <= 0 => 'a minute',
        $seconds < 60 => $seconds.' '.\Illuminate\Support\Str::plural('second', $seconds),
        default => (int) ceil($seconds / 60).' '.\Illuminate\Support\Str::plural('minute', (int) ceil($seconds / 60)),
    };
@endphp
@include('errors.layout', [
    'code' => '429',
    'title' => 'Slow down a little',
    'message' => "That was a lot of tries in a short time, so Hallway is pausing this for you. Please wait {$wait} and try again.",
    'hint' => 'This protects accounts from people guessing passwords and stops spam.',
    'icon' => '✋',
])
