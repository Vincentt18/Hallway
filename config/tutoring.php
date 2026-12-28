<?php

/*
 * The subjects on the tutoring board. Offers and requests match when they name the same
 * subject, so people pick from this list instead of typing. Change it to suit the school.
 */
return [
    'subjects' => [
        'Math',
        'Science',
        'Biology',
        'Chemistry',
        'Physics',
        'English',
        'Filipino',
        'History',
        'Social Studies',
        'Computer / ICT',
        'Arts',
        'Music',
        'Physical Education',
        'Values Education',
        'Other',
    ],

    /** Requests and offers older than this are left out of matches (people move on). */
    'match_days' => 60,

    /** At most this many people are told about one new post, so a busy subject can't spam. */
    'match_limit' => 10,
];
