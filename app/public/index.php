<?php

declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

use Rodadora\EscuelaRepository;
use Rodadora\ProblematicaRepository;

$error = null;
$escuelas = [];
$byNivel = ['preescolar' => 0, 'primaria' => 0, 'secundaria' => 0];
$problematicas = [];
$total = 0;
$q = trim((string) ($_GET['q'] ?? ''));
$nivel = (string) ($_GET['nivel'] ?? '');
$prob = (string) ($_GET['problematica'] ?? '');

try {
    $repo = EscuelaRepository::make();
    $probRepo = ProblematicaRepository::make();
    $filters = array_filter(['q' => $q, 'nivel' => $nivel, 'problematica' => $prob]);
    $escuelas = $repo->search($filters);
    $byNivel = $repo->countByNivel();
    $total = $repo->countAll();
    $problematicas = $probRepo->allActive();

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['escuela_id'], $_POST['problematica_id'])) {
        $repo->assignProblematica(
            (int) $_POST['escuela_id'],
            (int) $_POST['problematica_id'],
            (string) ($_POST['severidad'] ?? 'media'),
            trim((string) ($_POST['notas'] ?? '')) ?: null
        );
        header('Location: index.php?' . http_build_query(array_filter([
            'q' => $q, 'nivel' => $nivel, 'problematica' => $prob, 'ok' => '1',
        ])));
        exit;
    }
} catch (Throwable $e) {
    $error = $e->getMessage();
}

function h(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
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
<header>
  <div>
    <h1>La Rodadora — Padrón de escuelas</h1>
    <p>Ciudad Juárez · públicas · preescolar / primaria / secundaria · sin CCT duplicados</p>
  </div>
  <div class="stats">
    <div class="stat"><b><?= (int) $total ?></b><span>Total</span></div>
    <div class="stat"><b><?= (int) $byNivel['preescolar'] ?></b><span>Preescolar</span></div>
    <div class="stat"><b><?= (int) $byNivel['primaria'] ?></b><span>Primaria</span></div>
    <div class="stat"><b><?= (int) $byNivel['secundaria'] ?></b><span>Secundaria</span></div>
  </div>
</header>
<?php $current = 'padron'; require __DIR__ . '/_nav.php'; ?>
<main>
<?php if ($error): ?>
  <div class="empty">No se pudo cargar el padrón.<br><code><?= h($error) ?></code>
    <p class="note">Configura <code>config/env.php</code> (Supabase URL + service_role), ejecuta <code>sql/schema.supabase.sql</code> en el SQL Editor e importa el CSV SEP.</p>
  </div>
<?php else: ?>
  <form class="filters" method="get">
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

  <div class="table-wrap">
    <?php if (!$escuelas): ?>
      <div class="empty">Sin escuelas con estos filtros. Importa el catálogo SEP o carga <code>sql/seed_demo.sql</code>.</div>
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
            <td class="cct"><?= h($e['cct']) ?></td>
            <td><?= h($e['nombre']) ?></td>
            <td><?= h($e['nivel']) ?></td>
            <td><?= h($e['colonia'] ?? '—') ?></td>
            <td>
              <?php if ($e['latitud'] !== null && $e['longitud'] !== null): ?>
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
            <td>
              <form method="post" style="display:flex;gap:0.35rem;flex-wrap:wrap;min-width:12rem">
                <input type="hidden" name="escuela_id" value="<?= (int) $e['id'] ?>">
                <select name="problematica_id" required>
                  <?php foreach ($problematicas as $p): ?>
                    <option value="<?= (int) $p['id'] ?>"><?= h($p['codigo']) ?></option>
                  <?php endforeach; ?>
                </select>
                <select name="severidad">
                  <option value="baja">baja</option>
                  <option value="media" selected>media</option>
                  <option value="alta">alta</option>
                </select>
                <button type="submit">+</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
  <p class="note">
    API JSON: <a href="api/escuelas.php">api/escuelas.php</a>
    · por problemática: <a href="api/escuelas.php?problematica=violencia">?problematica=violencia</a>
    · El filtro por problemática es la base para invitar escuelas a pláticas/material de La Rodadora.
  </p>
<?php endif; ?>
</main>
</body>
</html>
