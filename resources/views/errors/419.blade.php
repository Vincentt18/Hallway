@php
    // Usually a form left open for a long time: the sign-in session behind it ran out. Only
    // forms get this error, so the page before is the form itself (often the same address).
    $back = url()->previous() ?: '/';
@endphp
@include('errors.layout', [
    'code' => '419',
    'title' => 'This page timed out',
    'message' => 'The page was open for a long time, so for your safety it expired before you sent it. Go back, reload the page and try again.',
    'hint' => 'If you were writing something long, copy it before reloading so you don\'t lose it.',
    'icon' => '⏱',
    'actions' => [
        ['label' => 'Go back and try again', 'href' => $back],
        ['label' => 'Return home', 'href' => '/'],
    ],
])
