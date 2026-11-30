<?php
require_once __DIR__ . '/../../src/bootstrap.php';
Auth::requireLogin();

$db = $GLOBALS['db'];

$conversationId = isset($_GET['id']) ? (int) $_GET['id'] : null;

if ($conversationId) {
    $stmt = $db->prepare('SELECT wa_number FROM conversations WHERE id = ?');
    $stmt->execute(array($conversationId));
    $conversation = $stmt->fetch(PDO::FETCH_ASSOC);

    $stmt = $db->prepare('SELECT * FROM messages WHERE conversation_id = ? ORDER BY id ASC');
    $stmt->execute(array($conversationId));
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $conversations = $db->query('SELECT * FROM conversations ORDER BY last_message_at DESC LIMIT 100')->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Agente - Conversaciones</title>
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
<?php if ($conversationId && $conversation) : ?>
    <p><a href="conversations.php">&larr; Volver</a></p>
    <h2><?php echo htmlspecialchars($conversation['wa_number']); ?></h2>
    <table class="table">
        <thead><tr><th>Fecha</th><th>Dirección</th><th>Rol</th><th>Mensaje</th><th>Estado</th></tr></thead>
        <tbody>
        <?php foreach ($messages as $m) : ?>
            <tr>
                <td><?php echo htmlspecialchars($m['created_at']); ?></td>
                <td><?php echo htmlspecialchars($m['direction']); ?></td>
                <td><?php echo htmlspecialchars($m['role']); ?></td>
                <td><?php echo nl2br(htmlspecialchars($m['body'])); ?></td>
                <td>
                    <?php echo htmlspecialchars($m['status'] ?? ''); ?>
                    <?php if (!empty($m['error_message'])) : ?>
                        <br><small class="error-text"><?php echo htmlspecialchars($m['error_message']); ?></small>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php elseif ($conversationId) : ?>
    <p>Conversación no encontrada.</p>
<?php else : ?>
    <h2>Conversaciones recientes</h2>
    <table class="table">
        <thead><tr><th>Número</th><th>Creada</th><th>Último mensaje</th></tr></thead>
        <tbody>
        <?php foreach ($conversations as $c) : ?>
            <tr>
                <td><a href="conversations.php?id=<?php echo (int) $c['id']; ?>"><?php echo htmlspecialchars($c['wa_number']); ?></a></td>
                <td><?php echo htmlspecialchars($c['created_at']); ?></td>
                <td><?php echo htmlspecialchars($c['last_message_at'] ?? ''); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
</div>
</body>
</html>
