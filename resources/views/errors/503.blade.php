@include('errors.layout', [
    'code' => '503',
    'title' => 'Hallway is being updated',
    'message' => 'We\'re making some improvements. This usually takes only a few minutes, and nothing you posted is lost.',
    'icon' => '🛠',
    'actions' => [['label' => 'Try again', 'href' => request()->fullUrl()]],
])
