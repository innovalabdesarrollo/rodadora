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
        if ($this->supabase) {
            /** @var SupabaseRest $rest */
            $rest = $this->store;
            $rows = $rest->get('problematicas', [
                'select' => '*',
                'activa' => 'eq.true',
                'order' => 'nombre.asc',
            ]);
            foreach ($rows as &$r) {
                $r['escuelas_count'] = $rest->count('escuela_problematica', [
                    'problematica_id' => 'eq.' . (int) $r['id'],
                ]);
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
