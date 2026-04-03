<?php
require_once __DIR__ . '/includes/auth.php';
requiereLogin();

// Datos del paciente
$stmt = query($conn,
    'SELECT * FROM pacientes WHERE id = ?',
    'i', [$_SESSION['paciente_id']]
);
$paciente = $stmt->get_result()->fetch_assoc();

// Citas próximas
$stmt = query($conn,
    'SELECT c.*, m.nombre as medico_nombre, m.especialidad
     FROM citas c
     JOIN medicos m ON c.medico_id = m.id
     WHERE c.paciente_id = ? AND c.fecha >= CURDATE() AND c.estatus = "pendiente"
     ORDER BY c.fecha ASC, c.hora ASC
     LIMIT 5',
    'i', [$_SESSION['paciente_id']]
);
$citas_proximas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Total citas
$stmt = query($conn, 'SELECT COUNT(*) as total FROM citas WHERE paciente_id = ?', 'i', [$_SESSION['paciente_id']]);
$total_citas = $stmt->get_result()->fetch_assoc()['total'];

$stmt = query($conn, 'SELECT COUNT(*) as total FROM citas WHERE paciente_id = ? AND estatus = "pendiente"', 'i', [$_SESSION['paciente_id']]);
$citas_pendientes = $stmt->get_result()->fetch_assoc()['total'];

$stmt = query($conn, 'SELECT COUNT(*) as total FROM citas WHERE paciente_id = ? AND estatus = "completada"', 'i', [$_SESSION['paciente_id']]);
$citas_completadas = $stmt->get_result()->fetch_assoc()['total'];

$stmt = query($conn, 'SELECT COUNT(*) as total FROM citas WHERE paciente_id = ? AND estatus = "cancelada"', 'i', [$_SESSION['paciente_id']]);
$citas_canceladas = $stmt->get_result()->fetch_assoc()['total'];

// Citas completadas
$stmt = query($conn,
    'SELECT COUNT(*) as total FROM citas WHERE paciente_id = ? AND estatus = "completada"',
    'i', [$_SESSION['paciente_id']]
);
$citas_completadas = $stmt->get_result()->fetch_assoc()['total'];

// Citas farmacia próximas
$stmt = query($conn,
    'SELECT COUNT(*) as total FROM citas_farmacia
     WHERE paciente_id = ? AND fecha >= CURDATE() AND estatus = "pendiente"',
    'i', [$_SESSION['paciente_id']]
);
$farmacia_pendientes = $stmt->get_result()->fetch_assoc()['total'];

// Iniciales del paciente para el avatar
$palabras  = explode(' ', $paciente['nombre_completo']);
$iniciales = '';
foreach (array_slice($palabras, 0, 2) as $p) {
    $iniciales .= strtoupper(mb_substr($p, 0, 1));
}

// Calcular edad
$edad = date_diff(date_create($paciente['fecha_nacimiento']), date_create('today'))->y;

// Logout
if (isset($_GET['logout'])) {
    cerrarSesion();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GISSAP — Mi panel</title>
    <link rel="stylesheet" href="/gissap/assets/css/style.css">
    <link rel="stylesheet" href="/gissap/assets/css/dashboard.css">
</head>

<div class="sidebar-overlay" id="overlay" onclick="toggleSidebar()"></div>

<script>
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('overlay');
    sidebar.classList.toggle('open');
    overlay.classList.toggle('visible');
    document.body.style.overflow = sidebar.classList.contains('open') ? 'hidden' : '';
}
</script>
<body class="dash-body">

<!-- ── SIDEBAR ── -->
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

        <a href="/gissap/dashboard.php" class="nav-item active">
            <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
            Mi panel
        </a>

        <a href="/gissap/perfil.php" class="nav-item">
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

<!-- ── MAIN ── -->
<main class="dash-main">

    <!-- Top bar -->
    <div class="topbar">
    <div style="display:flex; align-items:center; gap:12px;">
        <button class="hamburger" onclick="toggleSidebar()" aria-label="Menú">
            <svg viewBox="0 0 24 24">
                <line x1="3" y1="6"  x2="21" y2="6"/>
                <line x1="3" y1="12" x2="21" y2="12"/>
                <line x1="3" y1="18" x2="21" y2="18"/>
            </svg>
        </button>
        <span class="topbar-title">Mi panel</span>
    </div>
    <div class="topbar-right">
        <div class="topbar-badge">
            <div class="topbar-dot"></div>
            Paciente activo
        </div>
    </div>
