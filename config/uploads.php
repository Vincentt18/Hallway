<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Upload Sizes
    |--------------------------------------------------------------------------
    |
    | group_file_kb: the largest file that can be shared in a group, in KB.
    |
    | request_kb: the most that can be uploaded in one go, all files of a form
    | together, in KB. 0 means no extra limit. Vercel refuses requests over
    | 4.5 MB before they reach the app, so set it to 4096 there.
    |
    */

    'group_file_kb' => (int) env('UPLOAD_GROUP_FILE_KB', 10240),

    'request_kb' => (int) env('UPLOAD_REQUEST_KB', 0),

    // "Download my data" (Settings): photos past this many MB are listed instead of included,
    // so the zip stays a size the host can send. Vercel can only send 4.5 MB, so it uses 3.
    'export_photos_mb' => (int) env('EXPORT_PHOTOS_MB', 50),

];
