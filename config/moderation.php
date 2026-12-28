<?php

return [
    /*
     * A student's post is hidden once this many different people have reported it, until an
     * administrator reviews the reports. Posts by teachers and administrators are never
     * hidden this way. 0 turns it off.
     */
    'auto_hide_reports' => (int) env('AUTO_HIDE_REPORTS', 3),

    /*
     * Replies an administrator can send the person who reported something, when closing the
     * report. They never say who was reported or what happened to them.
     */
    'replies' => [
        'removed' => 'We removed it. Thank you for helping keep Hallway safe.',
        'spoke' => 'We spoke with the person involved. Thank you for letting us know.',
        'no_violation' => 'We looked at it carefully and it doesn\'t break the school rules. If it keeps happening, you can block the person.',
        'duplicate' => 'Someone else already reported this, and we have dealt with it.',
        'more_info' => 'We couldn\'t find a problem. If there is more to it, please talk to a teacher or the school office.',
    ],
];
