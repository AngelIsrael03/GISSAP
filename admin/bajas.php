<?php
require_once __DIR__ . '/../includes/auth.php';
requiereAdmin();

$urgencias_activas = $conn->query('SELECT COUNT(*) FROM urgencias WHERE estatus_alerta = "ambulancia_en_camino"')->fetch_row()[0];

// Bajas registradas con datos del paciente
$stmt = $conn->query(
    'SELECT b.*, p.nombre_completo, p.curp, p.sexo, p.telefono, p.email, p.estatus
     FROM bajas b
     JOIN pacientes p ON b.paciente_id = p.id
     ORDER BY b.fecha DESC'
);
$bajas = $stmt->fetch_all(MYSQLI_ASSOC);

// Stats
$total_bajas         = $conn->query('SELECT COUNT(*) FROM bajas')->fetch_row()[0];
$bajas_voluntarias   = $conn->query('SELECT COUNT(*) FROM bajas WHERE motivo = "baja_voluntaria"')->fetch_row()[0];
$bajas_defuncion     = $conn->query('SELECT COUNT(*) FROM bajas WHERE motivo = "defuncion"')->fetch_row()[0];
$bajas_transferencia = $conn->query('SELECT COUNT(*) FROM bajas WHERE motivo = "transferencia"')->fetch_row()[0];
$bajas_termino     = $conn->query('SELECT COUNT(*) FROM bajas WHERE motivo = "termino_tratamiento"')->fetch_row()[0];
$bajas_cancelacion = $conn->query('SELECT COUNT(*) FROM bajas WHERE motivo = "cancelacion"')->fetch_row()[0];

