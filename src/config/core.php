<?php

// Version of the core. Plugins declare which core versions they work with ("core" in module.json).
return [
    'version' => '1.3.0',

    // Developer mode: for writing plugins, never on a system with real customers. Only in the .env file (docs/SDK.md).
    // dev_plugins_path: a folder with plugins being written; they are used as they are, without a .zip.
    'dev' => (bool) env('CORE_DEV_MODE', false),
    'dev_plugins_path' => env('CORE_DEV_MODE', false) ? env('CORE_DEV_PLUGINS_PATH') : null,

    // texts of languages added from System → Languages (kept with the data, outside the code)
    'lang_path' => env('CORE_LANG_PATH', storage_path('app/lang')),

    // plugins uploaded as .zip from System → Plugins (kept with the data, outside the code; plugins in modules/ come with the code)
    'plugins_path' => env('CORE_PLUGINS_PATH', storage_path('app/plugins')),
    'plugin_uploads_path' => env('CORE_PLUGIN_UPLOADS_PATH', storage_path('app/plugin-uploads')),
    'plugin_max_mb' => 8,

    // virus scanner (ClamAV daemon, docker/clamav). Without it, uploaded plugins cannot be installed.
    'clamav' => ['host' => env('CLAMAV_HOST', ''), 'port' => (int) env('CLAMAV_PORT', 3310)],
];
