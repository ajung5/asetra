<?php

return [
    'version' => '1.21.3',
    'soffice' => env('ASETRA_SOFFICE', 'soffice'),
    'google_maps_browser_key' => env('ASETRA_GOOGLE_MAPS_BROWSER_KEY'),
    'tracking_url' => env('ASETRA_TRACKING_URL'),
    'government' => 'PEMERINTAH DAERAH KABUPATEN SUBANG',
    'captcha' => env('CAPTCHA_DRIVER', 'turnstile'),
    'turnstile_site' => env('TURNSTILE_SITE_KEY'),
    'turnstile_secret' => env('TURNSTILE_SECRET_KEY'),
    'turnstile_hostname' => env('TURNSTILE_HOSTNAME'),
];
