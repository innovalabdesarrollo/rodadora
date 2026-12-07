<?php

declare(strict_types=1);

namespace Rodadora;

use PDO;

final class FuenteRepository
{
    public function __construct(
        private readonly SupabaseRest|PDO $store,
        private readonly bool $supabase = true,
    ) {
    }

    public static function make(): self
    {
        return new self(Database::store(), Database::isSupabase());
    }

    /** @return list<array<string,mixed>> */
    public function all(): array
    {
        if ($this->supabase) {
            /** @var SupabaseRest $rest */
            $rest = $this->store;
            return $rest->get('fuentes_datos', ['select' => '*', 'order' => 'nombre.asc']);
        }
        /** @var PDO $pdo */
        $pdo = $this->store;
        return $pdo->query('SELECT * FROM fuentes_datos ORDER BY nombre')->fetchAll();
    }

    public function find(int $id): ?array
    {
        if ($this->supabase) {
            /** @var SupabaseRest $rest */
            $rest = $this->store;
            $rows = $rest->get('fuentes_datos', ['id' => 'eq.' . $id, 'select' => '*']);
            return $rows[0] ?? null;
        }
        /** @var PDO $pdo */
        $pdo = $this->store;
        $stmt = $pdo->prepare('SELECT * FROM fuentes_datos WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * @param array<string,mixed> $data
     */
    public function save(array $data, ?int $id = null): void
    {
        $payload = [
            'codigo' => $data['codigo'],
            'nombre' => $data['nombre'],
            'tipo' => $data['tipo'],
            'url' => $data['url'] !== '' ? $data['url'] : null,
            'auth_tipo' => $data['auth_tipo'],
            'auth_usuario' => $data['auth_usuario'] !== '' ? $data['auth_usuario'] : null,
            'auth_secreto' => $data['auth_secreto'] !== '' ? $data['auth_secreto'] : null,
            'auth_header_name' => $data['auth_header_name'] !== '' ? $data['auth_header_name'] : 'Authorization',
            'auth_query_param' => $data['auth_query_param'] !== '' ? $data['auth_query_param'] : null,
            'field_map' => $this->jsonField($data['field_map'] ?? '{}'),
            'filtros_json' => $this->jsonField($data['filtros_json'] ?? '{}'),
            'activa' => (bool) ($data['activa'] ?? true),
            'notas' => $data['notas'] !== '' ? $data['notas'] : null,
        ];

        if ($this->supabase) {
            /** @var SupabaseRest $rest */
            $rest = $this->store;
            if ($id) {
                $rest->request('PATCH', 'fuentes_datos', ['id' => 'eq.' . $id], $payload, [
                    'Prefer: return=minimal',
                ]);
            } else {
                $rest->insert('fuentes_datos', $payload);
            }
            return;
        }

        /** @var PDO $pdo */
        $pdo = $this->store;
        if ($id) {
            $sql = 'UPDATE fuentes_datos SET codigo=:codigo, nombre=:nombre, tipo=:tipo, url=:url,
                auth_tipo=:auth_tipo, auth_usuario=:auth_usuario, auth_secreto=:auth_secreto,
                auth_header_name=:auth_header_name, auth_query_param=:auth_query_param,
                field_map=:field_map, filtros_json=:filtros_json, activa=:activa, notas=:notas
                WHERE id=:id';
            $payload['id'] = $id;
            $payload['activa'] = !empty($data['activa']) ? 1 : 0;
            $payload['field_map'] = is_string($payload['field_map'])
                ? $payload['field_map']
                : json_encode($payload['field_map'], JSON_UNESCAPED_UNICODE);
            $payload['filtros_json'] = is_string($payload['filtros_json'])
                ? $payload['filtros_json']
                : json_encode($payload['filtros_json'], JSON_UNESCAPED_UNICODE);
            $pdo->prepare($sql)->execute($payload);
            return;
        }

        $sql = 'INSERT INTO fuentes_datos
            (codigo, nombre, tipo, url, auth_tipo, auth_usuario, auth_secreto, auth_header_name, auth_query_param, field_map, filtros_json, activa, notas)
            VALUES
            (:codigo, :nombre, :tipo, :url, :auth_tipo, :auth_usuario, :auth_secreto, :auth_header_name, :auth_query_param, :field_map, :filtros_json, :activa, :notas)';
        $payload['activa'] = !empty($data['activa']) ? 1 : 0;
        $payload['field_map'] = is_string($payload['field_map'])
            ? $payload['field_map']
            : json_encode($payload['field_map'], JSON_UNESCAPED_UNICODE);
        $payload['filtros_json'] = is_string($payload['filtros_json'])
            ? $payload['filtros_json']
            : json_encode($payload['filtros_json'], JSON_UNESCAPED_UNICODE);
        $pdo->prepare($sql)->execute($payload);
    }

    public function markSync(int $id, bool $ok, string $msg): void
    {
        $payload = [
            'ultimo_sync_at' => gmdate('c'),
            'ultimo_sync_ok' => $ok,
            'ultimo_sync_msg' => mb_substr($msg, 0, 2000),
        ];
        if ($this->supabase) {
            /** @var SupabaseRest $rest */
            $rest = $this->store;
            $rest->request('PATCH', 'fuentes_datos', ['id' => 'eq.' . $id], $payload, [
                'Prefer: return=minimal',
            ]);
            return;
        }
        /** @var PDO $pdo */
        $pdo = $this->store;
        $pdo->prepare(
            'UPDATE fuentes_datos SET ultimo_sync_at=NOW(), ultimo_sync_ok=:ok, ultimo_sync_msg=:msg WHERE id=:id'
        )->execute(['ok' => $ok ? 1 : 0, 'msg' => $msg, 'id' => $id]);
    }

    public function delete(int $id): void
    {
        if ($this->supabase) {
            /** @var SupabaseRest $rest */
            $rest = $this->store;
            $rest->request('DELETE', 'fuentes_datos', ['id' => 'eq.' . $id]);
            return;
        }
        /** @var PDO $pdo */
        $pdo = $this->store;
        $pdo->prepare('DELETE FROM fuentes_datos WHERE id = :id')->execute(['id' => $id]);
    }

    private function jsonField(mixed $value): array|string
    {
        if (is_array($value)) {
            return $this->supabase ? $value : json_encode($value, JSON_UNESCAPED_UNICODE);
        }
        $raw = trim((string) $value);
        if ($raw === '') {
            $raw = '{}';
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            throw new \InvalidArgumentException('JSON inválido en field_map / filtros');
        }
        return $this->supabase ? $decoded : json_encode($decoded, JSON_UNESCAPED_UNICODE);
    }
}
