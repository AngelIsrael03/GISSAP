<?php
require_once __DIR__ . '/includes/auth.php';
requiereLogin();

$error   = '';
$success = '';

// Datos del paciente
$stmt    = query($conn, 'SELECT * FROM pacientes WHERE id = ?', 'i', [$_SESSION['paciente_id']]);
$paciente = $stmt->get_result()->fetch_assoc();

// Procesar baja voluntaria
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['solicitar_baja'])) {
    $motivo_baja = $_POST['motivo_baja'] ?? '';

    if (empty($motivo_baja)) {
        $error = 'Selecciona un motivo de baja.';
    } else {
        // Registrar baja
        query($conn,
            'INSERT INTO bajas (paciente_id, motivo, observaciones) VALUES (?, ?, ?)',
            'iss',
            [$_SESSION['paciente_id'], $motivo_baja, $_POST['observaciones'] ?? '']
        );
        // Cambiar estatus del paciente
        query($conn,
            'UPDATE pacientes SET estatus = "baja" WHERE id = ?',
            'i', [$_SESSION['paciente_id']]
        );
        // Cerrar sesión
        session_destroy();
        header('Location: /gissap/index.php?baja=1');
        exit;
    }
}

// Calcular edad
$edad = date_diff(date_create($paciente['fecha_nacimiento']), date_create('today'))->y;

// Iniciales
$palabras  = explode(' ', $paciente['nombre_completo']);
$iniciales = '';
foreach (array_slice($palabras, 0, 2) as $p) {
    $iniciales .= strtoupper(mb_substr($p, 0, 1));
}

