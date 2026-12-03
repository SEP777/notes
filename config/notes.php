<?php

return [
    /*
    | Directory shared with the root task runner on the server. The app may
    | only drop request files into "requests/" and read "status/"; the
    | systemd path unit notes-tasks.path executes allow-listed jobs.
    */
    /*
    | Addons: one folder per addon with an addon.json (see App\Addons\Manifest).
    | Only the admin puts code there; it runs with the app's rights.
    */
    'addons_path' => env('NOTES_ADDONS_PATH') ?: base_path('addons'),

    'tasks_dir' => env('NOTES_TASKS_DIR') ?: storage_path('app/server-tasks'),
];
