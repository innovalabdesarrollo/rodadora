<?php

declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

use Rodadora\Auth;
use Rodadora\UsuarioRepository;

Auth::requireAdmin();

function h(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$error = null;
$flash = null;
$usuarios = [];
$edit = null;
$me = Auth::user();

try {
    $repo = UsuarioRepository::make();

    if (isset($_GET['edit'])) {
        $edit = $repo->find((int) $_GET['edit']);
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = (string) ($_POST['action'] ?? 'save');

        if ($action === 'toggle') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id === (int) ($me['id'] ?? 0)) {
                throw new RuntimeException('No puedes desactivar tu propia cuenta');
            }
            $row = $repo->find($id);
            if (!$row) {
                throw new RuntimeException('Usuario no encontrado');
            }
            $repo->setActivo($id, !(bool) $row['activo']);
            $flash = ((bool) $row['activo']) ? 'Usuario desactivado.' : 'Usuario activado.';
        } else {
            $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int) $_POST['id'] : null;
            if ($id === (int) ($me['id'] ?? 0) && ($_POST['rol'] ?? '') !== 'admin') {
                throw new RuntimeException('No puedes quitarte el rol admin a ti mismo');
            }
            $repo->save([
                'email' => (string) ($_POST['email'] ?? ''),
                'nombre' => (string) ($_POST['nombre'] ?? ''),
                'rol' => (string) ($_POST['rol'] ?? 'personal'),
                'activo' => isset($_POST['activo']),
                'password' => (string) ($_POST['password'] ?? ''),
            ], $id);
            $flash = $id ? 'Usuario actualizado.' : 'Usuario creado.';
            $edit = null;
        }
    }

    $usuarios = $repo->all();
} catch (Throwable $e) {
    $error = $e->getMessage();
    try {
        $usuarios = UsuarioRepository::make()->all();
    } catch (Throwable) {
        $usuarios = [];
    }
}

$current = 'usuarios';
?>
<!DOCTYPE html>
<html lang="es-MX">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Usuarios — La Rodadora</title>
  <link rel="stylesheet" href="assets/app.css">
</head>
<body>
<?php require __DIR__ . '/_nav.php'; ?>
<header>
  <div>
    <h1>Usuarios</h1>
    <p>Administradores y personal · solo admins pueden gestionar cuentas</p>
  </div>
</header>
<main>
<?php if ($flash): ?><p class="flash"><?= h($flash) ?></p><?php endif; ?>
<?php if ($error): ?><p class="flash" style="border-color:#8a3a3a"><?= h($error) ?></p><?php endif; ?>

<section class="panel">
  <h2><?= $edit ? 'Editar usuario' : 'Nuevo usuario' ?></h2>
  <form method="post" class="form-grid">
    <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int) $edit['id'] ?>"><?php endif; ?>
    <label>Nombre
      <input name="nombre" required value="<?= h($edit['nombre'] ?? '') ?>">
    </label>
    <label>Email
      <input type="email" name="email" required value="<?= h($edit['email'] ?? '') ?>" autocomplete="off">
    </label>
    <label>Rol
      <select name="rol" required>
        <option value="personal" <?= ($edit['rol'] ?? '') === 'personal' ? 'selected' : '' ?>>Personal</option>
        <option value="admin" <?= ($edit['rol'] ?? '') === 'admin' ? 'selected' : '' ?>>Administrador</option>
      </select>
    </label>
    <label>Contraseña<?= $edit ? ' (vacío = no cambiar)' : '' ?>
      <input type="password" name="password" <?= $edit ? '' : 'required' ?> minlength="8" autocomplete="new-password">
    </label>
    <label class="check">
      <input type="checkbox" name="activo" <?= !isset($edit['activo']) || $edit['activo'] ? 'checked' : '' ?>>
      Activo
    </label>
    <div class="actions full">
      <button type="submit"><?= $edit ? 'Guardar' : 'Crear usuario' ?></button>
      <?php if ($edit): ?><a class="btn-link" href="usuarios.php">Cancelar</a><?php endif; ?>
    </div>
  </form>
</section>

<section class="panel">
  <h2>Cuentas</h2>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Nombre</th>
          <th>Email</th>
          <th>Rol</th>
          <th>Estado</th>
          <th>Último acceso</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($usuarios as $u): ?>
        <tr>
          <td><?= h((string) $u['nombre']) ?></td>
          <td><?= h((string) $u['email']) ?></td>
          <td><span class="tag"><?= h((string) $u['rol']) ?></span></td>
          <td><?= !empty($u['activo']) ? 'Activo' : 'Inactivo' ?></td>
          <td><?= h((string) ($u['last_login_at'] ?? '—')) ?></td>
          <td class="row-actions">
            <a href="usuarios.php?edit=<?= (int) $u['id'] ?>">Editar</a>
            <?php if ((int) $u['id'] !== (int) ($me['id'] ?? 0)): ?>
            <form method="post" style="display:inline" onsubmit="return confirm('¿Cambiar estado del usuario?')">
              <input type="hidden" name="action" value="toggle">
              <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
              <button class="btn-small" type="submit"><?= !empty($u['activo']) ? 'Desactivar' : 'Activar' ?></button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
</main>
</body>
</html>