</div>

    <div class="dash-content">

        <!-- Bienvenida -->
        <div class="welcome-card">
            <div class="welcome-text">
                <h2>Hola, <?= htmlspecialchars(explode(' ', $paciente['nombre_completo'])[0]) ?> 👋</h2>
                <p>Bienvenido a tu panel de salud. Aquí puedes gestionar tus citas y servicios.</p>
            </div>
            <div class="welcome-icon">
                <svg viewBox="0 0 24 24"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
            </div>
        </div>

        <!-- Stats -->
        <div class="stats-grid" style="grid-template-columns:repeat(4,1fr);">
            <div class="stat-card">
                <div class="stat-icon blue">
                    <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                </div>
                <div class="stat-info">
                    <div class="stat-value"><?= $total_citas ?></div>
                    <div class="stat-label">Citas totales</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon orange">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 8v4l3 3"/></svg>
                </div>
                <div class="stat-info">
                    <div class="stat-value"><?= $citas_pendientes ?></div>
                    <div class="stat-label">Pendientes</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green">
                    <svg viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                </div>
                <div class="stat-info">
                    <div class="stat-value"><?= $citas_completadas ?></div>
                    <div class="stat-label">Completadas</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon red">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                </div>
                <div class="stat-info">
                    <div class="stat-value"><?= $citas_canceladas ?></div>
                    <div class="stat-label">Canceladas</div>
                </div>
            </div>
        </div>

        <!-- Acciones rápidas -->
        <div class="section-header">
            <span class="section-title">Acciones rápidas</span>
        </div>
        <div class="acciones-grid">
            <a href="/gissap/citas.php?nueva=1" class="accion-card cita">
                <div class="accion-icon blue">
                    <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18M12 14v4M10 16h4"/></svg>
                </div>
                <div>
                    <div class="accion-title">Agendar cita</div>
                    <div class="accion-desc">Programa una consulta con tu médico</div>
                </div>
                <span class="accion-arrow">Agendar →</span>
            </a>

            <a href="/gissap/farmacia.php" class="accion-card farmacia">
                <div class="accion-icon green">
                    <svg viewBox="0 0 24 24"><path d="M9 3H5a2 2 0 00-2 2v4m6-6h10a2 2 0 012 2v4M9 3v18m0 0h10a2 2 0 002-2V9M9 21H5a2 2 0 01-2-2V9m0 0h18"/></svg>
                </div>
                <div>
                    <div class="accion-title">Cita en farmacia</div>
                    <div class="accion-desc">Agenda la recogida de tu medicamento</div>
                </div>
                <span class="accion-arrow">Ir a farmacia →</span>
            </a>

            <a href="/gissap/urgencias.php" class="accion-card urgencia">
                <div class="accion-icon red">
                    <svg viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                </div>
                <div>
                    <div class="accion-title">Urgencias</div>
                    <div class="accion-desc">Solicita ayuda de emergencia inmediata</div>
                </div>
                <span class="accion-arrow">Activar →</span>
            </a>
        </div>

        <!-- Panel inferior -->
        <div class="bottom-grid">

            <!-- Citas próximas -->
            <div class="panel">
                <div class="panel-header">
                    <span class="panel-title">Citas próximas</span>
                    <a href="/gissap/citas.php" class="btn btn-sm btn-outline">Ver todas</a>
                </div>
                <?php if (empty($citas_proximas)): ?>
                    <div class="empty-state">
                        <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                        <p>No tienes citas próximas.<br>¡Agenda una ahora!</p>
                    </div>
                <?php else: ?>
                    <table class="citas-table">
                        <thead>
                            <tr>
                                <th>Médico</th>
                                <th>Fecha</th>
                                <th>Área</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($citas_proximas as $c): ?>
                            <tr>
                                <td>
                                    <div class="cita-doctor"><?= htmlspecialchars($c['medico_nombre']) ?></div>
                                    <div class="cita-especialidad"><?= htmlspecialchars($c['especialidad']) ?></div>
                                </td>
                                <td>
                                    <div class="cita-fecha"><?= date('d/m/Y', strtotime($c['fecha'])) ?></div>
                                    <div class="cita-hora"><?= substr($c['hora'], 0, 5) ?> hrs</div>
                                </td>
                                <td><span class="badge badge-primary"><?= ucfirst($c['area']) ?></span></td>
                                <td><span class="badge badge-success">Pendiente</span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

            <!-- Perfil rápido -->
            <div class="panel">
                <div class="panel-header">
                    <span class="panel-title">Mi perfil</span>
                    <a href="/gissap/perfil.php" class="btn btn-sm btn-outline">Ver completo</a>
                </div>
                <div class="perfil-panel">
                    <div class="perfil-avatar"><?= $iniciales ?></div>
                    <div class="perfil-nombre"><?= htmlspecialchars($paciente['nombre_completo']) ?></div>
                    <div class="perfil-curp"><?= htmlspecialchars($paciente['curp']) ?></div>
                    <div class="perfil-datos">
                        <div class="perfil-dato">
                            <span class="perfil-dato-label">Edad</span>
                            <span class="perfil-dato-valor"><?= $edad ?> años</span>
                        </div>
                        <div class="perfil-dato">
                            <span class="perfil-dato-label">Sexo</span>
                            <span class="perfil-dato-valor"><?= ucfirst($paciente['sexo']) ?></span>
                        </div>
                        <div class="perfil-dato">
                            <span class="perfil-dato-label">Teléfono</span>
                            <span class="perfil-dato-valor"><?= $paciente['telefono'] ?: '—' ?></span>
                        </div>
                        <div class="perfil-dato">
                            <span class="perfil-dato-label">Alergias</span>
                            <span class="perfil-dato-valor"><?= $paciente['alergias'] ?: 'Ninguna' ?></span>
                        </div>
                        <div class="perfil-dato">
                            <span class="perfil-dato-label">Estatus</span>
                            <span class="perfil-dato-valor"><span class="badge badge-success">Activo</span></span>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</main>

</body>
</html>