$motivos_labels = [
    'termino_tratamiento' => 'Terminó tratamiento',
    'baja_voluntaria'     => 'Baja voluntaria',
    'transferencia'       => 'Transferencia',
    'defuncion'           => 'Defunción',
    'cancelacion'         => 'Cancelación',
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GISSAP — Bajas</title>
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
        <a href="/gissap/admin/bajas.php" class="nav-item active">
            <svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            Bajas
        </a>
        <a href="/gissap/admin/urgencias.php" class="nav-item <?= $urgencias_activas > 0 ? 'danger' : '' ?>">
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
            <span class="admin-topbar-title">Registro de bajas</span>
        </div>
        <div class="admin-badge">🛡 Panel administrativo</div>
    </div>

    <div class="dash-content">

        <!-- Stats -->
        <div class="admin-stats" style="grid-template-columns:repeat(3,1fr);margin-bottom:24px;">
            <div class="admin-stat">
                <div class="admin-stat-icon orange">
                    <svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/></svg>
                </div>
                <div>
                    <div class="admin-stat-value"><?= $total_bajas ?></div>
                    <div class="admin-stat-label">Total bajas</div>
                </div>
            </div>
            <div class="admin-stat">
                <div class="admin-stat-icon blue">
                    <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                </div>
                <div>
                    <div class="admin-stat-value"><?= $bajas_voluntarias ?></div>
                    <div class="admin-stat-label">Voluntarias</div>
                </div>
            </div>
            <div class="admin-stat">
                <div class="admin-stat-icon green">
                    <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                </div>
                <div>
                    <div class="admin-stat-value"><?= $bajas_transferencia ?></div>
                    <div class="admin-stat-label">Transferencias</div>
                </div>
            </div>
            <div class="admin-stat">
                <div class="admin-stat-icon red">
                    <svg viewBox="0 0 24 24"><path d="M20.84 4.61a5.5 5.5 0 00-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 00-7.78 7.78L12 21.23l8.84-8.84a5.5 5.5 0 000-7.78z"/></svg>
                </div>
                <div>
                    <div class="admin-stat-value"><?= $bajas_defuncion ?></div>
                    <div class="admin-stat-label">Defunciones</div>
                </div>
            </div>
            <div class="admin-stat">
                <div class="admin-stat-icon green">
                    <svg viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                </div>
                <div>
                    <div class="admin-stat-value"><?= $bajas_termino ?></div>
                    <div class="admin-stat-label">Terminó tratamiento</div>
                </div>
            </div>
        </div>

        <!-- Tabla bajas -->
        <div class="admin-panel">
            <div class="admin-panel-header">
                <span class="admin-panel-title">
                    📋 Historial de bajas
                    <span class="badge badge-muted" style="margin-left:8px;"><?= count($bajas) ?></span>
                </span>
            </div>

            <?php if (empty($bajas)): ?>
                <div style="text-align:center;padding:48px;color:var(--text-muted);">
                    <svg viewBox="0 0 24 24" style="width:40px;height:40px;stroke:var(--border-hover);fill:none;stroke-width:1.5;margin:0 auto 12px;">
                        <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/>
                    </svg>
                    <p>No hay bajas registradas</p>
                </div>
            <?php else: ?>
                <div class="admin-table-wrapper">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Paciente</th>
                                <th>CURP</th>
                                <th>Motivo</th>
                                <th>Observaciones</th>
                                <th>Fecha baja</th>
                                <th>Estatus</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bajas as $b):
                                $palabras  = explode(' ', $b['nombre_completo']);
                                $iniciales = '';
                                foreach (array_slice($palabras, 0, 2) as $w) {
                                    $iniciales .= strtoupper(mb_substr($w, 0, 1));
                                }
                            ?>
                            <tr>
                                <td>
                                    <div style="display:flex;align-items:center;gap:10px;">
                                        <div style="width:34px;height:34px;border-radius:50%;background:<?= $b['motivo'] === 'defuncion' ? '#6b7280' : 'linear-gradient(135deg,var(--primary),var(--primary-light))' ?>;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:0.75rem;color:#fff;flex-shrink:0;">
                                            <?= $iniciales ?>
                                        </div>
                                        <div style="font-weight:600;font-size:0.875rem;">
                                            <?= htmlspecialchars($b['nombre_completo']) ?>
                                        </div>
                                    </div>
                                </td>
                                <td style="font-family:monospace;font-size:0.78rem;"><?= htmlspecialchars($b['curp']) ?></td>
                                <td>
                                    <?php
                                    $badge_class = match($b['motivo']) {
                                        'defuncion'    => 'badge-error',
                                        'transferencia'=> 'badge-primary',
                                        'termino_tratamiento' => 'badge-success',
                                        default        => 'badge-muted'
                                    };
                                    ?>
                                    <span class="badge <?= $badge_class ?>">
                                        <?= $motivos_labels[$b['motivo']] ?? $b['motivo'] ?>
                                    </span>
                                </td>
                                <td style="font-size:0.82rem;color:var(--text-muted);max-width:180px;">
                                    <?= $b['observaciones'] ? htmlspecialchars(mb_substr($b['observaciones'], 0, 60)) . (strlen($b['observaciones']) > 60 ? '…' : '') : '—' ?>
                                </td>
                                <td style="font-size:0.82rem;">
                                    <?= date('d/m/Y', strtotime($b['fecha'])) ?>
                                    <div style="font-size:0.72rem;color:var(--text-muted);"><?= date('H:i', strtotime($b['fecha'])) ?> hrs</div>
                                </td>
                                <td>
                                    <span class="badge <?= $b['estatus'] === 'activo' ? 'badge-success' : 'badge-error' ?>">
                                        <?= $b['estatus'] === 'activo' ? 'Reactivado' : 'De baja' ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($b['estatus'] === 'baja'): ?>
                                        <form method="POST" action="/gissap/admin/pacientes.php"
                                              onsubmit="return confirm('¿Reactivar a <?= htmlspecialchars(addslashes($b['nombre_completo'])) ?>?')">
                                            <input type="hidden" name="paciente_id" value="<?= $b['paciente_id'] ?>">
                                            <button type="submit" name="reactivar" class="btn btn-sm btn-primary">
                                                Reactivar
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span style="font-size:0.78rem;color:var(--text-muted);">Ya reactivado</span>
                                    <?php endif; ?>
                                </td>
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
</script>

</body>
</html>