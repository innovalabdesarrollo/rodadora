<?php

declare(strict_types=1);

namespace Rodadora;

use PDO;
use RuntimeException;

/**
 * Migraciones SQL simples (ordenadas por nombre de archivo).
 * Ideal para Postgres/Supabase (enums, RLS, grants) sin pelear con Schema Builder.
 */
final class MigrationRunner
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly string $dir,
    ) {
    }

    public static function make(): self
    {
        $dir = dirname(__DIR__) . '/database/migrations';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        return new self(Orm::pdo(), $dir);
    }

    public function ensureTable(): void
    {
        $this->pdo->exec(
            'create table if not exists schema_migrations (
                id bigserial primary key,
                migration varchar(255) not null unique,
                applied_at timestamptz not null default now()
             )'
        );
    }

    /** @return list<string> */
    public function applied(): array
    {
        $this->ensureTable();
        $stmt = $this->pdo->query('select migration from schema_migrations order by migration');
        if ($stmt === false) {
            return [];
        }
        return array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
    }

    /** @return list<string> archivos .sql pendientes (basename) */
    public function pending(): array
    {
        $applied = array_flip($this->applied());
        $files = glob($this->dir . '/*.sql') ?: [];
        sort($files, SORT_STRING);
        $pending = [];
        foreach ($files as $path) {
            $name = basename($path);
            if (!isset($applied[$name])) {
                $pending[] = $name;
            }
        }
        return $pending;
    }

    /**
     * Si el schema baseline ya existe (p. ej. corrido a mano en SQL Editor),
     * lo marca aplicado sin volver a ejecutarlo.
     */
    public function stampBaselineIfNeeded(string $baselineFile = '20261124_000001_baseline_padron.sql'): void
    {
        $this->ensureTable();
        $applied = array_flip($this->applied());
        if (isset($applied[$baselineFile])) {
            return;
        }
        $path = $this->dir . '/' . $baselineFile;
        if (!is_file($path)) {
            return;
        }
        $exists = $this->pdo->query(
            "select 1 from information_schema.tables
             where table_schema = 'public' and table_name = 'escuelas' limit 1"
        )->fetchColumn();
        if ($exists) {
            $stmt = $this->pdo->prepare('insert into schema_migrations (migration) values (?)');
            $stmt->execute([$baselineFile]);
        }
    }

    /** @return list<string> migraciones aplicadas en esta corrida */
    public function migrate(): array
    {
        $this->stampBaselineIfNeeded();
        $ran = [];
        foreach ($this->pending() as $name) {
            $this->runFile($name);
            $ran[] = $name;
        }
        return $ran;
    }

    public function runFile(string $name): void
    {
        $path = $this->dir . '/' . $name;
        if (!is_file($path)) {
            throw new RuntimeException('No existe migración: ' . $name);
        }
        $sql = file_get_contents($path);
        if ($sql === false || trim($sql) === '') {
            throw new RuntimeException('Migración vacía: ' . $name);
        }

        $this->pdo->beginTransaction();
        try {
            $this->pdo->exec($sql);
            $stmt = $this->pdo->prepare('insert into schema_migrations (migration) values (?)');
            $stmt->execute([$name]);
            $this->pdo->commit();
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw new RuntimeException('Falló ' . $name . ': ' . $e->getMessage(), 0, $e);
        }
    }

    public function makeFile(string $slug): string
    {
        $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', $slug) ?? 'cambio');
        $slug = trim($slug, '_') ?: 'cambio';
        $tz = new \DateTimeZone('America/Ciudad_Juarez');
        $stamp = (new \DateTimeImmutable('now', $tz))->format('Ymd_His');
        $name = $stamp . '_' . $slug . '.sql';
        $path = $this->dir . '/' . $name;
        $header = "-- Migración: {$name}\n-- Generada: " . (new \DateTimeImmutable('now', $tz))->format('c') . "\n\n";
        if (file_put_contents($path, $header) === false) {
            throw new RuntimeException('No se pudo crear ' . $path);
        }
        return $name;
    }

    /** @return list<array{migration:string,status:string}> */
    public function status(): array
    {
        $this->stampBaselineIfNeeded();
        $applied = array_flip($this->applied());
        $files = glob($this->dir . '/*.sql') ?: [];
        sort($files, SORT_STRING);
        $out = [];
        foreach ($files as $path) {
            $name = basename($path);
            $out[] = [
                'migration' => $name,
                'status' => isset($applied[$name]) ? 'applied' : 'pending',
            ];
        }
        return $out;
    }
}
