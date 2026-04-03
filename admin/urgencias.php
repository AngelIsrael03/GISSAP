<?php
require_once __DIR__ . '/../includes/auth.php';
requiereAdmin();

$success = '';

// Marcar urgencia como atendida
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['marcar_atendida'])) {
    $id = intval($_POST['urgencia_id']);
    query($conn,
        'UPDATE urgencias SET estatus_alerta = "atendida" WHERE id = ?',
        'i', [$id]
    );
    $success = 'Urgencia marcada como atendida.';
}

// Marcar todas como atendidas
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['atender_todas'])) {
    $conn->query('UPDATE urgencias SET estatus_alerta = "atendida" WHERE estatus_alerta = "ambulancia_en_camino"');
    $success = 'Todas las urgencias han sido marcadas como atendidas.';
}

$urgencias_activas = $conn->query('SELECT COUNT(*) FROM urgencias WHERE estatus_alerta = "ambulancia_en_camino"')->fetch_row()[0];

// Urgencias activas
$stmt = $conn->query(
    'SELECT u.*, p.nombre_completo, p.curp, p.telefono, p.sexo, p.alergias,
            TIMESTAMPDIFF(MINUTE, u.fecha, NOW()) as minutos_transcurridos
     FROM urgencias u
     JOIN pacientes p ON u.paciente_id = p.id
     WHERE u.estatus_alerta = "ambulancia_en_camino"
     ORDER BY u.fecha ASC'
);
$activas = $stmt->fetch_all(MYSQLI_ASSOC);

// Historial urgencias atendidas
$stmt = $conn->query(
    'SELECT u.*, p.nombre_completo, p.curp, p.telefono
     FROM urgencias u
     JOIN pacientes p ON u.paciente_id = p.id
     WHERE u.estatus_alerta = "atendida"
     ORDER BY u.fecha DESC
     LIMIT 20'
);
$historial = $stmt->fetch_all(MYSQLI_ASSOC);

// Stats
$total_urgencias  = $conn->query('SELECT COUNT(*) FROM urgencias')->fetch_row()[0];
$total_atendidas  = $conn->query('SELECT COUNT(*) FROM urgencias WHERE estatus_alerta = "atendida"')->fetch_row()[0];
$total_hoy        = $conn->query('SELECT COUNT(*) FROM urgencias WHERE DATE(fecha) = CURDATE()')->fetch_row()[0];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GISSAP — Urgencias Admin</title>
    <link rel="stylesheet" href="/gissap/assets/css/style.css">
    <link rel="stylesheet" href="/gissap/assets/css/dashboard.css">
    <link rel="stylesheet" href="/gissap/assets/css/admin.css">
</head>
<body class="admin-body">

<!-- SIDEBAR -->
<aside class="sidebar admin-sidebar" id="sidebar">
    <div class="sidebar-logo">
        <div class="sidebar-logo-icon" style="background:#3b82f6;">
            <svg viewBox="0 0 24 24"><path d="M12 2v20M2 12h20" stroke-width="2.5"/></svg>
        </div>
        <div class="sidebar-logo-text">
            <span class="sidebar-logo-name">GISSAP</span>
            <span class="sidebar-logo-sub">Administrador</span>
        </div>
    </div>
    <nav class="sidebar-nav">
        <span class="nav-section-label">Panel</span>
        <a href="/gissap/admin/index.php" class="nav-item">
            <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
            Dashboard
        </a>
        <span class="nav-section-label">Gestión</span>
        <a href="/gissap/admin/pacientes.php" class="nav-item">
            <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
            Pacientes
        </a>
        <a href="/gissap/admin/citas.php" class="nav-item">
            <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
            Citas
        </a>
        <a href="/gissap/admin/bajas.php" class="nav-item">
            <svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            Bajas
        </a>
        <a href="/gissap/admin/urgencias.php" class="nav-item active <?= $urgencias_activas > 0 ? 'danger' : '' ?>">
            <svg viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
            Urgencias
            <?php if ($urgencias_activas > 0): ?>
                <span style="margin-left:auto;background:#dc2626;color:#fff;font-size:0.68rem;font-weight:700;padding:2px 7px;border-radius:99px;"><?= $urgencias_activas ?></span>
            <?php endif; ?>
        </a>
    </nav>
    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="sidebar-avatar" style="background:#3b82f6;">AD</div>
            <div class="sidebar-user-info">
                <div class="sidebar-user-name"><?= htmlspecialchars($_SESSION['admin_nombre']) ?></div>
                <div class="sidebar-user-role">Administrador</div>
            </div>
        </div>
        <a href="/gissap/admin/index.php?logout_admin=1" class="nav-item" style="color:rgba(255,255,255,0.4);">
            <svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            Cerrar sesión
        </a>
    </div>
