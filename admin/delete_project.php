<?php
require_once __DIR__ . '/includes/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_check()) {
    header('Location: index.php');
    exit;
}

$id = $_POST['id'] ?? '';
$projects = load_projects();

if (isset($projects[$id])) {
    unset($projects[$id]);
    save_projects($projects);
}

header('Location: index.php');
exit;