// Total citas
$stmt = query($conn,
    'SELECT COUNT(*) as t FROM citas WHERE paciente_id = ?',
    'i', [$_SESSION['paciente_id']]
);
$total_citas = $stmt->get_result()->fetch_assoc()['t'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GISSAP — Mi perfil</title>
    <link rel="stylesheet" href="/gissap/assets/css/style.css">
    <link rel="stylesheet" href="/gissap/assets/css/dashboard.css">
    <link rel="stylesheet" href="/gissap/assets/css/perfil.css">
</head>
<body class="perfil-body">

<!-- SIDEBAR -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
        <div class="sidebar-logo-icon">
            <svg viewBox="0 0 24 24"><path d="M12 2v20M2 12h20" stroke-width="2.5"/></svg>
        </div>
        <div class="sidebar-logo-text">
            <span class="sidebar-logo-name">GISSAP</span>
            <span class="sidebar-logo-sub">Sistema Hospitalario</span>
        </div>
    </div>
    <nav class="sidebar-nav">
        <span class="nav-section-label">Principal</span>
        <a href="/gissap/dashboard.php" class="nav-item">
            <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
            Mi panel
        </a>
        <a href="/gissap/perfil.php" class="nav-item active">
            <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            Mi perfil
        </a>
        <span class="nav-section-label">Servicios</span>
        <a href="/gissap/citas.php" class="nav-item">
            <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
            Mis citas
        </a>
        <a href="/gissap/farmacia.php" class="nav-item">
            <svg viewBox="0 0 24 24"><path d="M9 3H5a2 2 0 00-2 2v4m6-6h10a2 2 0 012 2v4M9 3v18m0 0h10a2 2 0 002-2V9M9 21H5a2 2 0 01-2-2V9m0 0h18"/></svg>
            Farmacia
        </a>
        <a href="/gissap/urgencias.php" class="nav-item urgencia">
            <svg viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
            Urgencias
        </a>
    </nav>
    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="sidebar-avatar"><?= $iniciales ?></div>
            <div class="sidebar-user-info">
                <div class="sidebar-user-name"><?= htmlspecialchars(explode(' ', $paciente['nombre_completo'])[0]) ?></div>
                <div class="sidebar-user-role">Paciente activo</div>
            </div>
        </div>
        <a href="/gissap/dashboard.php?logout=1" class="nav-item" style="color:rgba(255,255,255,0.4);">
            <svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            Cerrar sesión
        </a>
    </div>
</aside>

<!-- MAIN -->
<main class="dash-main">
    <div class="topbar">
        <div style="display:flex;align-items:center;gap:12px;">
            <button class="hamburger" onclick="toggleSidebar()">
                <svg viewBox="0 0 24 24"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
            </button>
            <span class="topbar-title">Mi perfil</span>
        </div>
        <a href="/gissap/dashboard.php" class="btn btn-sm btn-outline">← Volver</a>
    </div>

    <div class="dash-content">

        <?php if ($error): ?>
            <div class="alert alert-error mb-2">⚠️ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- Hero -->
        <div class="perfil-hero">
            <div class="perfil-hero-avatar"><?= $iniciales ?></div>
            <div class="perfil-hero-info">
                <div class="perfil-hero-nombre"><?= htmlspecialchars($paciente['nombre_completo']) ?></div>
                <div class="perfil-hero-curp"><?= htmlspecialchars($paciente['curp']) ?></div>
                <div class="perfil-hero-badges">
                    <span class="perfil-hero-badge">
                        <span class="dot"></span> Paciente activo
                    </span>
                    <span class="perfil-hero-badge">📅 <?= $total_citas ?> cita<?= $total_citas !== 1 ? 's' : '' ?> registrada<?= $total_citas !== 1 ? 's' : '' ?></span>
                    <span class="perfil-hero-badge">🎂 <?= $edad ?> años</span>
                </div>
            </div>
        </div>

        <!-- Grid de datos -->
        <div class="perfil-grid">

            <!-- Datos personales -->
            <div class="perfil-section">
                <div class="perfil-section-header">
                    <div class="perfil-section-icon">
                        <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    </div>
                    <span class="perfil-section-title">Datos personales</span>
                </div>
                <div class="perfil-section-body">
                    <div class="dato-item">
                        <span class="dato-label">Nombre completo</span>
                        <span class="dato-valor"><?= htmlspecialchars($paciente['nombre_completo']) ?></span>
                    </div>
                    <div class="dato-item">
                        <span class="dato-label">CURP</span>
                        <span class="dato-valor monospace"><?= htmlspecialchars($paciente['curp']) ?></span>
                    </div>
                    <div class="dato-item">
                        <span class="dato-label">Fecha de nacimiento</span>
                        <span class="dato-valor"><?= date('d/m/Y', strtotime($paciente['fecha_nacimiento'])) ?> (<?= $edad ?> años)</span>
                    </div>
                    <div class="dato-item">
                        <span class="dato-label">Sexo</span>
                        <span class="dato-valor"><?= ucfirst($paciente['sexo']) ?></span>
                    </div>
                    <div class="dato-item">
                        <span class="dato-label">Fecha de registro</span>
                        <span class="dato-valor"><?= date('d/m/Y', strtotime($paciente['fecha_registro'])) ?></span>
                    </div>
                </div>
            </div>

            <!-- Datos de contacto y médicos -->
            <div class="perfil-section">
                <div class="perfil-section-header">
                    <div class="perfil-section-icon">
                        <svg viewBox="0 0 24 24"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07A19.5 19.5 0 013.07 9.8 19.79 19.79 0 01.22 1.18 2 2 0 012.22 0h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L6.91 7.91a16 16 0 006.29 6.29l1.28-1.28a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 16.92z"/></svg>
                    </div>
                    <span class="perfil-section-title">Contacto y salud</span>
                </div>
                <div class="perfil-section-body">
                    <div class="dato-item">
                        <span class="dato-label">Teléfono</span>
                        <span class="dato-valor <?= empty($paciente['telefono']) ? 'vacio' : '' ?>">
                            <?= $paciente['telefono'] ? htmlspecialchars($paciente['telefono']) : 'No registrado' ?>
                        </span>
                    </div>
                    <div class="dato-item">
                        <span class="dato-label">Correo electrónico</span>
                        <span class="dato-valor <?= empty($paciente['email']) ? 'vacio' : '' ?>">
                            <?= $paciente['email'] ? htmlspecialchars($paciente['email']) : 'No registrado' ?>
                        </span>
                    </div>
                    <div class="dato-item">
                        <span class="dato-label">Alergias conocidas</span>
                        <span class="dato-valor <?= empty($paciente['alergias']) ? 'vacio' : '' ?>">
                            <?= $paciente['alergias'] ? htmlspecialchars($paciente['alergias']) : 'Ninguna registrada' ?>
                        </span>
                    </div>
                    <div class="dato-item">
                        <span class="dato-label">Estatus</span>
                        <span class="dato-valor">
                            <span class="badge badge-success">Activo</span>
                        </span>
                    </div>
                </div>
            </div>

        </div>

        <!-- Dar de baja -->
        <div class="baja-card">
            <div class="baja-info">
                <div class="baja-icon">
                    <svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                </div>
                <div class="baja-texto">
                    <h4>Solicitar baja del sistema</h4>
                    <p>Si deseas darte de baja, tu cuenta quedará desactivada y tus datos serán conservados en el historial.</p>
                </div>
            </div>
            <button class="btn btn-danger btn-sm" onclick="abrirModalBaja()">
                Solicitar baja
            </button>
        </div>

    </div>
</main>

<!-- OVERLAY SIDEBAR -->
<div class="sidebar-overlay" id="overlay" onclick="toggleSidebar()"></div>

<!-- MODAL BAJA -->
<div class="modal-overlay" id="modal-baja" style="display:none;">
    <div class="modal-card">
        <div class="modal-header">
            <div class="modal-header-icon">
                <svg viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
            </div>
            <div>
                <h3>Solicitar baja</h3>
                <p>Esta acción cerrará tu cuenta</p>
            </div>
        </div>
        <form method="POST" action="">
            <div class="modal-body">
                <div class="form-group">
                    <label for="motivo_baja">Motivo de baja *</label>
                    <select id="motivo_baja" name="motivo_baja" class="form-control" required>
                        <option value="">Seleccionar motivo...</option>
                        <option value="termino_tratamiento">Terminó tratamiento</option>
                        <option value="baja_voluntaria">Baja voluntaria</option>
                        <option value="transferencia">Transferencia a otro hospital</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="observaciones">Observaciones</label>
                    <textarea
                        id="observaciones"
                        name="observaciones"
                        class="form-control"
                        placeholder="Información adicional (opcional)..."
                        rows="3"
                        style="resize:vertical;"
                    ></textarea>
                </div>
                <div class="alert alert-error" style="margin-bottom:0;">
                    ⚠️ Esta acción cerrará tu sesión y desactivará tu cuenta.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModalBaja()">Cancelar</button>
                <button type="submit" name="solicitar_baja" class="btn btn-danger">Confirmar baja</button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('overlay').classList.toggle('visible');
    document.body.style.overflow =
        document.getElementById('sidebar').classList.contains('open') ? 'hidden' : '';
}

function abrirModalBaja() {
    document.getElementById('modal-baja').style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function cerrarModalBaja() {
    document.getElementById('modal-baja').style.display = 'none';
    document.body.style.overflow = '';
}
</script>

</body>
</html>