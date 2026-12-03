<?php

return [
    'version' => '1.10.0',
    'tracking_url' => env('ASETRA_TRACKING_URL'),
    'government' => 'PEMERINTAH DAERAH KABUPATEN SUBANG',
    'captcha' => env('CAPTCHA_DRIVER', 'math'),
    'turnstile_site' => env('TURNSTILE_SITE_KEY'),
    'turnstile_secret' => env('TURNSTILE_SECRET_KEY'),
    'turnstile_hostname' => env('TURNSTILE_HOSTNAME')
];
