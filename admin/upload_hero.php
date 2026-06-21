<?php
require_once __DIR__ . '/includes/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_check()) {
    json_response(['error' => 'Solicitud inválida.'], 400);
}

$slug = $_POST['slug'] ?? '';
$kind = $_POST['kind'] ?? ''; // 'poster' | 'logo'

if ($slug === '' || !isset($_FILES['file'])) {
    json_response(['error' => 'Faltan datos (slug o archivo).'], 400);
}

$result = handle_hero_image_upload($_FILES['file'], $slug, $kind);

if (isset($result['error'])) {
    json_response($result, 400);
}

json_response($result);
