<?php
require_once __DIR__ . '/../../src/bootstrap.php';

Auth::start();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $config = Config::getCurrent($GLOBALS['db']);
    $ok = Auth::attemptLogin($_POST['username'] ?? '', $_POST['password'] ?? '', $config);
    if ($ok) {
        header('Location: settings.php');
        exit;
    }
    $error = 'Usuario o contraseña incorrectos.';
}

if (Auth::isLoggedIn()) {
    header('Location: settings.php');
    exit;
}
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Agente - Login</title>
<link rel="stylesheet" href="assets/admin.css">
</head>
<body>
<div class="login-box">
    <h1>Agente</h1>
    <?php if ($error) : ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <form method="post">
        <label>Usuario</label>
        <input type="text" name="username" required autofocus>
        <label>Contraseña</label>
        <input type="password" name="password" required>
        <button type="submit">Entrar</button>
    </form>
</div>
</body>
</html>
