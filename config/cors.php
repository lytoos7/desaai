<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS)
    |--------------------------------------------------------------------------
    |
    | API DesaAI dipakai aplikasi desa sendiri (token Bearer), bukan
    | situs pihak ketiga. Karena itu origin lintas-situs TIDAK dibuka
    | secara bawaan: isi CORS_ALLOWED_ORIGINS di .env (daftar origin
    | dipisah koma, mis. https://portal-desa.example) hanya bila ada
    | klien web resmi lain yang memang harus memanggil API ini.
    |
    */

    'paths' => ['api/*'],

    'allowed_methods' => ['*'],

    'allowed_origins' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('CORS_ALLOWED_ORIGINS', ''))
    ))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];
