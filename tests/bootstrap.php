<?php

// PHPUnit applies force="true" values before running this bootstrap. Synchronize
// $_SERVER as well: Dotenv can prefer inherited server values over getenv().
foreach ([
    'APP_ENV', 'APP_RUNNING_IN_CONSOLE', 'APP_MAINTENANCE_DRIVER', 'CAPTCHA_DRIVER',
    'BCRYPT_ROUNDS', 'BROADCAST_CONNECTION', 'CACHE_STORE', 'DB_CONNECTION',
    'DB_DATABASE', 'DB_URL', 'MAIL_MAILER', 'QUEUE_CONNECTION', 'SESSION_DRIVER',
    'PULSE_ENABLED', 'TELESCOPE_ENABLED', 'NIGHTWATCH_ENABLED',
] as $name) {
    $value = getenv($name);
    if ($value !== false) {
        $_SERVER[$name] = $_ENV[$name] = $value;
    }
}

// Never load or delete the application's cached local/production configuration.
// Each PHPUnit process gets unused cache paths, including parallel test workers.
$cachePrefix = sys_get_temp_dir().DIRECTORY_SEPARATOR.'asetra-phpunit-'.bin2hex(random_bytes(16));
foreach (['APP_CONFIG_CACHE' => '.config.php', 'APP_ROUTES_CACHE' => '.routes.php'] as $name => $suffix) {
    $value = $cachePrefix.$suffix;
    putenv($name.'='.$value);
    $_SERVER[$name] = $_ENV[$name] = $value;
}
unset($name, $value, $suffix, $cachePrefix);

require dirname(__DIR__).'/vendor/autoload.php';
