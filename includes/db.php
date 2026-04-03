<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'gissap');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    die(json_encode([
        'error' => true,
        'mensaje' => 'Error de conexión a la base de datos: ' . $e->getMessage()
    ]));
}

// Función helper para consultas seguras
function query($conn, $sql, $tipos = '', $params = []) {
    $stmt = $conn->prepare($sql);
    if ($tipos && $params) {
        $stmt->bind_param($tipos, ...$params);
    }
    $stmt->execute();
    return $stmt;
}
?>