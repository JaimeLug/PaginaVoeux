<?php
require_once __DIR__ . '/includes/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_check()) {
    header('Location: index.php');
    exit;
}

$projects = load_projects();
$isNew = ($_POST['is_new'] ?? '0') === '1';
$originalId = $_POST['original_id'] ?? '';

$title = trim($_POST['title'] ?? '');
$brand = trim($_POST['brand'] ?? '');

if ($isNew) {
    $rawId = trim($_POST['id'] ?? '');
    $id = $rawId !== '' ? slugify($rawId) : slugify($title !== '' ? $title : $brand);
    // Evitar colisión con un id existente.
    $baseId = $id;
    $n = 2;
    while (isset($projects[$id])) {
        $id = $baseId . '-' . $n;
        $n++;
    }
} else {
    $id = $originalId;
    if (!isset($projects[$id])) {
        header('Location: index.php');
        exit;
    }
}

$mediaSlugInput = trim($_POST['mediaSlug'] ?? '');
$mediaSlug = $mediaSlugInput !== '' ? preg_replace('/[^a-zA-Z0-9_\-]/', '', $mediaSlugInput) : $id;

$descriptionLines = array_values(array_filter(
    array_map('trim', explode("\n", str_replace("\r", '', $_POST['description'] ?? ''))),
    fn($line) => $line !== ''
));

$highlight = trim($_POST['highlight'] ?? '');

$project = [
    'id' => $id,
    'order' => (int) ($_POST['order'] ?? 99),
    'brand' => $brand,
];

$client = trim($_POST['client'] ?? '');
if ($client !== '') {
    $project['client'] = $client;
}

$services = array_values(array_filter(array_map('trim', $_POST['services'] ?? []), fn($s) => $s !== ''));
if (!empty($services)) {
    $project['services'] = $services;
}

$year = trim($_POST['year'] ?? '');
if ($year !== '') {
    $project['year'] = $year;
}

$coverPositionY = trim($_POST['coverPositionY'] ?? '');
if ($coverPositionY !== '') {
    $project['coverPositionY'] = $coverPositionY;
}

$project['title'] = $title;

if (($_POST['gridSpan'] ?? '') === '2') {
    $project['gridSpan'] = 2;
}

$project['description'] = $descriptionLines;
$project['highlight'] = $highlight !== '' ? $highlight : null;

$heroVimeoId = trim($_POST['heroVimeoId'] ?? '');
if ($heroVimeoId !== '') {
    $project['heroVimeoId'] = $heroVimeoId;
}

$project['mediaSlug'] = $mediaSlug;

$brandLogo = trim($_POST['brandLogo'] ?? '');
if ($brandLogo !== '') {
    $project['brandLogo'] = $brandLogo;
}

// content_blocks: el editor en admin.js mantiene el JSON actualizado en este campo oculto.
$blocksJson = $_POST['content_blocks_json'] ?? '[]';
$blocks = json_decode($blocksJson, true);
$project['content_blocks'] = is_array($blocks) ? $blocks : [];

// Si cambió el id (caso nuevo proyecto, o edición que decidiera renombrarlo en el futuro),
// quitamos el id viejo y guardamos bajo el nuevo.
if (!$isNew) {
    unset($projects[$originalId]);
}
$projects[$id] = $project;

save_projects($projects);

header('Location: edit.php?id=' . urlencode($id) . '&saved=1');
exit;
