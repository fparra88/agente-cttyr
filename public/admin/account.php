<?php
require_once __DIR__ . '/../../src/bootstrap.php';
Auth::requireLogin();

$db = $GLOBALS['db'];
$config = Config::getCurrent($db);
$saved = isset($_GET['saved']);
$error = isset($_GET['error']) ? $_GET['error'] : '';
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Agente - Cuenta</title>
<link rel="stylesheet" href="assets/admin.css">
</head>
<body>
<header class="topbar">
    <strong>Agente</strong>
    <nav>
        <a href="settings.php">Configuración</a>
        <a href="conversations.php">Conversaciones</a>
        <a href="account.php">Cuenta</a>
        <a href="logout.php">Salir</a>
    </nav>
</header>

<div class="container">
    <?php if ($saved) : ?>
        <div class="alert alert-success">Credenciales actualizadas. Usa el nuevo usuario/contraseña la próxima vez que entres.</div>
    <?php endif; ?>
    <?php if ($error === 'wrong_password') : ?>
        <div class="alert alert-error">La contraseña actual no es correcta.</div>
    <?php elseif ($error === 'mismatch') : ?>
        <div class="alert alert-error">La contraseña nueva y su confirmación no coinciden.</div>
    <?php elseif ($error === 'too_short') : ?>
        <div class="alert alert-error">La contraseña nueva debe tener al menos 8 caracteres.</div>
    <?php endif; ?>

    <form method="post" action="account_save.php">
        <h2>Usuario y contraseña</h2>
        <label>Usuario</label>
        <input type="text" name="new_username" value="<?php echo htmlspecialchars($config['admin_username']); ?>" required>

        <label>Contraseña actual</label>
        <input type="password" name="current_password" required autocomplete="current-password">

        <label>Contraseña nueva (deja en blanco para no cambiarla)</label>
        <input type="password" name="new_password" autocomplete="new-password">

        <label>Confirmar contraseña nueva</label>
        <input type="password" name="new_password_confirm" autocomplete="new-password">

        <div class="actions">
            <button type="submit">Guardar</button>
        </div>
    </form>
</div>
</body>
</html>
