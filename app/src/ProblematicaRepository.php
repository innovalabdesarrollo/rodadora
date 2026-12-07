<?php

declare(strict_types=1);

namespace Rodadora;

use PDO;

final class ProblematicaRepository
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
    public function allActive(): array
    {
        // Una sola consulta SQL (evita N+1 por REST)
        try {
            $rows = Orm::db()->select(
                'SELECT p.*,
                    (SELECT COUNT(*) FROM escuela_problematica ep WHERE ep.problematica_id = p.id) AS escuelas_count
                 FROM problematicas p
                 WHERE p.activa = true
                 ORDER BY p.nombre'
            );
            return array_map(static fn ($r) => (array) $r, $rows);
        } catch (\Throwable) {
            // fallback REST sin conteos individuales lentos
        }

        if ($this->supabase) {
            /** @var SupabaseRest $rest */
            $rest = $this->store;
            $rows = $rest->get('problematicas', [
                'select' => '*',
                'activa' => 'eq.true',
                'order' => 'nombre.asc',
            ]);
            // Conteos en lote (1 request) en lugar de 1 por problemática
            $links = $rest->get('escuela_problematica', [
                'select' => 'problematica_id',
                'limit' => 10000,
            ]);
            $counts = [];
            foreach ($links as $link) {
                $pid = (int) ($link['problematica_id'] ?? 0);
                $counts[$pid] = ($counts[$pid] ?? 0) + 1;
            }
            foreach ($rows as &$r) {
                $r['escuelas_count'] = $counts[(int) $r['id']] ?? 0;
            }
            unset($r);
            return $rows;
        }

        /** @var PDO $pdo */
        $pdo = $this->store;
        return $pdo->query(
            'SELECT p.*,
                (SELECT COUNT(*) FROM escuela_problematica ep WHERE ep.problematica_id = p.id) AS escuelas_count
             FROM problematicas p
             WHERE p.activa = 1
             ORDER BY p.nombre'
        )->fetchAll();
    }

    public function findByCodigo(string $codigo): ?array
    {
        if ($this->supabase) {
            /** @var SupabaseRest $rest */
            $rest = $this->store;
            $rows = $rest->get('problematicas', [
                'codigo' => 'eq.' . $codigo,
                'select' => '*',
                'limit' => 1,
            ]);
            return $rows[0] ?? null;
        }

        /** @var PDO $pdo */
        $pdo = $this->store;
        $stmt = $pdo->prepare('SELECT * FROM problematicas WHERE codigo = :c LIMIT 1');
        $stmt->execute(['c' => $codigo]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
