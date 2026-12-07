<?php

declare(strict_types=1);

/** @var string $current */
$current = $current ?? '';
?>
<nav class="topnav">
  <a href="index.php" class="<?= $current === 'padron' ? 'active' : '' ?>">Padrón</a>
  <a href="mapa.php" class="<?= $current === 'mapa' ? 'active' : '' ?>">Mapa Juárez</a>
  <a href="configuracion.php" class="<?= $current === 'config' ? 'active' : '' ?>">Configuración APIs</a>
  <a href="api/escuelas.php" target="_blank" rel="noopener">API JSON</a>
</nav>
