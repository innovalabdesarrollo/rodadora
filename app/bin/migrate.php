#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Uso (desde app/):
 *   php bin/migrate.php              # aplica pendientes
 *   php bin/migrate.php status       # lista estado
 *   php bin/migrate.php make nombre  # crea archivo SQL vacío
 */

require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/src/bootstrap.php';

use Rodadora\MigrationRunner;

$cmd = $argv[1] ?? 'up';

try {
    $runner = MigrationRunner::make();

    if ($cmd === 'status') {
        foreach ($runner->status() as $row) {
            echo str_pad($row['status'], 8) . '  ' . $row['migration'] . PHP_EOL;
        }
        exit(0);
    }

    if ($cmd === 'make') {
        $slug = $argv[2] ?? '';
        if ($slug === '') {
            fwrite(STDERR, "Uso: php bin/migrate.php make nombre_del_cambio\n");
            exit(1);
        }
        $name = $runner->makeFile($slug);
        echo "Creada: database/migrations/{$name}\n";
        exit(0);
    }

    if ($cmd !== 'up' && $cmd !== 'migrate') {
        fwrite(STDERR, "Comandos: up | status | make <slug>\n");
        exit(1);
    }

    $ran = $runner->migrate();
    if ($ran === []) {
        echo "Nada pendiente.\n";
    } else {
        echo "Aplicadas:\n";
        foreach ($ran as $name) {
            echo "  - {$name}\n";
        }
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'Error: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
