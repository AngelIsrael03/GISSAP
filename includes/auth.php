<?php
session_start();

require_once __DIR__ . '/db.php';

// Verificar si el paciente está logueado
function estaLogueado() {
    return isset($_SESSION['paciente_id']);
}

// Verificar si es admin
function esAdmin() {
    return isset($_SESSION['admin']) && $_SESSION['admin'] === true;
}

// Redirigir si no está logueado
function requiereLogin() {
    if (!estaLogueado()) {
        header('Location: /gissap/index.php');
        exit;
    }
}

// Redirigir si no es admin
function requiereAdmin() {
    if (!esAdmin()) {
        header('Location: /gissap/index.php');
        exit;
    }
}

// Registrar paciente nuevo
function registrarPaciente($conn, $datos) {
    // Verificar que el CURP no exista ya
    $stmt = query($conn, 
        'SELECT id FROM pacientes WHERE curp = ?', 
        's', [$datos['curp']]
    );
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        // Verificar si está dado de baja
        $stmt2 = query($conn, 'SELECT estatus FROM pacientes WHERE curp = ?', 's', [$datos['curp']]);
        $p = $stmt2->get_result()->fetch_assoc();
        if ($p && $p['estatus'] === 'baja') {
            return ['error' => true, 'mensaje' => 'Esta CURP pertenece a una cuenta dada de baja. Contacta al administrador para reactivarla.'];
        }
        return ['error' => true, 'mensaje' => 'Ya existe un paciente registrado con ese CURP.'];
    }

    $contrasena_hash = password_hash($datos['contrasena'], PASSWORD_BCRYPT);

    $stmt = query($conn,
        'INSERT INTO pacientes 
            (nombre_completo, curp, contrasena, fecha_nacimiento, sexo, telefono, email, alergias) 
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        'ssssssss',
        [
            $datos['nombre_completo'],
            strtoupper($datos['curp']),
            $contrasena_hash,
            $datos['fecha_nacimiento'],
            $datos['sexo'],
            $datos['telefono'],
            $datos['email'],
            $datos['alergias']
        ]
    );

    $nuevo_id = $conn->insert_id;

    // Iniciar sesión automáticamente tras registro
    $_SESSION['paciente_id']     = $nuevo_id;
    $_SESSION['paciente_nombre'] = $datos['nombre_completo'];
    $_SESSION['paciente_curp']   = strtoupper($datos['curp']);

    return ['error' => false, 'mensaje' => 'Registro exitoso.'];
}

// Iniciar sesión
function iniciarSesion($conn, $curp, $contrasena) {
    $stmt = query($conn,
        'SELECT id, nombre_completo, curp, contrasena, estatus FROM pacientes WHERE curp = ?',
        's', [strtoupper($curp)]
    );
    $result = $stmt->get_result();
    $paciente = $result->fetch_assoc();

    if (!$paciente) {
        return ['error' => true, 'mensaje' => 'CURP no encontrado.'];
    }

    if ($paciente['estatus'] === 'baja') {
        return ['error' => true, 'mensaje' => 'Esta cuenta ha sido dada de baja.'];
    }

    if (!password_verify($contrasena, $paciente['contrasena'])) {
        return ['error' => true, 'mensaje' => 'Contraseña incorrecta.'];
    }

    $_SESSION['paciente_id']     = $paciente['id'];
    $_SESSION['paciente_nombre'] = $paciente['nombre_completo'];
    $_SESSION['paciente_curp']   = $paciente['curp'];

    return ['error' => false, 'mensaje' => 'Sesión iniciada correctamente.'];
}

// Cerrar sesión
function cerrarSesion() {
    session_destroy();
    header('Location: /gissap/index.php');
    exit;
}
?>