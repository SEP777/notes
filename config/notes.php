<?php

return [
    /*
    | Directory shared with the root task runner on the server. The app may
    | only drop request files into "requests/" and read "status/"; the
    | systemd path unit notes-tasks.path executes allow-listed jobs.
    */
    'tasks_dir' => env('NOTES_TASKS_DIR') ?: storage_path('app/server-tasks'),
];
