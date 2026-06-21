<?php
require_once __DIR__ . '/includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
    ]);
}

define('AUTH_FILE', __DIR__ . '/auth.json');

if (!file_exists(AUTH_FILE)) {
    header('Location: setup.php');
    exit;
}

if (!empty($_SESSION['admin_logged_in'])) {
    header('Location: index.php');
    exit;
}

$error = '';

// Límite simple de intentos para frenar fuerza bruta básica.
if (empty($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
    $_SESSION['login_locked_until'] = 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (time() < ($_SESSION['login_locked_until'] ?? 0)) {
        $error = 'Demasiados intentos fallidos. Espera un minuto e intenta de nuevo.';
    } else {
        $auth = json_decode(file_get_contents(AUTH_FILE), true);
        $password = $_POST['password'] ?? '';

        if ($auth && password_verify($password, $auth['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['last_activity'] = time();
            $_SESSION['login_attempts'] = 0;
            header('Location: index.php');
            exit;
        }

        $_SESSION['login_attempts']++;
        if ($_SESSION['login_attempts'] >= 5) {
            $_SESSION['login_locked_until'] = time() + 60;
            $_SESSION['login_attempts'] = 0;
        }
        $error = 'Contraseña incorrecta.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión — Voeux Media Admin</title>
    <link rel="stylesheet" href="admin.css">
</head>
<body class="admin-auth-page">
    <div class="auth-box">
        <h1>Voeux Media</h1>
        <p class="auth-subtitle">Panel administrativo</p>

        <?php if (isset($_GET['expired'])): ?>
            <p class="auth-message">Tu sesión expiró por inactividad. Entra de nuevo.</p>
        <?php endif; ?>
        <?php if ($error): ?><p class="auth-error"><?php echo htmlspecialchars($error); ?></p><?php endif; ?>

        <form method="POST">
            <label>Contraseña<input type="password" name="password" required autofocus></label>
            <button type="submit" class="btn-primary">Entrar</button>
        </form>
    </div>
</body>
</html>
