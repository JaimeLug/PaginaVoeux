<?php
/**
 * Incluir al inicio de cualquier página protegida del panel.
 * Redirige a login.php si no hay sesión activa.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
    ]);
}

require_once __DIR__ . '/functions.php';

if (empty($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

// Sesión inactiva por más de 2 horas: forzar nuevo login.
$maxIdleSeconds = 2 * 60 * 60;
if (!empty($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $maxIdleSeconds) {
    session_unset();
    session_destroy();
    header('Location: login.php?expired=1');
    exit;
}
$_SESSION['last_activity'] = time();
