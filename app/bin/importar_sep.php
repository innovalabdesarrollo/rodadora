#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Uso en servidor (SSH o terminal cPanel):
 *   php bin/importar_sep.php data/catalogo_chihuahua_sep.csv
 *
 * Descarga el CSV de Chihuahua desde datos.gob.mx (Catálogo centros de trabajo SEP)
 * y colócalo en app/data/ antes de ejecutar.
 */

require dirname(__DIR__) . '/src/bootstrap.php';

use Rodadora\Database;
use Rodadora\EscuelaRepository;
use Rodadora\SepImporter;

$csv = $argv[1] ?? dirname(__DIR__) . '/data/catalogo_chihuahua_sep.csv';

try {
    echo 'Driver: ' . Database::driver() . "\n";
    $repo = EscuelaRepository::make();
    $importer = new SepImporter($repo);
    $stats = $importer->importFile($csv);
    echo "Importación terminada\n";
    echo json_encode($stats, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
    echo 'Total en padrón: ' . $repo->countAll() . "\n";
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, 'Error: ' . $e->getMessage() . "\n");
    exit(1);
}
