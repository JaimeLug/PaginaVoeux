<?php
require_once __DIR__ . '/includes/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_check()) {
    json_response(['error' => 'Solicitud inválida.'], 400);
}

$order = $_POST['order'] ?? [];
if (!is_array($order) || empty($order)) {
    json_response(['error' => 'No se recibió un orden válido.'], 400);
}

$projects = load_projects();

// Reasignar el campo "order" según la posición en la lista recibida.
$pos = 1;
foreach ($order as $id) {
    if (isset($projects[$id])) {
        $projects[$id]['order'] = $pos;
        $pos++;
    }
}

// Cualquier proyecto que no viniera en la lista (por seguridad) se manda al final.
foreach ($projects as $id => &$p) {
    if (!in_array($id, $order, true)) {
        $p['order'] = $pos++;
    }
}
unset($p);

if (!save_projects($projects)) {
    json_response(['error' => 'No se pudo guardar el nuevo orden.'], 500);
}

json_response(['ok' => true]);
