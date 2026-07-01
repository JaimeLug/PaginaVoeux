<?php
require_once __DIR__ . '/includes/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_check()) {
    json_response(['error' => 'Solicitud inválida.'], 400);
}

if (!isset($_FILES['file'])) {
    json_response(['error' => 'No se recibió ningún archivo.'], 400);
}

$result = handle_nosotros_logo_upload($_FILES['file']);
if (isset($result['error'])) {
    json_response($result, 400);
}

json_response($result);
