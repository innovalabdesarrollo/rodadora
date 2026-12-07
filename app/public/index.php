<?php

declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

use Rodadora\Auth;
use Rodadora\EscuelaRepository;
use Rodadora\ProblematicaRepository;

Auth::requireLogin();

$error = null;
$escuelas = [];
$byNivel = ['preescolar' => 0, 'primaria' => 0, 'secundaria' => 0];
$problematicas = [];
$total = 0;
$filteredTotal = 0;
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 25;
$pages = 1;
$q = trim((string) ($_GET['q'] ?? ''));
$nivel = (string) ($_GET['nivel'] ?? '');
$prob = (string) ($_GET['problematica'] ?? '');
$filters = array_filter(['q' => $q, 'nivel' => $nivel, 'problematica' => $prob]);

function h(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function pageQuery(array $base, int $page): string
{
    $base['page'] = $page;
    return http_build_query(array_filter($base, static fn ($v) => $v !== '' && $v !== null));
}

try {
    $repo = EscuelaRepository::make();

    // CRUD primero (sin cargar el listado completo)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['escuela_id'], $_POST['problematica_id'])) {
        $repo->assignProblematica(
            (int) $_POST['escuela_id'],
            (int) $_POST['problematica_id'],
            (string) ($_POST['severidad'] ?? 'media'),
            trim((string) ($_POST['notas'] ?? '')) ?: null
        );
        header('Location: index.php?' . pageQuery([
            'q' => $q,
            'nivel' => $nivel,
            'problematica' => $prob,
            'ok' => '1',
        ], $page));
        exit;
    }

    $probRepo = ProblematicaRepository::make();
    $pageData = $repo->searchPage($filters, $page, $perPage);
    $escuelas = $pageData['rows'];
    $filteredTotal = $pageData['total'];
    $page = $pageData['page'];
    $pages = $pageData['pages'];
    $byNivel = $repo->countByNivel();
    $total = $repo->countAll();
    $problematicas = $probRepo->allActive();
} catch (Throwable $e) {
    $error = $e->getMessage();
}

$queryBase = ['q' => $q, 'nivel' => $nivel, 'problematica' => $prob];
$from = $filteredTotal === 0 ? 0 : (($page - 1) * $perPage + 1);
$to = min($filteredTotal, $page * $perPage);
?>
<!DOCTYPE html>
<html lang="es-MX">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>La Rodadora — Padrón de escuelas</title>
  <link rel="stylesheet" href="assets/app.css">
</head>
<body>
<div id="loading-overlay" class="loading-overlay" hidden aria-hidden="true">
  <div class="loading-box">Cargando…</div>
</div>
<?php $current = 'padron'; require __DIR__ . '/_nav.php'; ?>
<header>
  <div>
    <h1>Padrón de escuelas</h1>
    <p>Ciudad Juárez · públicas · preescolar / primaria / secundaria · sin CCT duplicados</p>
  </div>
  <div class="stats">
    <div class="stat"><b><?= (int) $total ?></b><span>Total</span></div>
    <div class="stat"><b><?= (int) $byNivel['preescolar'] ?></b><span>Preescolar</span></div>
    <div class="stat"><b><?= (int) $byNivel['primaria'] ?></b><span>Primaria</span></div>
    <div class="stat"><b><?= (int) $byNivel['secundaria'] ?></b><span>Secundaria</span></div>
  </div>
</header>
<main>
<?php if ($error): ?>
  <div class="empty">No se pudo cargar el padrón.<br><code><?= h($error) ?></code>
    <p class="note">Intenta de nuevo o contacta al administrador.</p>
  </div>
