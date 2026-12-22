<?php

use App\Filament\Support\Uploads;

// Only what differs from Livewire's own settings. Videos do not pass here; see VideoUploadController.
return [
    'temporary_file_upload' => [
        'disk' => 'local',
        // Each form sets its own lower limit.
        'rules' => ['required', 'file', 'max:'.Uploads::MATERIAL_KILOBYTES],
        'directory' => null,
        'middleware' => null,
        'preview_mimes' => ['png', 'jpg', 'jpeg', 'webp'],
        'max_upload_time' => 60,
        'cleanup' => true,
    ],
];
