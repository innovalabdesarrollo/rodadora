<?php

declare(strict_types=1);

namespace Rodadora;

use PDO;

final class EscuelaRepository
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

    /**
     * @param array{q?:string,nivel?:string,problematica?:string} $filters
     * @return list<array<string,mixed>>
     */
    public function search(array $filters = [], int $limit = 500): array
    {
        return $this->supabase
            ? $this->searchRest($filters, $limit)
            : $this->searchMysql($filters, $limit);
    }

    /**
     * Búsqueda paginada (rápida vía SQL cuando hay database_url).
     *
     * @param array{q?:string,nivel?:string,problematica?:string} $filters
     * @return array{rows:list<array<string,mixed>>,total:int,page:int,per_page:int,pages:int}
     */
    public function searchPage(array $filters = [], int $page = 1, int $perPage = 25): array
    {
        $page = max(1, $page);
        $perPage = max(5, min(100, $perPage));

        try {
            return $this->searchPageSql($filters, $page, $perPage);
        } catch (\Throwable) {
            // fallback REST/MySQL sin romper la UI
        }

        $all = $this->search($filters, 5000);
        $total = count($all);
        $pages = max(1, (int) ceil($total / $perPage));
        if ($page > $pages) {
            $page = $pages;
        }
        $offset = ($page - 1) * $perPage;
        return [
            'rows' => array_slice($all, $offset, $perPage),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'pages' => $pages,
        ];
    }

    public function countAll(): int
    {
        // PDO directo es mucho más rápido que varios round-trips REST
        try {
            return (int) Orm::db()->table('escuelas')->count();
        } catch (\Throwable) {
            // fallback REST
        }
        if ($this->supabase) {
            /** @var SupabaseRest $rest */
            $rest = $this->store;
            return $rest->count('escuelas');
        }
        /** @var PDO $pdo */
        $pdo = $this->store;
        return (int) $pdo->query('SELECT COUNT(*) FROM escuelas')->fetchColumn();
    }

    /** @return array<string,int> */
    public function countByNivel(): array
    {
        $out = ['preescolar' => 0, 'primaria' => 0, 'secundaria' => 0];
        try {
            $rows = Orm::db()->table('escuelas')
                ->selectRaw('nivel, count(*) as n')
                ->groupBy('nivel')
                ->get();
            foreach ($rows as $r) {
                $nivel = (string) $r->nivel;
                if (isset($out[$nivel])) {
                    $out[$nivel] = (int) $r->n;
                }
            }
            return $out;
        } catch (\Throwable) {
            // fallback abajo
        }

        if ($this->supabase) {
            /** @var SupabaseRest $rest */
            $rest = $this->store;
            foreach (array_keys($out) as $nivel) {
                $out[$nivel] = $rest->count('escuelas', ['nivel' => 'eq.' . $nivel]);
            }
            return $out;
        }

        /** @var PDO $pdo */
        $pdo = $this->store;
        $rows = $pdo->query('SELECT nivel, COUNT(*) AS n FROM escuelas GROUP BY nivel')->fetchAll();
        foreach ($rows as $r) {
            $out[$r['nivel']] = (int) $r['n'];
        }
        return $out;
    }

    /**
     * @param array<string,mixed> $row
     */
    public function upsertByCct(array $row): void
    {
        if ($this->supabase) {
            /** @var SupabaseRest $rest */
            $rest = $this->store;
            $rest->upsert('escuelas', [
                'cct' => $row['cct'],
                'nombre' => $row['nombre'],
                'nivel' => $row['nivel'],
                'sostenimiento' => $row['sostenimiento'] ?? 'público',
                'turno' => $row['turno'] ?? null,
                'municipio' => $row['municipio'] ?? 'Juárez',
                'colonia' => $row['colonia'] ?? null,
                'domicilio' => $row['domicilio'] ?? null,
                'codigo_postal' => $row['codigo_postal'] ?? null,
                'latitud' => isset($row['latitud']) && $row['latitud'] !== null && $row['latitud'] !== ''
                    ? (float) $row['latitud'] : null,
                'longitud' => isset($row['longitud']) && $row['longitud'] !== null && $row['longitud'] !== ''
                    ? (float) $row['longitud'] : null,
                'estatus' => $row['estatus'] ?? 'ACTIVO',
                'fuente' => $row['fuente'] ?? 'SEP',
                'notas' => $row['notas'] ?? null,
            ], 'cct');
            return;
        }

        /** @var PDO $pdo */
        $pdo = $this->store;
        $sql = 'INSERT INTO escuelas
            (cct, nombre, nivel, sostenimiento, turno, municipio, colonia, domicilio, codigo_postal, latitud, longitud, estatus, fuente, notas)
            VALUES
            (:cct, :nombre, :nivel, :sostenimiento, :turno, :municipio, :colonia, :domicilio, :codigo_postal, :latitud, :longitud, :estatus, :fuente, :notas)
            ON DUPLICATE KEY UPDATE
            nombre = VALUES(nombre), nivel = VALUES(nivel), sostenimiento = VALUES(sostenimiento),
            turno = VALUES(turno), municipio = VALUES(municipio), colonia = VALUES(colonia),
            domicilio = VALUES(domicilio), codigo_postal = VALUES(codigo_postal),
            latitud = VALUES(latitud), longitud = VALUES(longitud), estatus = VALUES(estatus),
            fuente = VALUES(fuente), notas = VALUES(notas)';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'cct' => $row['cct'],
            'nombre' => $row['nombre'],
            'nivel' => $row['nivel'],
            'sostenimiento' => $row['sostenimiento'] ?? 'público',
            'turno' => $row['turno'] ?? null,
            'municipio' => $row['municipio'] ?? 'Juárez',
            'colonia' => $row['colonia'] ?? null,
            'domicilio' => $row['domicilio'] ?? null,
            'codigo_postal' => $row['codigo_postal'] ?? null,
            'latitud' => $row['latitud'] ?? null,
            'longitud' => $row['longitud'] ?? null,
            'estatus' => $row['estatus'] ?? 'ACTIVO',
            'fuente' => $row['fuente'] ?? 'SEP',
            'notas' => $row['notas'] ?? null,
        ]);
    }

    public function findById(int $id): ?array
    {
        if ($this->supabase) {
            /** @var SupabaseRest $rest */
            $rest = $this->store;
            $rows = $rest->get('escuelas', ['id' => 'eq.' . $id, 'select' => '*']);
            return $rows[0] ?? null;
        }
        /** @var PDO $pdo */
        $pdo = $this->store;
        $stmt = $pdo->prepare('SELECT * FROM escuelas WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function assignProblematica(int $escuelaId, int $problematicaId, string $severidad = 'media', ?string $notas = null): void
    {
        try {
            Orm::db()->table('escuela_problematica')->upsert(
                [[
                    'escuela_id' => $escuelaId,
                    'problematica_id' => $problematicaId,
                    'severidad' => $severidad,
                    'origen' => 'museo',
                    'notas' => $notas,
                ]],
                ['escuela_id', 'problematica_id'],
                ['severidad', 'origen', 'notas']
            );
            return;
        } catch (\Throwable) {
            // fallback abajo
        }

        if ($this->supabase) {
            /** @var SupabaseRest $rest */
            $rest = $this->store;
            $rest->upsert('escuela_problematica', [
                'escuela_id' => $escuelaId,
                'problematica_id' => $problematicaId,
                'severidad' => $severidad,
                'origen' => 'museo',
                'notas' => $notas,
            ], 'escuela_id,problematica_id');
            return;
        }

        /** @var PDO $pdo */
        $pdo = $this->store;
        $sql = 'INSERT INTO escuela_problematica (escuela_id, problematica_id, severidad, origen, notas)
                VALUES (:e, :p, :s, :o, :n)
                ON DUPLICATE KEY UPDATE severidad = VALUES(severidad), notas = VALUES(notas)';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'e' => $escuelaId,
            'p' => $problematicaId,
            's' => $severidad,
            'o' => 'museo',
            'n' => $notas,
        ]);
    }

    /**
     * @param array{q?:string,nivel?:string,problematica?:string} $filters
     * @return array{rows:list<array<string,mixed>>,total:int,page:int,per_page:int,pages:int}
     */
    private function searchPageSql(array $filters, int $page, int $perPage): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['q'])) {
            $where[] = '(e.nombre ILIKE :q OR e.cct ILIKE :q OR COALESCE(e.colonia, \'\') ILIKE :q)';
            $params['q'] = '%' . $filters['q'] . '%';
        }
        if (!empty($filters['nivel'])) {
            $where[] = 'e.nivel = :nivel';
            $params['nivel'] = $filters['nivel'];
        }
        if (!empty($filters['problematica'])) {
            $where[] = 'EXISTS (
                SELECT 1 FROM escuela_problematica ep
                INNER JOIN problematicas p ON p.id = ep.problematica_id
                WHERE ep.escuela_id = e.id AND p.codigo = :prob
            )';
            $params['prob'] = $filters['problematica'];
        }

        $whereSql = implode(' AND ', $where);
        $total = (int) Orm::db()->selectOne(
            "SELECT COUNT(*) AS n FROM escuelas e WHERE {$whereSql}",
            $params
        )->n;

        $pages = max(1, (int) ceil($total / $perPage));
        if ($page > $pages) {
            $page = $pages;
        }
        $offset = ($page - 1) * $perPage;

        $rows = Orm::db()->select(
            "SELECT e.*,
                (
                  SELECT string_agg(p.codigo, ',' ORDER BY p.codigo)
                  FROM escuela_problematica ep
                  INNER JOIN problematicas p ON p.id = ep.problematica_id
                  WHERE ep.escuela_id = e.id
                ) AS problematicas
             FROM escuelas e
             WHERE {$whereSql}
             ORDER BY e.nivel ASC, e.nombre ASC
             LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        $out = [];
        foreach ($rows as $r) {
            $out[] = (array) $r;
        }

        return [
            'rows' => $out,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'pages' => $pages,
        ];
    }

    /**
     * @param array{q?:string,nivel?:string,problematica?:string} $filters
     * @return list<array<string,mixed>>
     */
    private function searchRest(array $filters, int $limit): array
    {
        /** @var SupabaseRest $rest */
        $rest = $this->store;
        $query = [
            'select' => '*',
            'order' => 'nivel.asc,nombre.asc',
            'limit' => $limit,
        ];
        if (!empty($filters['nivel'])) {
            $query['nivel'] = 'eq.' . $filters['nivel'];
        }
        if (!empty($filters['q'])) {
            $q = str_replace([',', '(', ')'], '', $filters['q']);
            $query['or'] = '(nombre.ilike.*' . $q . '*,cct.ilike.*' . $q . '*,colonia.ilike.*' . $q . '*)';
        }

        $rows = $rest->get('escuelas', $query);
        if ($rows === []) {
            return [];
        }

        $ids = array_map(static fn ($r) => (int) $r['id'], $rows);
        $links = $rest->get('escuela_problematica', [
            'select' => 'escuela_id,problematicas(codigo)',
            'escuela_id' => 'in.(' . implode(',', $ids) . ')',
        ]);
        $map = [];
        foreach ($links as $link) {
            $eid = (int) $link['escuela_id'];
            $codigo = is_array($link['problematicas'] ?? null)
                ? ($link['problematicas']['codigo'] ?? null)
                : null;
            if (is_string($codigo) && $codigo !== '') {
                $map[$eid][] = $codigo;
            }
        }

        $probFilter = $filters['problematica'] ?? '';
        $out = [];
        foreach ($rows as $r) {
            $tags = $map[(int) $r['id']] ?? [];
            sort($tags);
            $r['problematicas'] = implode(',', $tags);
            if ($probFilter !== '' && !in_array($probFilter, $tags, true)) {
                continue;
            }
            $out[] = $r;
        }
        return $out;
    }

    /**
     * @param array{q?:string,nivel?:string,problematica?:string} $filters
     * @return list<array<string,mixed>>
     */
    private function searchMysql(array $filters, int $limit): array
    {
        /** @var PDO $pdo */
        $pdo = $this->store;
        $where = ['1=1'];
        $params = [];
        if (!empty($filters['q'])) {
            $where[] = '(e.nombre LIKE :q OR e.cct LIKE :q OR e.colonia LIKE :q)';
            $params['q'] = '%' . $filters['q'] . '%';
        }
        if (!empty($filters['nivel'])) {
            $where[] = 'e.nivel = :nivel';
            $params['nivel'] = $filters['nivel'];
        }
        if (!empty($filters['problematica'])) {
            $where[] = 'EXISTS (
                SELECT 1 FROM escuela_problematica ep
                INNER JOIN problematicas p ON p.id = ep.problematica_id
                WHERE ep.escuela_id = e.id AND p.codigo = :prob
            )';
            $params['prob'] = $filters['problematica'];
        }
        $sql = 'SELECT e.*,
            (SELECT GROUP_CONCAT(p.codigo ORDER BY p.codigo SEPARATOR ",")
             FROM escuela_problematica ep
             INNER JOIN problematicas p ON p.id = ep.problematica_id
             WHERE ep.escuela_id = e.id) AS problematicas
            FROM escuelas e
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY e.nivel, e.nombre
            LIMIT ' . (int) $limit;
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
