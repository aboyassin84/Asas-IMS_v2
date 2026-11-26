<?php

return [

    'name' => env('APP_NAME', 'Asas IMS'),
    'company_name' => env('APP_COMPANY_NAME', 'شركة أساس'),
    'company_name_en' => env('APP_COMPANY_NAME_EN', 'Asas'),
    'warehouse_procedure_code' => env('APP_WAREHOUSE_PROCEDURE_CODE', 'WH-01'),

    'env' => env('APP_ENV', 'production'),
    'debug' => (bool) env('APP_DEBUG', false),
    'url' => env('APP_URL', 'http://localhost'),
    'timezone' => env('APP_TIMEZONE', 'Africa/Tripoli'),
    'locale' => env('APP_LOCALE', 'ar'),
    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),
    'faker_locale' => env('APP_FAKER_LOCALE', 'ar_LY'),
    'cipher' => 'AES-256-CBC',
    'key' => env('APP_KEY'),
    'previous_keys' => [
        ...array_filter(explode(',', (string) env('APP_PREVIOUS_KEYS', ''))),
    ],
    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

];
