<?php
require_once __DIR__ . '/includes/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_check()) {
    json_response(['error' => 'Solicitud inválida.'], 400);
}

$slug = $_POST['slug'] ?? '';
$kind = $_POST['kind'] ?? 'gallery'; // 'gallery' | 'portada'

if ($slug === '' || !isset($_FILES['file'])) {
    json_response(['error' => 'Faltan datos (slug o archivo).'], 400);
}

$forcedName = $kind === 'portada' ? 'portada' : null;

$result = handle_image_upload($_FILES['file'], $slug, $forcedName);

if (isset($result['error'])) {
    json_response($result, 400);
}

json_response($result);
