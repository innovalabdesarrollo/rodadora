<?php

declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

use Rodadora\EscuelaRepository;
use Rodadora\FuenteRepository;
use Rodadora\FuenteSync;

function h(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$error = null;
$flash = null;
$fuentes = [];
$edit = null;

$defaultMap = json_encode([
    'cct' => 'cv_cct',
    'nombre' => 'c_nombre',
    'latitud' => 'latitud',
    'longitud' => 'longitud',
    'colonia' => 'inmueble_c_nom_asen',
    'municipio' => 'inmueble_c_nom_mun',
    'domicilio' => 'inmueble_c_vialidad_principal',
    'nivel' => 'tiponivelsub_c_servicion1',
    'turno' => 'c_tuno_01',
    'estatus' => 'c_estatus',
    'sostenimiento' => 'sostenimiento_c_control',
    'tipo_ct' => 'c_tipo',
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

$defaultFiltros = json_encode([
    'municipio' => 'Juárez',
    'solo_publico' => true,
    'niveles' => ['preescolar', 'primaria', 'secundaria'],
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

try {
    $repo = FuenteRepository::make();

    if (isset($_GET['edit'])) {
        $edit = $repo->find((int) $_GET['edit']);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = (string) ($_POST['action'] ?? 'save');

        if ($action === 'delete') {
            $repo->delete((int) $_POST['id']);
            $flash = 'Fuente eliminada.';
        } elseif ($action === 'sync') {
            $sync = new FuenteSync(EscuelaRepository::make(), $repo);
            $stats = $sync->sync((int) $_POST['id']);
            $flash = $stats['message'];
        } else {
            $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : null;
            // Si editan y dejan secreto vacío, conservar el anterior
            $secreto = trim((string) ($_POST['auth_secreto'] ?? ''));
            if ($id && $secreto === '') {
                $prev = $repo->find($id);
                $secreto = (string) ($prev['auth_secreto'] ?? '');
            }
            $repo->save([
                'codigo' => trim((string) $_POST['codigo']),
                'nombre' => trim((string) $_POST['nombre']),
                'tipo' => (string) $_POST['tipo'],
                'url' => trim((string) ($_POST['url'] ?? '')),
                'auth_tipo' => (string) $_POST['auth_tipo'],
                'auth_usuario' => trim((string) ($_POST['auth_usuario'] ?? '')),
                'auth_secreto' => $secreto,
                'auth_header_name' => trim((string) ($_POST['auth_header_name'] ?? 'Authorization')),
                'auth_query_param' => trim((string) ($_POST['auth_query_param'] ?? '')),
                'field_map' => (string) ($_POST['field_map'] ?? '{}'),
                'filtros_json' => (string) ($_POST['filtros_json'] ?? '{}'),
                'activa' => isset($_POST['activa']),
                'notas' => trim((string) ($_POST['notas'] ?? '')),
            ], $id);
            $flash = $id ? 'Fuente actualizada.' : 'Fuente creada.';
            $edit = null;
        }
    }

    $fuentes = $repo->all();
} catch (Throwable $e) {
    $error = $e->getMessage();
}

$current = 'config';
$fm = $edit['field_map'] ?? null;
$ff = $edit['filtros_json'] ?? null;
if (is_array($fm)) {
    $fm = json_encode($fm, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}
if (is_array($ff)) {
    $ff = json_encode($ff, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}
?>
<!DOCTYPE html>
<html lang="es-MX">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Configuración APIs — La Rodadora</title>
  <link rel="stylesheet" href="assets/app.css">
</head>
<body>
<header>
  <div>
    <h1>Configuración de fuentes</h1>
    <p>URLs y credenciales para obtener escuelas (nombre, CCT, ubicación)</p>
  </div>
</header>
<?php require __DIR__ . '/_nav.php'; ?>
<main>
<?php if ($flash): ?><p class="flash"><?= h($flash) ?></p><?php endif; ?>
<?php if ($error): ?>
  <div class="empty">
    <code><?= h($error) ?></code>
    <p class="note">Si falta la tabla, ejecuta en Supabase: <code>sql/migration_fuentes.supabase.sql</code></p>
  </div>
<?php else: ?>

  <section class="panel">
    <h2><?= $edit ? 'Editar fuente' : 'Nueva fuente / API' ?></h2>
    <form method="post" class="form-grid">
      <input type="hidden" name="action" value="save">
      <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int) $edit['id'] ?>"><?php endif; ?>

      <label>Código interno
        <input name="codigo" required value="<?= h($edit['codigo'] ?? '') ?>" placeholder="sep_chihuahua_csv">
      </label>
      <label>Nombre
        <input name="nombre" required value="<?= h($edit['nombre'] ?? '') ?>" placeholder="Catálogo SEP Chihuahua">
      </label>
      <label>Tipo
        <select name="tipo">
          <?php foreach (['csv_url' => 'CSV por URL', 'json_api' => 'API JSON', 'archivo_local' => 'Archivo local (app/data)'] as $k => $label): ?>
            <option value="<?= $k ?>" <?= ($edit['tipo'] ?? 'csv_url') === $k ? 'selected' : '' ?>><?= $label ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="full">URL o ruta de archivo
        <input name="url" value="<?= h($edit['url'] ?? '') ?>" placeholder="https://…/escuelas.csv  o  catalogo_chihuahua_sep.csv">
      </label>

      <label>Auth
        <select name="auth_tipo">
          <?php foreach ([
              'none' => 'Sin credenciales',
              'bearer' => 'Bearer token',
              'basic' => 'Basic (usuario/contraseña)',
              'api_key_header' => 'API key en header',
              'query_param' => 'API key en query',
          ] as $k => $label): ?>
            <option value="<?= $k ?>" <?= ($edit['auth_tipo'] ?? 'none') === $k ? 'selected' : '' ?>><?= $label ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Usuario (Basic)
        <input name="auth_usuario" value="<?= h($edit['auth_usuario'] ?? '') ?>" autocomplete="off">
      </label>
      <label>Secreto / token / password
        <input name="auth_secreto" type="password" value="" placeholder="<?= $edit ? '•••• (dejar vacío para no cambiar)' : '' ?>" autocomplete="new-password">
      </label>
      <label>Nombre header (API key)
        <input name="auth_header_name" value="<?= h($edit['auth_header_name'] ?? 'X-API-Key') ?>">
      </label>
      <label>Query param (API key)
        <input name="auth_query_param" value="<?= h($edit['auth_query_param'] ?? 'api_key') ?>">
      </label>

      <label class="full">Mapeo de campos (JSON remoto → padrón)
        <textarea name="field_map" rows="10"><?= h((string) ($fm ?? $defaultMap)) ?></textarea>
      </label>
      <label class="full">Filtros (JSON)
        <textarea name="filtros_json" rows="6"><?= h((string) ($ff ?? $defaultFiltros)) ?></textarea>
      </label>
      <label class="full">Notas
        <textarea name="notas" rows="2"><?= h($edit['notas'] ?? '') ?></textarea>
      </label>
      <label class="check"><input type="checkbox" name="activa" <?= !isset($edit) || !empty($edit['activa']) ? 'checked' : '' ?>> Activa</label>
      <div class="full actions">
        <button type="submit"><?= $edit ? 'Guardar cambios' : 'Crear fuente' ?></button>
        <?php if ($edit): ?><a class="btn-link" href="configuracion.php">Cancelar</a><?php endif; ?>
      </div>
    </form>
  </section>

  <section class="panel">
    <h2>Fuentes registradas</h2>
    <?php if (!$fuentes): ?>
      <p class="note">Aún no hay fuentes. Crea una o corre la migración SQL (incluye plantilla SEP).</p>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Nombre</th>
              <th>Tipo</th>
              <th>Auth</th>
              <th>Último sync</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($fuentes as $f): ?>
            <tr>
              <td>
                <strong><?= h($f['nombre']) ?></strong><br>
                <span class="cct"><?= h($f['codigo']) ?></span>
                <?php if (empty($f['activa'])): ?><span class="tag">inactiva</span><?php endif; ?>
              </td>
              <td><?= h($f['tipo']) ?></td>
              <td><?= h($f['auth_tipo']) ?></td>
              <td>
                <?php if (!empty($f['ultimo_sync_at'])): ?>
                  <?= h((string) $f['ultimo_sync_at']) ?><br>
                  <small><?= !empty($f['ultimo_sync_ok']) ? '✓' : '✗' ?> <?= h((string) ($f['ultimo_sync_msg'] ?? '')) ?></small>
                <?php else: ?>—<?php endif; ?>
              </td>
              <td class="row-actions">
                <a href="configuracion.php?edit=<?= (int) $f['id'] ?>">Editar</a>
                <form method="post" style="display:inline" onsubmit="return confirm('¿Sincronizar padrón desde esta fuente?')">
                  <input type="hidden" name="action" value="sync">
                  <input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
                  <button type="submit" class="btn-small">Sync</button>
                </form>
                <form method="post" style="display:inline" onsubmit="return confirm('¿Eliminar fuente?')">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
                  <button type="submit" class="btn-small danger">Borrar</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
<?php endif; ?>
</main>
</body>
</html>
