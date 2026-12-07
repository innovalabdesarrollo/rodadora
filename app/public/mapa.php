<?php

declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

use Rodadora\Auth;
use Rodadora\EscuelaRepository;
use Rodadora\ProblematicaRepository;

Auth::requireLogin();

$error = null;
$escuelas = [];
$problematicas = [];
$nivel = (string) ($_GET['nivel'] ?? '');
$prob = (string) ($_GET['problematica'] ?? '');

try {
    $repo = EscuelaRepository::make();
    $problematicas = ProblematicaRepository::make()->allActive();
    $escuelas = $repo->search(array_filter([
        'nivel' => $nivel,
        'problematica' => $prob,
    ]), 5000);
} catch (Throwable $e) {
    $error = $e->getMessage();
}

function h(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$points = [];
foreach ($escuelas as $e) {
    if ($e['latitud'] === null || $e['longitud'] === null || $e['latitud'] === '' || $e['longitud'] === '') {
        continue;
    }
    $points[] = [
        'id' => (int) $e['id'],
        'cct' => $e['cct'],
        'nombre' => $e['nombre'],
        'nivel' => $e['nivel'],
        'colonia' => $e['colonia'] ?? '',
        'lat' => (float) $e['latitud'],
        'lng' => (float) $e['longitud'],
        'problematicas' => $e['problematicas'] ?? '',
    ];
}
$current = 'mapa';
?>
<!DOCTYPE html>
<html lang="es-MX">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mapa — La Rodadora</title>
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
  <link rel="stylesheet" href="assets/app.css">
</head>
<body>
<?php require __DIR__ . '/_nav.php'; ?>
<header>
  <div>
    <h1>Mapa · Ciudad Juárez</h1>
    <p>Escuelas de educación básica (preescolar, primaria, secundaria) con ubicación</p>
  </div>
</header>
<main>
<?php if ($error): ?>
  <div class="empty"><code><?= h($error) ?></code></div>
<?php else: ?>
  <form class="filters filters-3" method="get">
    <select name="nivel">
      <option value="">Todos los niveles</option>
      <?php foreach (['preescolar', 'primaria', 'secundaria'] as $n): ?>
        <option value="<?= $n ?>" <?= $nivel === $n ? 'selected' : '' ?>><?= ucfirst($n) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="problematica">
      <option value="">Todas las problemáticas</option>
      <?php foreach ($problematicas as $p): ?>
        <option value="<?= h($p['codigo']) ?>" <?= $prob === $p['codigo'] ? 'selected' : '' ?>><?= h($p['nombre']) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit">Aplicar</button>
  </form>
  <p class="note">Marcadores en mapa: <strong><?= count($points) ?></strong> · En padrón filtrado: <?= count($escuelas) ?></p>
  <div class="map-shell">
    <aside class="map-legend" aria-label="Leyenda del mapa">
      <strong>Leyenda</strong>
      <span class="map-legend-hint">Color = nivel escolar</span>
      <ul>
        <li><span class="dot" style="background:#00a99d"></span> Preescolar</li>
        <li><span class="dot" style="background:#72ac48"></span> Primaria</li>
        <li><span class="dot" style="background:#ffc20e"></span> Secundaria</li>
        <li><span class="dot" style="background:#f15a24"></span> Con problemática asignada</li>
        <li><span class="dot" style="background:#92278f"></span> Varias problemáticas</li>
      </ul>
    </aside>
    <div id="map" class="map"></div>
  </div>
<?php endif; ?>
</main>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script>
  const points = <?= json_encode($points, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  const map = L.map('map').setView([31.6904, -106.4245], 12);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 18,
    attribution: '&copy; OpenStreetMap'
  }).addTo(map);

  const colors = {
    preescolar: '#00a99d',
    primaria: '#72ac48',
    secundaria: '#ffc20e',
    con_prob: '#f15a24',
    varias: '#92278f'
  };

  function markerColor(p) {
    const tags = String(p.problematicas || '').split(',').filter(Boolean);
    if (tags.length > 1) return colors.varias;
    if (tags.length === 1) return colors.con_prob;
    return colors[p.nivel] || '#7a6a60';
  }

  const group = L.featureGroup();
  points.forEach(p => {
    const fill = markerColor(p);
    const m = L.circleMarker([p.lat, p.lng], {
      radius: 7,
      color: '#fff',
      fillColor: fill,
      fillOpacity: 0.9,
      weight: 1.5
    }).bindPopup(
      `<strong>${p.nombre}</strong><br>` +
      `${p.cct}<br>` +
      `${p.nivel} · ${p.colonia || 'sin colonia'}` +
      (p.problematicas ? `<br>${p.problematicas}` : '')
    );
    group.addLayer(m);
  });
  group.addTo(map);
  if (points.length) map.fitBounds(group.getBounds().pad(0.08));
</script>
</body>
</html>
