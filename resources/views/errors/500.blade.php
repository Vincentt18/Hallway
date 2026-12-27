@include('errors.layout', [
    'code' => '500',
    'title' => 'Something went wrong',
    'message' => 'Sorry, Hallway ran into a problem on its side. Please try again in a moment.',
    'hint' => 'If it keeps happening, tell a teacher or the school administrator what you were doing.',
    'icon' => '⚙',
])
