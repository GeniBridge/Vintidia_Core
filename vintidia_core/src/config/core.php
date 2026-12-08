<?php

// Version of the core. Plugins declare which core versions they work with ("core" in module.json).
return [
    'version' => '1.0.0',

    // texts of languages added from System → Languages (kept with the data, outside the code)
    'lang_path' => env('CORE_LANG_PATH', storage_path('app/lang')),
];
