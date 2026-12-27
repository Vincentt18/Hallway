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

];
