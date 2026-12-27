<?php

/*
 * The app's own dialogs (resources/js/dialog.js) replace the browser's plain pop-ups, which
 * can't be styled and look out of place.
 */

test('scripts use the app\'s dialogs, not window.alert, confirm or prompt', function () {
    $offenders = collect(glob(resource_path('js/*.js')))
        ->reject(fn ($file) => basename($file) === 'dialog.js')
        ->filter(fn ($file) => preg_match('/\b(window\.)?(alert|confirm|prompt)\s*\(/', file_get_contents($file)))
        ->map(fn ($file) => basename($file))
        ->values();

    expect($offenders->all())->toBe([]);
});

test('confirmations whose first word is not the action name their button', function () {
    // "Hand this group over?" and "Cancel this event?" would otherwise get a "Hand" button,
    // or a "Cancel" button next to the dialog's own Cancel.
    expect(file_get_contents(resource_path('views/groups/edit.blade.php')))->toContain('data-confirm-button="Hand it over"')
        ->and(file_get_contents(resource_path('views/events/edit.blade.php')))->toContain("'Cancel event'")->toContain("'Keep it'");
});

test('the report script only listens to report buttons, not admin report cards', function () {
    expect(file_get_contents(resource_path('js/reports.js')))->toContain("querySelectorAll('button[data-report][data-report-id]')");
});
