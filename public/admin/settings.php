<?php
require_once __DIR__ . '/../../src/bootstrap.php';
Auth::requireLogin();

$db = $GLOBALS['db'];
$config = Config::getCurrent($db);
$saved = isset($_GET['saved']);
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Agente - Configuración</title>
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
        <div class="alert alert-success">Configuración guardada.</div>
    <?php endif; ?>

    <form method="post" action="settings_save.php">
        <h2>Agente</h2>
        <label>Nombre del agente</label>
        <input type="text" name="agent_name" value="<?php echo htmlspecialchars($config['agent_name']); ?>" required>

        <label>System prompt</label>
        <textarea name="system_prompt" rows="8"><?php echo htmlspecialchars($config['system_prompt']); ?></textarea>

        <h2>OpenAI</h2>
        <label>API key</label>
        <input type="password" name="openai_api_key" autocomplete="new-password"
               placeholder="Deja en blanco para conservar la actual"
               value="<?php echo htmlspecialchars(Config::maskedForDisplay($config, 'openai_api_key')); ?>">

        <?php $modelIsKnown = array_key_exists($config['openai_model'], Config::$commonModels); ?>
        <label>Modelo</label>
        <select id="openai_model_select">
            <?php foreach (Config::$commonModels as $modelId => $modelLabel) : ?>
                <option value="<?php echo htmlspecialchars($modelId); ?>" <?php echo ($modelId === $config['openai_model']) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($modelLabel); ?>
                </option>
            <?php endforeach; ?>
            <option value="__custom__" <?php echo !$modelIsKnown ? 'selected' : ''; ?>>Otro (escribir manualmente)</option>
        </select>
        <input type="text" id="openai_model" name="openai_model" value="<?php echo htmlspecialchars($config['openai_model']); ?>"
               placeholder="nombre exacto del modelo"
               style="margin-top:6px; <?php echo $modelIsKnown ? 'display:none;' : ''; ?>">
        <p class="help-block">Si tu modelo no está en la lista, elige "Otro" y escríbelo exactamente como lo da OpenAI.</p>

        <h2>WhatsApp (Meta Cloud API)</h2>
        <label>Phone Number ID</label>
        <input type="text" name="wa_phone_number_id" value="<?php echo htmlspecialchars($config['wa_phone_number_id']); ?>">

        <label>Access Token</label>
        <input type="password" name="wa_access_token" autocomplete="new-password"
               placeholder="Deja en blanco para conservar el actual"
               value="<?php echo htmlspecialchars(Config::maskedForDisplay($config, 'wa_access_token')); ?>">

        <label>Verify Token</label>
        <input type="text" name="wa_verify_token" value="<?php echo htmlspecialchars($config['wa_verify_token']); ?>">

        <label>App Secret</label>
        <input type="password" name="wa_app_secret" autocomplete="new-password"
               placeholder="Deja en blanco para conservar el actual"
               value="<?php echo htmlspecialchars(Config::maskedForDisplay($config, 'wa_app_secret')); ?>">

        <label>Business Account ID</label>
        <input type="text" name="wa_business_account_id" value="<?php echo htmlspecialchars($config['wa_business_account_id']); ?>">

        <div class="actions">
            <button type="submit">Guardar</button>
        </div>
    </form>
</div>
<script>
document.getElementById('openai_model_select').addEventListener('change', function () {
    var modelInput = document.getElementById('openai_model');
    if (this.value === '__custom__') {
        modelInput.style.display = '';
        modelInput.value = '';
        modelInput.focus();
    } else {
        modelInput.value = this.value;
        modelInput.style.display = 'none';
    }
});
</script>
</body>
</html>
