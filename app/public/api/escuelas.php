<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/src/bootstrap.php';

use Rodadora\Database;
use Rodadora\EscuelaRepository;

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

try {
    $repo = EscuelaRepository::make();
    $filters = array_filter([
        'q' => trim((string) ($_GET['q'] ?? '')),
        'nivel' => (string) ($_GET['nivel'] ?? ''),
        'problematica' => (string) ($_GET['problematica'] ?? ''),
    ]);
    $rows = $repo->search($filters, 2000);
    echo json_encode([
        'ok' => true,
        'driver' => Database::driver(),
        'count' => count($rows),
        'filters' => $filters,
        'data' => $rows,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
