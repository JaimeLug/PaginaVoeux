<?php
require_once __DIR__ . '/includes/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_check()) {
    header('Location: nosotros.php');
    exit;
}

// Convierte un textarea "un párrafo por línea" en una lista, ignorando vacíos.
function lines_to_list(string $raw): array
{
    return array_values(array_filter(
        array_map('trim', explode("\n", str_replace("\r", '', $raw))),
        fn($l) => $l !== ''
    ));
}

$logosJson = $_POST['clientLogos_json'] ?? '[]';
$logos = json_decode($logosJson, true);

$data = [
    'manifestoHeadline' => trim($_POST['manifestoHeadline'] ?? ''),
    'manifestoParagraphs' => lines_to_list($_POST['manifestoParagraphs'] ?? ''),
    'aboutLabel' => trim($_POST['aboutLabel'] ?? ''),
    'aboutParagraphs' => lines_to_list($_POST['aboutParagraphs'] ?? ''),
    'clientsTitle' => trim($_POST['clientsTitle'] ?? ''),
    'clientLogos' => is_array($logos) ? array_values($logos) : [],
];

save_nosotros($data);

header('Location: nosotros.php?saved=1');
exit;
