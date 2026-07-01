<?php
require_once __DIR__ . '/includes/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_check()) {
    header('Location: hero.php');
    exit;
}

$rawEntries = $_POST['entries'] ?? [];
$entries = [];

foreach ($rawEntries as $raw) {
    $brand = trim($raw['brand'] ?? '');
    if ($brand === '') {
        continue; // fila vacía, se ignora
    }

    $slug = preg_replace('/[^a-zA-Z0-9_\-]/', '', trim($raw['slug'] ?? ''));
    if ($slug === '') {
        $slug = slugify($brand) . '-' . substr(md5((string) microtime(true)), 0, 6);
    }

    $entries[] = [
        'slug' => $slug,
        'brand' => $brand,
        'campaign' => trim($raw['campaign'] ?? ''),
        'vimeoId' => trim($raw['vimeoId'] ?? ''),
        'heroPoster' => trim($raw['heroPoster'] ?? ''),
        'brandLogo' => trim($raw['brandLogo'] ?? ''),
        'link' => trim($raw['link'] ?? ''),
        'ctaText' => trim($raw['ctaText'] ?? ''),
        'isVertical' => !empty($raw['isVertical']),
    ];
}

save_home_hero($entries);

header('Location: hero.php?saved=1');
exit;