<?php else: ?>
  <?php if (isset($_GET['ok'])): ?>
    <p class="flash">Problemática asignada.</p>
  <?php endif; ?>
  <form class="filters" method="get" data-loading>
    <input type="search" name="q" value="<?= h($q) ?>" placeholder="Buscar nombre, CCT o colonia">
    <select name="nivel">
      <option value="">Todos los niveles</option>
      <?php foreach (['preescolar', 'primaria', 'secundaria'] as $n): ?>
        <option value="<?= $n ?>" <?= $nivel === $n ? 'selected' : '' ?>><?= ucfirst($n) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="problematica">
      <option value="">Todas las problemáticas</option>
      <?php foreach ($problematicas as $p): ?>
        <option value="<?= h($p['codigo']) ?>" <?= $prob === $p['codigo'] ? 'selected' : '' ?>>
          <?= h($p['nombre']) ?> (<?= (int) $p['escuelas_count'] ?>)
        </option>
      <?php endforeach; ?>
    </select>
    <button type="submit">Filtrar</button>
  </form>

  <div class="table-meta">
    <span>Mostrando <?= (int) $from ?>–<?= (int) $to ?> de <?= (int) $filteredTotal ?></span>
    <span>Página <?= (int) $page ?> de <?= (int) $pages ?></span>
  </div>

  <div class="table-wrap">
    <?php if (!$escuelas): ?>
      <div class="empty">Sin escuelas con estos filtros. Si el padrón está vacío, un administrador puede sincronizar el catálogo SEP.</div>
    <?php else: ?>
      <table>
        <thead>
          <tr>
            <th>CCT</th>
            <th>Escuela</th>
            <th>Nivel</th>
            <th>Colonia</th>
            <th>Ubicación</th>
            <th>Problemáticas</th>
            <th>Asignar</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($escuelas as $e): ?>
          <tr>
            <td class="cct"><?= h((string) $e['cct']) ?></td>
            <td><?= h((string) $e['nombre']) ?></td>
            <td><?= h((string) $e['nivel']) ?></td>
            <td><?= h((string) ($e['colonia'] ?? '—')) ?></td>
            <td>
              <?php if ($e['latitud'] !== null && $e['longitud'] !== null && $e['latitud'] !== '' && $e['longitud'] !== ''): ?>
                <?= h((string) $e['latitud']) ?>, <?= h((string) $e['longitud']) ?>
              <?php else: ?>
                —
              <?php endif; ?>
            </td>
            <td>
              <div class="tags">
                <?php foreach (array_filter(explode(',', (string) ($e['problematicas'] ?? ''))) as $tag): ?>
                  <span class="tag"><?= h($tag) ?></span>
                <?php endforeach; ?>
              </div>
            </td>
            <td class="col-assign">
              <form method="post" class="assign-form" data-loading>
                <input type="hidden" name="escuela_id" value="<?= (int) $e['id'] ?>">
                <select name="problematica_id" required aria-label="Problemática">
                  <?php foreach ($problematicas as $p): ?>
                    <option value="<?= (int) $p['id'] ?>"><?= h((string) $p['codigo']) ?></option>
                  <?php endforeach; ?>
                </select>
                <select name="severidad" aria-label="Severidad">
                  <option value="baja">baja</option>
                  <option value="media" selected>media</option>
                  <option value="alta">alta</option>
                </select>
                <button type="submit" aria-label="Asignar">+</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>

  <?php if ($pages > 1): ?>
  <nav class="pager" aria-label="Paginación">
    <?php if ($page > 1): ?>
      <a class="pager-btn" href="index.php?<?= h(pageQuery($queryBase, 1)) ?>" data-loading>« Primera</a>
      <a class="pager-btn" href="index.php?<?= h(pageQuery($queryBase, $page - 1)) ?>" data-loading>‹ Anterior</a>
    <?php else: ?>
      <span class="pager-btn disabled">« Primera</span>
      <span class="pager-btn disabled">‹ Anterior</span>
    <?php endif; ?>

    <?php
      $start = max(1, $page - 2);
      $end = min($pages, $page + 2);
      for ($i = $start; $i <= $end; $i++):
    ?>
      <?php if ($i === $page): ?>
        <span class="pager-btn active"><?= $i ?></span>
      <?php else: ?>
        <a class="pager-btn" href="index.php?<?= h(pageQuery($queryBase, $i)) ?>" data-loading><?= $i ?></a>
      <?php endif; ?>
    <?php endfor; ?>

    <?php if ($page < $pages): ?>
      <a class="pager-btn" href="index.php?<?= h(pageQuery($queryBase, $page + 1)) ?>" data-loading>Siguiente ›</a>
      <a class="pager-btn" href="index.php?<?= h(pageQuery($queryBase, $pages)) ?>" data-loading>Última »</a>
    <?php else: ?>
      <span class="pager-btn disabled">Siguiente ›</span>
      <span class="pager-btn disabled">Última »</span>
    <?php endif; ?>
  </nav>
  <?php endif; ?>

  <p class="note">Usa el filtro por problemática para armar invitaciones a pláticas o material de La Rodadora.</p>
<?php endif; ?>
</main>
<script src="assets/app.js" defer></script>
</body>
</html>
