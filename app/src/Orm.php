<?php

declare(strict_types=1);

namespace Rodadora;

use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Connection;
use PDO;
use RuntimeException;

/**
 * Capsule (Illuminate Database): query builder / Eloquent ligero + PDO para migraciones.
 */
final class Orm
{
    private static ?Capsule $capsule = null;

    public static function boot(): Capsule
    {
        if (self::$capsule instanceof Capsule) {
            return self::$capsule;
        }

        $configPath = dirname(__DIR__) . '/config/env.php';
        if (!is_file($configPath)) {
            throw new RuntimeException('Falta config/env.php');
        }

        /** @var array{driver?:string,supabase?:array<string,string>,mysql?:array<string,mixed>} $cfg */
        $cfg = require $configPath;
        $driver = ($cfg['driver'] ?? 'supabase') === 'mysql' ? 'mysql' : 'pgsql';

        if ($driver === 'pgsql') {
            $dbUrl = (string) ($cfg['supabase']['database_url'] ?? '');
            if ($dbUrl === '') {
                throw new RuntimeException(
                    'Para migraciones/ORM define supabase.database_url en config/env.php '
                    . '(Settings → Database → URI, preferible pooler session puerto 5432).'
                );
            }
            $conn = self::pgsqlConfigFromUrl($dbUrl);
        } else {
            $db = $cfg['mysql'] ?? [];
            $conn = [
                'driver' => 'mysql',
                'host' => (string) ($db['host'] ?? 'localhost'),
                'port' => (int) ($db['port'] ?? 3306),
                'database' => (string) ($db['name'] ?? ''),
                'username' => (string) ($db['user'] ?? ''),
                'password' => (string) ($db['pass'] ?? ''),
                'charset' => (string) ($db['charset'] ?? 'utf8mb4'),
                'collation' => 'utf8mb4_unicode_ci',
                'prefix' => '',
            ];
        }

        $capsule = new Capsule();
        $capsule->addConnection($conn);
        $capsule->setAsGlobal();
        $capsule->bootEloquent();
        self::$capsule = $capsule;

        return $capsule;
    }

    public static function db(): Connection
    {
        return self::boot()->getConnection();
    }

    public static function pdo(): PDO
    {
        $pdo = self::db()->getPdo();
        if (!$pdo instanceof PDO) {
            throw new RuntimeException('No hay PDO disponible');
        }
        return $pdo;
    }

    /** @return array<string, mixed> */
    private static function pgsqlConfigFromUrl(string $url): array
    {
        // Acepta postgresql:// o postgres://
        $parts = parse_url($url);
        if ($parts === false || empty($parts['host'])) {
            throw new RuntimeException('database_url inválida');
        }

        $query = [];
        if (!empty($parts['query'])) {
            parse_str($parts['query'], $query);
        }

        return [
            'driver' => 'pgsql',
            'host' => $parts['host'],
            'port' => (int) ($parts['port'] ?? 5432),
            'database' => ltrim((string) ($parts['path'] ?? '/postgres'), '/') ?: 'postgres',
            'username' => isset($parts['user']) ? rawurldecode($parts['user']) : 'postgres',
            'password' => isset($parts['pass']) ? rawurldecode($parts['pass']) : '',
            'charset' => 'utf8',
            'prefix' => '',
            'sslmode' => (string) ($query['sslmode'] ?? 'require'),
        ];
    }
}
