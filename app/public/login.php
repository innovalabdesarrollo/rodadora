<?php

declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

use Rodadora\Auth;

Auth::boot();
if (Auth::check()) {
    header('Location: index.php');
    exit;
}

$error = null;
$next = (string) ($_GET['next'] ?? $_POST['next'] ?? 'index.php');
if ($next === '' || str_contains($next, '://') || str_starts_with($next, '//')) {
    $next = 'index.php';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        Auth::login(
            (string) ($_POST['email'] ?? ''),
            (string) ($_POST['password'] ?? '')
        );
        header('Location: ' . $next);
        exit;
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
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
  <title>Ingresar — La Rodadora</title>
  <link rel="stylesheet" href="assets/app.css">
</head>
<body class="login-body">
  <main class="login-card">
    <img class="login-logo" src="assets/logo-rodadora.jpeg" alt="La Rodadora">
    <h1>Acceso interno</h1>
    <p>Padrón de escuelas · Ciudad Juárez</p>
    <?php if ($error): ?><p class="flash" style="border-color:#8a3a3a"><?= h($error) ?></p><?php endif; ?>
    <form method="post" class="form-grid" style="grid-template-columns:1fr">
      <input type="hidden" name="next" value="<?= h($next) ?>">
      <label>Email
        <!-- type=text: en móvil type=email bloquea dominios .local y el submit “no hace nada” -->
        <input type="text" name="email" required autocomplete="username" inputmode="email" autocapitalize="off" autocorrect="off" spellcheck="false" value="<?= h((string) ($_POST['email'] ?? '')) ?>">
      </label>
      <label>Contraseña
        <input type="password" name="password" required autocomplete="current-password">
      </label>
      <div class="actions">
        <button type="submit" name="login" value="1">Entrar</button>
      </div>
    </form>
  </main>
</body>
</html>
