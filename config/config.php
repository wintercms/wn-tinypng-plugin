<?php return [

    /*
    |--------------------------------------------------------------------------
    | TinyPNG API Key
    |--------------------------------------------------------------------------
    |
    | API Key for TinyPNG, get it from https://tinypng.com/dashboard/api
    |
    */
    'apiKey' => env('TINYPNG_API_KEY', null),

    /*
    |--------------------------------------------------------------------------
    | WebP optimization
    |--------------------------------------------------------------------------
    |
    | Enable TinyPNG optimization for WebP output. Each additional resized
    | format requested by a browser can count as a separate compression.
    |
    */
    'webp' => env('TINYPNG_WEBP', false),

];