</aside>

<!-- MAIN -->
<main class="admin-main">
    <div class="admin-topbar">
        <div style="display:flex;align-items:center;gap:12px;">
            <button class="hamburger" onclick="toggleSidebar()">
                <svg viewBox="0 0 24 24"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
            </button>
            <span class="admin-topbar-title">Módulo de urgencias</span>
        </div>
        <div style="display:flex;align-items:center;gap:10px;">
            <?php if ($urgencias_activas > 0): ?>
                <form method="POST" action="" onsubmit="return confirm('¿Marcar todas las urgencias como atendidas?')">
                    <button type="submit" name="atender_todas" class="btn btn-sm btn-danger">
                        ✓ Atender todas (<?= $urgencias_activas ?>)
                    </button>
                </form>
            <?php endif; ?>
            <div class="admin-badge">🛡 Panel administrativo</div>
        </div>
    </div>

    <div class="dash-content">

        <?php if ($success): ?>
            <div class="alert alert-success mb-2">✅ <?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="admin-stats" style="grid-template-columns:repeat(3,1fr);margin-bottom:24px;">
            <div class="admin-stat">
                <div class="admin-stat-icon red">
                    <svg viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/></svg>
                </div>
                <div>
                    <div class="admin-stat-value" style="<?= $urgencias_activas > 0 ? 'color:#dc2626;' : '' ?>"><?= $urgencias_activas ?></div>
                    <div class="admin-stat-label">Activas ahora</div>
                </div>
            </div>
            <div class="admin-stat">
                <div class="admin-stat-icon green">
                    <svg viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                </div>
                <div>
                    <div class="admin-stat-value"><?= $total_atendidas ?></div>
                    <div class="admin-stat-label">Atendidas</div>
                </div>
            </div>
            <div class="admin-stat">
                <div class="admin-stat-icon orange">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 8v4l3 3"/></svg>
                </div>
                <div>
                    <div class="admin-stat-value"><?= $total_hoy ?></div>
                    <div class="admin-stat-label">Alertas hoy</div>
                </div>
            </div>
        </div>

        <!-- Urgencias activas -->
        <div style="margin-bottom:8px;display:flex;align-items:center;justify-content:space-between;">
            <span class="section-title" style="font-size:1rem;font-weight:700;color:<?= $urgencias_activas > 0 ? '#dc2626' : 'var(--primary-dark)' ?>;">
                <?= $urgencias_activas > 0 ? '🚨' : '✅' ?>
                <?= $urgencias_activas > 0 ? "Urgencias activas ({$urgencias_activas})" : 'Sin urgencias activas' ?>
            </span>
        </div>

        <?php if (empty($activas)): ?>
            <div class="admin-panel" style="margin-bottom:24px;">
                <div style="text-align:center;padding:48px;color:var(--text-muted);">
                    <svg viewBox="0 0 24 24" style="width:48px;height:48px;stroke:#059669;fill:none;stroke-width:1.5;margin:0 auto 14px;">
                        <path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
                    </svg>
                    <p style="font-size:1rem;font-weight:600;color:#059669;">Todo bajo control</p>
                    <p style="font-size:0.875rem;margin-top:4px;">No hay urgencias activas en este momento</p>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($activas as $u):
                $palabras  = explode(' ', $u['nombre_completo']);
                $iniciales = '';
                foreach (array_slice($palabras, 0, 2) as $w) {
                    $iniciales .= strtoupper(mb_substr($w, 0, 1));
                }
                $mins = intval($u['minutos_transcurridos']);
                $tiempo = $mins < 60
                    ? "Hace {$mins} min"
                    : 'Hace ' . floor($mins/60) . 'h ' . ($mins%60) . 'min';
            ?>
            <div class="urgencia-activa-card">
                <div class="urgencia-activa-header">
                    <div class="urgencia-paciente">
                        <div class="urgencia-avatar"><?= $iniciales ?></div>
                        <div>
                            <div class="urgencia-nombre"><?= htmlspecialchars($u['nombre_completo']) ?></div>
                            <div class="urgencia-curp"><?= htmlspecialchars($u['curp']) ?></div>
                        </div>
                    </div>
                    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                        <div class="urgencia-timer">
                            <div class="urgencia-timer-dot"></div>
                            <?= $tiempo ?>
                        </div>
                        <form method="POST" action="" style="display:inline;">
                            <input type="hidden" name="urgencia_id" value="<?= $u['id'] ?>">
                            <button type="submit" name="marcar_atendida" class="btn btn-sm btn-primary">
                                ✓ Marcar atendida
                            </button>
                        </form>
                    </div>
                </div>

                <div class="urgencia-activa-body">
                    <div class="urgencia-dato">
                        <div class="urgencia-dato-label">Teléfono</div>
                        <div class="urgencia-dato-valor"><?= $u['telefono'] ?: 'No registrado' ?></div>
                    </div>
                    <div class="urgencia-dato">
                        <div class="urgencia-dato-label">Sexo</div>
                        <div class="urgencia-dato-valor"><?= ucfirst($u['sexo']) ?></div>
                    </div>
                    <div class="urgencia-dato">
                        <div class="urgencia-dato-label">Alergias</div>
                        <div class="urgencia-dato-valor" style="<?= $u['alergias'] ? 'color:var(--error);' : '' ?>">
                            <?= $u['alergias'] ? htmlspecialchars(mb_substr($u['alergias'], 0, 30)) : 'Ninguna' ?>
                        </div>
                    </div>
                    <div class="urgencia-dato">
                        <div class="urgencia-dato-label">Hora alerta</div>
                        <div class="urgencia-dato-valor"><?= date('H:i', strtotime($u['fecha'])) ?> hrs</div>
                    </div>
                    <div class="urgencia-dato">
                        <div class="urgencia-dato-label">Fecha</div>
                        <div class="urgencia-dato-valor"><?= date('d/m/Y', strtotime($u['fecha'])) ?></div>
                    </div>
                    <div class="urgencia-dato">
                        <div class="urgencia-dato-label">Estatus</div>
                        <div class="urgencia-dato-valor" style="color:#dc2626;">🚨 En camino</div>
                    </div>
                </div>

                <div class="urgencia-activa-footer">
                    <?php if ($u['latitud']): ?>
                        <div class="urgencia-ubicacion">
                            <svg viewBox="0 0 24 24" width="16" height="16" style="width:16px;height:16px;flex-shrink:0;">
                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/>
                                <circle cx="12" cy="10" r="3"/>
                            </svg>
                            <span><?= htmlspecialchars(mb_substr($u['direccion_aproximada'] ?? '', 0, 80)) ?></span>
                        </div>
                        <a href="https://www.google.com/maps?q=<?= $u['latitud'] ?>,<?= $u['longitud'] ?>"
                           target="_blank"
                           class="btn btn-sm btn-outline"
                           style="flex-shrink:0;">
                            📍 Ver en Google Maps
                        </a>
                    <?php else: ?>
                        <span style="font-size:0.82rem;color:var(--text-muted);">📍 Sin ubicación registrada</span>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <!-- Historial atendidas -->
        <div class="admin-panel">
            <div class="admin-panel-header">
                <span class="admin-panel-title">📋 Historial de urgencias atendidas</span>
                <span class="badge badge-success"><?= $total_atendidas ?> atendidas</span>
            </div>

            <?php if (empty($historial)): ?>
                <div style="text-align:center;padding:32px;color:var(--text-muted);font-size:0.875rem;">
                    Sin historial de urgencias atendidas
                </div>
            <?php else: ?>
                <div class="admin-table-wrapper">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Paciente</th>
                                <th>CURP</th>
                                <th>Teléfono</th>
                                <th>Fecha alerta</th>
                                <th>Hora</th>
                                <th>Ubicación</th>
                                <th>Estatus</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($historial as $u): ?>
                            <tr>
                                <td style="font-weight:600;"><?= htmlspecialchars($u['nombre_completo']) ?></td>
                                <td style="font-family:monospace;font-size:0.78rem;"><?= htmlspecialchars($u['curp']) ?></td>
                                <td><?= $u['telefono'] ?: '—' ?></td>
                                <td><?= date('d/m/Y', strtotime($u['fecha'])) ?></td>
                                <td><?= date('H:i', strtotime($u['fecha'])) ?> hrs</td>
                                <td>
                                    <?php if ($u['latitud']): ?>
                                        <a href="https://www.google.com/maps?q=<?= $u['latitud'] ?>,<?= $u['longitud'] ?>"
                                           target="_blank" class="btn btn-sm btn-outline" style="font-size:0.75rem;">
                                            📍 Ver mapa
                                        </a>
                                    <?php else: ?>
                                        <span style="color:var(--text-muted);font-size:0.82rem;">Sin ubicación</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge badge-success">Atendida</span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    </div>
</main>

<div class="sidebar-overlay" id="overlay" onclick="toggleSidebar()"></div>

<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('overlay').classList.toggle('visible');
    document.body.style.overflow =
        document.getElementById('sidebar').classList.contains('open') ? 'hidden' : '';
}

// Auto-refresh cada 30 segundos para detectar nuevas urgencias
setTimeout(() => location.reload(), 30000);
</script>

</body>
</html>