<?php

declare(strict_types=1);

namespace Rodadora;

final class Cors
{
    public static function apply(): void
    {
        $cfgPath = dirname(__DIR__) . '/config/env.php';
        $allowed = '*';
        if (is_file($cfgPath)) {
            /** @var array{app?:array{cors_origins?:string}} $cfg */
            $cfg = require $cfgPath;
            $allowed = trim((string) ($cfg['app']['cors_origins'] ?? '*')) ?: '*';
        } elseif (getenv('CORS_ORIGINS')) {
            $allowed = trim((string) getenv('CORS_ORIGINS')) ?: '*';
        }

        $origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
        $headers = 'Content-Type, Authorization, X-Requested-With';
        $methods = 'GET, POST, OPTIONS';

        if ($allowed === '*') {
            header('Access-Control-Allow-Origin: *');
        } else {
            $list = array_values(array_filter(array_map('trim', explode(',', $allowed))));
            if ($origin !== '' && in_array($origin, $list, true)) {
                header('Access-Control-Allow-Origin: ' . $origin);
                header('Access-Control-Allow-Credentials: true');
                header('Vary: Origin');
            } elseif ($list !== []) {
                // Origen no listado: no abrir a *
                header('Vary: Origin');
            }
        }

        header('Access-Control-Allow-Methods: ' . $methods);
        header('Access-Control-Allow-Headers: ' . $headers);
        header('Access-Control-Max-Age: 86400');

        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'OPTIONS') {
            http_response_code(204);
            exit;
        }
    }
}
