<?php

declare(strict_types=1);

use Rodadora\Auth;

/** @var string $current */
$current = $current ?? '';
$authUser = Auth::user();
?>
<nav class="topnav">
  <a class="brand" href="index.php" title="La Rodadora">
    <img src="assets/logo-rodadora.jpeg" alt="La Rodadora" width="220" height="46">
  </a>
  <a href="index.php" class="<?= $current === 'padron' ? 'active' : '' ?>">Padrón</a>
  <a href="mapa.php" class="<?= $current === 'mapa' ? 'active' : '' ?>">Mapa Juárez</a>
  <?php if (Auth::isAdmin()): ?>
  <a href="configuracion.php" class="<?= $current === 'config' ? 'active' : '' ?>">Configuración APIs</a>
  <a href="usuarios.php" class="<?= $current === 'usuarios' ? 'active' : '' ?>">Usuarios</a>
  <?php endif; ?>
  <span class="nav-spacer"></span>
  <?php if ($authUser): ?>
    <span class="nav-user"><?= htmlspecialchars($authUser['nombre'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> · <?= htmlspecialchars($authUser['rol'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
    <a href="logout.php">Salir</a>
  <?php endif; ?>
</nav>
