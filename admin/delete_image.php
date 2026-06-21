<?php
require_once __DIR__ . '/includes/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_check()) {
    json_response(['error' => 'Solicitud inválida.'], 400);
}

$path = $_POST['path'] ?? '';
if ($path === '') {
    json_response(['error' => 'Falta la ruta de la imagen.'], 400);
}

$ok = delete_project_image($path);
json_response(['ok' => $ok]);
