<?php

declare(strict_types=1);

namespace Rodadora;

use RuntimeException;

final class UsuarioRepository
{
    public function __construct(
        private readonly mixed $store,
        private readonly string $driver,
    ) {
    }

    public static function make(): self
    {
        return new self(Database::store(), Database::driver());
    }

    /** @return list<array<string,mixed>> */
    public function all(): array
    {
        if ($this->driver === 'supabase') {
            /** @var SupabaseRest $rest */
            $rest = $this->store;
            return $rest->get('usuarios', [
                'select' => 'id,email,nombre,rol,activo,last_login_at,created_at',
                'order' => 'nombre.asc',
            ]);
        }
        /** @var \PDO $pdo */
        $pdo = $this->store;
        return $pdo->query(
            'SELECT id, email, nombre, rol, activo, last_login_at, created_at FROM usuarios ORDER BY nombre'
        )->fetchAll();
    }

    /** @return array<string,mixed>|null */
    public function find(int $id): ?array
    {
        if ($this->driver === 'supabase') {
            /** @var SupabaseRest $rest */
            $rest = $this->store;
            $rows = $rest->get('usuarios', ['id' => 'eq.' . $id, 'select' => '*']);
            return $rows[0] ?? null;
        }
        /** @var \PDO $pdo */
        $pdo = $this->store;
        $stmt = $pdo->prepare('SELECT * FROM usuarios WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /** @return array<string,mixed>|null */
    public function findByEmail(string $email): ?array
    {
        $email = mb_strtolower(trim($email), 'UTF-8');
        if ($this->driver === 'supabase') {
            /** @var SupabaseRest $rest */
            $rest = $this->store;
            $rows = $rest->get('usuarios', [
                'email' => 'eq.' . $email,
                'select' => '*',
                'limit' => 1,
            ]);
            return $rows[0] ?? null;
        }
        /** @var \PDO $pdo */
        $pdo = $this->store;
        $stmt = $pdo->prepare('SELECT * FROM usuarios WHERE lower(email) = :e LIMIT 1');
        $stmt->execute(['e' => $email]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * @param array{
     *   email:string,nombre:string,rol:string,activo?:bool,password?:string
     * } $data
     */
    public function save(array $data, ?int $id = null): void
    {
        $rol = $data['rol'] === 'admin' ? 'admin' : 'personal';
        $email = mb_strtolower(trim($data['email']), 'UTF-8');
        $nombre = trim($data['nombre']);
        if ($email === '' || $nombre === '') {
            throw new RuntimeException('Email y nombre son obligatorios');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Email inválido');
        }

        $payload = [
            'email' => $email,
            'nombre' => $nombre,
            'rol' => $rol,
            'activo' => (bool) ($data['activo'] ?? true),
        ];

        $password = (string) ($data['password'] ?? '');
        if ($password !== '') {
            if (strlen($password) < 8) {
                throw new RuntimeException('La contraseña debe tener al menos 8 caracteres');
            }
            $payload['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        } elseif ($id === null) {
            throw new RuntimeException('La contraseña es obligatoria al crear el usuario');
        }

        if ($this->driver === 'supabase') {
            /** @var SupabaseRest $rest */
            $rest = $this->store;
            if ($id) {
                $rest->request('PATCH', 'usuarios', ['id' => 'eq.' . $id], $payload, [
                    'Prefer: return=minimal',
                ]);
            } else {
                $rest->insert('usuarios', $payload);
            }
            return;
        }

        /** @var \PDO $pdo */
        $pdo = $this->store;
        if ($id) {
            if (isset($payload['password_hash'])) {
                $sql = 'UPDATE usuarios SET email=:email, nombre=:nombre, rol=:rol, activo=:activo,
                        password_hash=:password_hash WHERE id=:id';
            } else {
                $sql = 'UPDATE usuarios SET email=:email, nombre=:nombre, rol=:rol, activo=:activo WHERE id=:id';
            }
            $payload['id'] = $id;
            $payload['activo'] = $payload['activo'] ? 1 : 0;
            $pdo->prepare($sql)->execute($payload);
            return;
        }

        $pdo->prepare(
            'INSERT INTO usuarios (email, nombre, password_hash, rol, activo)
             VALUES (:email, :nombre, :password_hash, :rol, :activo)'
        )->execute([
            'email' => $payload['email'],
            'nombre' => $payload['nombre'],
            'password_hash' => $payload['password_hash'],
            'rol' => $payload['rol'],
            'activo' => $payload['activo'] ? 1 : 0,
        ]);
    }

    public function touchLogin(int $id): void
    {
        if ($this->driver === 'supabase') {
            /** @var SupabaseRest $rest */
            $rest = $this->store;
            $rest->request('PATCH', 'usuarios', ['id' => 'eq.' . $id], [
                'last_login_at' => gmdate('c'),
            ], ['Prefer: return=minimal']);
            return;
        }
        /** @var \PDO $pdo */
        $pdo = $this->store;
        $pdo->prepare('UPDATE usuarios SET last_login_at = NOW() WHERE id = :id')->execute(['id' => $id]);
    }

    public function setActivo(int $id, bool $activo): void
    {
        if ($this->driver === 'supabase') {
            /** @var SupabaseRest $rest */
            $rest = $this->store;
            $rest->request('PATCH', 'usuarios', ['id' => 'eq.' . $id], [
                'activo' => $activo,
            ], ['Prefer: return=minimal']);
            return;
        }
        /** @var \PDO $pdo */
        $pdo = $this->store;
        $pdo->prepare('UPDATE usuarios SET activo = :a WHERE id = :id')->execute([
            'a' => $activo ? 1 : 0,
            'id' => $id,
        ]);
    }
}
