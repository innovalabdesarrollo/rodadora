<?php

declare(strict_types=1);

namespace Rodadora;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    private static ?PDO $pdo = null;
    private static ?SupabaseRest $rest = null;
    private static ?string $driver = null;

    /** @return 'supabase'|'mysql' */
    public static function driver(): string
    {
        self::boot();
        return self::$driver ?? 'supabase';
    }

    public static function isSupabase(): bool
    {
        return self::driver() === 'supabase';
    }

    public static function rest(): SupabaseRest
    {
        self::boot();
        if (!self::$rest instanceof SupabaseRest) {
            throw new RuntimeException('Supabase REST no configurado. Revisa url y service_role_key en config/env.php');
        }
        return self::$rest;
    }

    public static function pdo(): PDO
    {
        self::boot();
        if (self::isSupabase()) {
            throw new RuntimeException(
                'El driver actual es supabase (PostgREST). Usa Database::rest() o los repositorios. '
                . 'Para PDO Postgres define database_url y pdo_pgsql; para MariaDB cambia driver a mysql.'
            );
        }
        if (!self::$pdo instanceof PDO) {
            throw new RuntimeException('PDO MySQL no inicializado');
        }
        return self::$pdo;
    }

    /** Acceso unificado: REST en supabase, PDO en mysql */
    public static function store(): SupabaseRest|PDO
    {
        return self::isSupabase() ? self::rest() : self::pdo();
    }

    private static function boot(): void
    {
        if (self::$driver !== null) {
            return;
        }

        $configPath = dirname(__DIR__) . '/config/env.php';
        if (!is_file($configPath)) {
            throw new RuntimeException(
                'Falta config/env.php. Copia config/env.example.php (driver supabase por defecto).'
            );
        }

        /** @var array{driver?:string,supabase?:array<string,string>,mysql?:array<string,mixed>} $cfg */
        $cfg = require $configPath;
        self::$driver = ($cfg['driver'] ?? 'supabase') === 'mysql' ? 'mysql' : 'supabase';

        if (self::$driver === 'supabase') {
            $sb = $cfg['supabase'] ?? [];
            $url = rtrim((string) ($sb['url'] ?? ''), '/');
            $key = (string) ($sb['service_role_key'] ?? $sb['anon_key'] ?? '');
            if ($url === '' || $key === '' || str_contains($url, 'TU_PROJECT')) {
                throw new RuntimeException(
                    'Configura supabase.url y supabase.service_role_key en config/env.php '
                    . '(Project Settings → API en Supabase).'
                );
            }
            if (!function_exists('curl_init')) {
                throw new RuntimeException('Se requiere extensión cURL de PHP para Supabase REST.');
            }
            self::$rest = new SupabaseRest($url, $key);

            // PDO opcional si hay database_url + pdo_pgsql (imports pesados / scripts)
            $dbUrl = (string) ($sb['database_url'] ?? '');
            if ($dbUrl !== '' && in_array('pgsql', PDO::getAvailableDrivers(), true)) {
                try {
                    self::$pdo = new PDO($dbUrl, null, null, [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    ]);
                } catch (PDOException) {
                    // REST sigue siendo el camino principal
                }
            }
            return;
        }

        $db = $cfg['mysql'] ?? [];
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $db['host'] ?? 'localhost',
            (int) ($db['port'] ?? 3306),
            $db['name'] ?? '',
            $db['charset'] ?? 'utf8mb4'
        );
        try {
            self::$pdo = new PDO($dsn, (string) ($db['user'] ?? ''), (string) ($db['pass'] ?? ''), [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            throw new RuntimeException('No se pudo conectar a MySQL/MariaDB: ' . $e->getMessage(), 0, $e);
        }
    }
}
