<?php

// Brand of this project. Change these in .env (or here), the colours in resources/css/theme.css,
// and replace resources/views/brand/*.blade.php with the real logo (SVG) when there is one.
return [
    'name' => env('BRAND_NAME', env('APP_NAME', 'Dashboard')),
    // short line under the logo; empty = no tagline. Translations go in lang/*.json like any text.
    'tagline' => env('BRAND_TAGLINE', ''),
];
