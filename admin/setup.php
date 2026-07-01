<?php
/**
 * setup.php — Configuración inicial del panel (una sola vez).
 * Crea admin/auth.json con la contraseña que elijas. Una vez creado el
 * archivo, esta página deja de funcionar (por seguridad) y deberás usar
 * login.php para entrar. Si necesitas cambiar la contraseña más adelante,
 * borra admin/auth.json desde tu administrador de archivos (cPanel/FTP) y
 * vuelve a visitar esta página.
 */

require_once __DIR__ . '/includes/functions.php';

define('AUTH_FILE', __DIR__ . '/auth.json');

$alreadyConfigured = file_exists(AUTH_FILE);
$error = '';
$success = false;

if (!$alreadyConfigured && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['password_confirm'] ?? '';

    if (strlen($password) < 8) {
        $error = 'La contraseña debe tener al menos 8 caracteres.';
    } elseif ($password !== $confirm) {
        $error = 'Las contraseñas no coinciden.';
    } else {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $ok = file_put_contents(AUTH_FILE, json_encode(['password_hash' => $hash]));
        if ($ok === false) {
            $error = 'No se pudo guardar la configuración. Revisa los permisos de la carpeta admin/.';
        } else {
            $success = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuración inicial — Voeux Media Admin</title>
    <link rel="stylesheet" href="admin.css?v=<?php echo ADMIN_ASSET_VERSION; ?>">
</head>
<body class="admin-auth-page">
    <div class="auth-box">
        <img class="auth-logo" src="../imagenes/LogoVoeux_blanco.png" alt="Voeux Media">
        <p class="auth-subtitle">Configuración inicial del panel</p>

        <?php if ($alreadyConfigured): ?>
            <p class="auth-message">El panel ya está configurado.</p>
            <a class="btn-primary" href="login.php">Ir a iniciar sesión</a>
        <?php elseif ($success): ?>
            <p class="auth-message auth-message--success">Contraseña guardada correctamente.</p>
            <a class="btn-primary" href="login.php">Ir a iniciar sesión</a>
        <?php else: ?>
            <p class="auth-message">Elige la contraseña que vas a usar para entrar al panel. Guárdala bien, no hay forma de recuperarla desde aquí.</p>
            <?php if ($error): ?><p class="auth-error"><?php echo htmlspecialchars($error); ?></p><?php endif; ?>
            <form method="POST">
                <label>Contraseña<input type="password" name="password" minlength="8" required autofocus></label>
                <label>Confirmar contraseña<input type="password" name="password_confirm" minlength="8" required></label>
                <button type="submit" class="btn-primary">Guardar contraseña</button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
