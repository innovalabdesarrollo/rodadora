<?php

declare(strict_types=1);

$autoload = dirname(__DIR__) . '/vendor/autoload.php';
if (is_file($autoload)) {
    require $autoload;
}

spl_autoload_register(static function (string $class): void {
    $prefix = 'Rodadora\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $path = __DIR__ . '/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($path)) {
        require $path;
    }
});

$configPath = dirname(__DIR__) . '/config/env.php';
if (is_file($configPath)) {
    $cfg = require $configPath;
    $tz = $cfg['app']['timezone'] ?? 'America/Ciudad_Juarez';
    date_default_timezone_set($tz);
}
