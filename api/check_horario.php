<?php
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

if (!estaLogueado()) {
    echo json_encode(['error' => true, 'mensaje' => 'No autorizado']);
    exit;
}

$medico_id = intval($_GET['medico_id'] ?? 0);
$fecha     = $_GET['fecha'] ?? '';
$tipo      = $_GET['tipo'] ?? 'medica'; // medica | farmacia

if (!$medico_id && $tipo === 'medica') {
    echo json_encode(['ocupados' => []]);
    exit;
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
    echo json_encode(['error' => true, 'mensaje' => 'Fecha inválida']);
    exit;
}

if ($tipo === 'farmacia') {
    $stmt = query($conn,
        'SELECT hora FROM citas_farmacia
         WHERE fecha = ? AND estatus != "cancelada"',
        's', [$fecha]
    );
} else {
    $stmt = query($conn,
        'SELECT hora FROM citas
         WHERE medico_id = ? AND fecha = ? AND estatus != "cancelada"',
        'is', [$medico_id, $fecha]
    );
}

$result  = $stmt->get_result();
$ocupados = [];
while ($row = $result->fetch_assoc()) {
    $ocupados[] = substr($row['hora'], 0, 5);
}

echo json_encode(['ocupados' => $ocupados]);