<?php

return [
    // Where the nightly copies of the database are kept. Outside the code folder, and never reachable by an address.
    'path' => env('BACKUPS_PATH') ?: storage_path('app/private/backups'),
];
