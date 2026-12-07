<?php

declare(strict_types=1);

namespace Rodadora;

use RuntimeException;

final class Auth
{
    private static bool $booted = false;

    public static function boot(): void
    {
        if (self::$booted) {
            return;
        }
        if (session_status() !== PHP_SESSION_ACTIVE) {
            $cfgPath = dirname(__DIR__) . '/config/env.php';
            $name = 'rodadora_sess';
            if (is_file($cfgPath)) {
                /** @var array{app?:array{session_name?:string}} $cfg */
                $cfg = require $cfgPath;
                $name = (string) ($cfg['app']['session_name'] ?? $name);
            }
            session_name($name);
            $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
            session_start([
                'cookie_httponly' => true,
                'cookie_samesite' => 'Lax',
                'cookie_secure' => $https,
                'use_strict_mode' => true,
            ]);
        }
        self::$booted = true;
    }

    /** @return array{id:int,email:string,nombre:string,rol:string}|null */
    public static function user(): ?array
    {
        self::boot();
        $u = $_SESSION['user'] ?? null;
        if (!is_array($u) || empty($u['id'])) {
            return null;
        }
        return [
            'id' => (int) $u['id'],
            'email' => (string) $u['email'],
            'nombre' => (string) $u['nombre'],
            'rol' => (string) $u['rol'],
        ];
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function isAdmin(): bool
    {
        $u = self::user();
        return $u !== null && $u['rol'] === 'admin';
    }

    public static function login(string $email, string $password): void
    {
        self::boot();
        $repo = UsuarioRepository::make();
        $row = $repo->findByEmail($email);
        if ($row === null || !(bool) ($row['activo'] ?? false)) {
            throw new RuntimeException('Credenciales incorrectas');
        }
        $hash = (string) ($row['password_hash'] ?? '');
        if ($hash === '' || !password_verify($password, $hash)) {
            throw new RuntimeException('Credenciales incorrectas');
        }

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int) $row['id'],
            'email' => (string) $row['email'],
            'nombre' => (string) $row['nombre'],
            'rol' => (string) $row['rol'],
        ];
        $repo->touchLogin((int) $row['id']);
    }

    public static function logout(): void
    {
        self::boot();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], (bool) $p['secure'], (bool) $p['httponly']);
        }
        session_destroy();
        self::$booted = false;
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            $next = $_SERVER['REQUEST_URI'] ?? 'index.php';
            header('Location: login.php?next=' . rawurlencode($next));
            exit;
        }
    }

    public static function requireAdmin(): void
    {
        self::requireLogin();
        if (!self::isAdmin()) {
            http_response_code(403);
            echo 'Acceso solo para administradores.';
            exit;
        }
    }
}
