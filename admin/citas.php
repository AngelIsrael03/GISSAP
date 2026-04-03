<?php
require_once __DIR__ . '/../includes/auth.php';
requiereAdmin();

$success = '';
$error   = '';

$urgencias_activas = $conn->query('SELECT COUNT(*) FROM urgencias WHERE estatus_alerta = "ambulancia_en_camino"')->fetch_row()[0];

// Cambiar estatus de cita médica
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cambiar_estatus_cita'])) {
    $id      = intval($_POST['cita_id']);
    $estatus = $_POST['nuevo_estatus'] ?? '';
    if (in_array($estatus, ['pendiente', 'completada', 'cancelada'])) {
        query($conn, 'UPDATE citas SET estatus = ? WHERE id = ?', 'si', [$estatus, $id]);
        $success = 'Estado de cita actualizado correctamente.';
    }
}

// Cambiar estatus de cita farmacia
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cambiar_estatus_farmacia'])) {
    $id      = intval($_POST['farmacia_id']);
    $estatus = $_POST['nuevo_estatus_farmacia'] ?? '';
    if (in_array($estatus, ['pendiente', 'completada', 'cancelada'])) {
        query($conn, 'UPDATE citas_farmacia SET estatus = ? WHERE id = ?', 'si', [$estatus, $id]);
        $success = 'Estado de cita de farmacia actualizado correctamente.';
    }
}

// Filtros
$filtro_fecha  = $_GET['fecha']   ?? date('Y-m-d');
$filtro_area   = $_GET['area']    ?? '';
$filtro_status = $_GET['estatus'] ?? '';

// Citas médicas
$sql = 'SELECT c.*, p.nombre_completo, p.curp, p.telefono,
               m.nombre as medico_nombre, m.especialidad
        FROM citas c
        JOIN pacientes p ON c.paciente_id = p.id
        JOIN medicos m ON c.medico_id = m.id
        WHERE c.fecha = ?';
$params = [$filtro_fecha];
$types  = 's';

if ($filtro_area) {
    $sql    .= ' AND c.area = ?';
    $params[] = $filtro_area;
    $types   .= 's';
}
if ($filtro_status) {
    $sql    .= ' AND c.estatus = ?';
    $params[] = $filtro_status;
    $types   .= 's';
}
$sql .= ' ORDER BY c.hora ASC';

$stmt       = query($conn, $sql, $types, $params);
$citas      = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Citas farmacia del mismo día
$sql2 = 'SELECT cf.*, p.nombre_completo, p.curp, p.telefono
         FROM citas_farmacia cf
         JOIN pacientes p ON cf.paciente_id = p.id
         WHERE cf.fecha = ?';
$params2 = [$filtro_fecha];
$types2  = 's';

if ($filtro_status) {
    $sql2    .= ' AND cf.estatus = ?';
    $params2[] = $filtro_status;
    $types2   .= 's';
}
$sql2 .= ' ORDER BY cf.hora ASC';

$stmt2       = query($conn, $sql2, $types2, $params2);
$citas_farm  = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);

// Stats del día
$total_dia       = $conn->query("SELECT COUNT(*) FROM citas WHERE fecha = '{$filtro_fecha}'")->fetch_row()[0];
$completadas_dia = $conn->query("SELECT COUNT(*) FROM citas WHERE fecha = '{$filtro_fecha}' AND estatus = 'completada'")->fetch_row()[0];
$canceladas_dia  = $conn->query("SELECT COUNT(*) FROM citas WHERE fecha = '{$filtro_fecha}' AND estatus = 'cancelada'")->fetch_row()[0];
$pendientes_dia  = $conn->query("SELECT COUNT(*) FROM citas WHERE fecha = '{$filtro_fecha}' AND estatus = 'pendiente'")->fetch_row()[0];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GISSAP — Gestión de Citas</title>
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
        <a href="/gissap/admin/citas.php" class="nav-item active">
            <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
            Citas
        </a>
        <a href="/gissap/admin/bajas.php" class="nav-item">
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
            <span class="admin-topbar-title">Gestión de citas</span>
        </div>
        <div class="admin-badge">🛡 Panel administrativo</div>
    </div>

    <div class="dash-content">

        <?php if ($success): ?>
            <div class="alert alert-success mb-2">✅ <?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <!-- Filtros -->
        <div class="admin-panel" style="margin-bottom:20px;">
            <div class="admin-panel-header">
                <span class="admin-panel-title">🔍 Filtros</span>
            </div>
            <div style="padding:18px 24px;">
                <form method="GET" action="" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
                    <div class="form-group" style="margin-bottom:0;flex:1;min-width:140px;">
                        <label>Fecha</label>
                        <input type="date" name="fecha" class="form-control" value="<?= $filtro_fecha ?>">
                    </div>
                    <div class="form-group" style="margin-bottom:0;flex:1;min-width:140px;">
                        <label>Área</label>
                        <select name="area" class="form-control">
                            <option value="">Todas las áreas</option>
                            <option value="consulta"        <?= $filtro_area === 'consulta'        ? 'selected' : '' ?>>Consulta</option>
                            <option value="urgencias"       <?= $filtro_area === 'urgencias'       ? 'selected' : '' ?>>Urgencias</option>
                            <option value="hospitalizacion" <?= $filtro_area === 'hospitalizacion' ? 'selected' : '' ?>>Hospitalización</option>
                        </select>
                    </div>
                    <div class="form-group" style="margin-bottom:0;flex:1;min-width:140px;">
                        <label>Estado</label>
                        <select name="estatus" class="form-control">
                            <option value="">Todos los estados</option>
                            <option value="pendiente"  <?= $filtro_status === 'pendiente'  ? 'selected' : '' ?>>Pendiente</option>
                            <option value="completada" <?= $filtro_status === 'completada' ? 'selected' : '' ?>>Completada</option>
                            <option value="cancelada"  <?= $filtro_status === 'cancelada'  ? 'selected' : '' ?>>Cancelada</option>
                        </select>
                    </div>
                    <div style="display:flex;gap:8px;">
                        <button type="submit" class="btn btn-primary">Filtrar</button>
                        <a href="/gissap/admin/citas.php" class="btn btn-outline">Hoy</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Stats del día -->
        <div class="admin-stats" style="grid-template-columns:repeat(4,1fr);margin-bottom:24px;">
            <div class="admin-stat">
                <div class="admin-stat-icon blue">
                    <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                </div>
                <div>
                    <div class="admin-stat-value"><?= $total_dia ?></div>
                    <div class="admin-stat-label">Total del día</div>
                </div>
            </div>
            <div class="admin-stat">
                <div class="admin-stat-icon orange">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 8v4l3 3"/></svg>
                </div>
                <div>
                    <div class="admin-stat-value"><?= $pendientes_dia ?></div>
                    <div class="admin-stat-label">Pendientes</div>
                </div>
            </div>
            <div class="admin-stat">
                <div class="admin-stat-icon green">
                    <svg viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                </div>
                <div>
                    <div class="admin-stat-value"><?= $completadas_dia ?></div>
                    <div class="admin-stat-label">Completadas</div>
                </div>
            </div>
            <div class="admin-stat">
                <div class="admin-stat-icon red">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                </div>
                <div>
                    <div class="admin-stat-value"><?= $canceladas_dia ?></div>
                    <div class="admin-stat-label">Canceladas</div>
                </div>
            </div>
        </div>

        <!-- Tabla citas médicas -->
        <div class="admin-panel" style="margin-bottom:20px;">
            <div class="admin-panel-header">
                <span class="admin-panel-title">
                    📅 Citas médicas — <?= date('d/m/Y', strtotime($filtro_fecha)) ?>
                    <span class="badge badge-muted" style="margin-left:8px;"><?= count($citas) ?></span>
                </span>
            </div>

            <?php if (empty($citas)): ?>
                <div style="text-align:center;padding:36px;color:var(--text-muted);">
                    <p>No hay citas médicas para esta fecha</p>
                </div>
            <?php else: ?>
                <div class="admin-table-wrapper">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Paciente</th>
                                <th>Médico</th>
                                <th>Hora</th>
                                <th>Área</th>
                                <th>Tipo</th>
                                <th>Motivo</th>
                                <th>Estado</th>
                                <th>Cambiar estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($citas as $c): ?>
                            <tr>
                                <td>
                                    <div style="font-weight:600;font-size:0.875rem;"><?= htmlspecialchars($c['nombre_completo']) ?></div>
                                    <div style="font-size:0.72rem;color:var(--text-muted);"><?= $c['telefono'] ?: '—' ?></div>
                                </td>
                                <td>
                                    <div style="font-weight:600;font-size:0.85rem;"><?= htmlspecialchars($c['medico_nombre']) ?></div>
                                    <div style="font-size:0.75rem;color:var(--text-muted);"><?= htmlspecialchars($c['especialidad']) ?></div>
                                </td>
                                <td style="font-weight:600;"><?= substr($c['hora'], 0, 5) ?> hrs</td>
                                <td><span class="badge badge-primary"><?= ucfirst($c['area']) ?></span></td>
                                <td><span class="badge badge-muted"><?= ucfirst($c['tipo']) ?></span></td>
                                <td style="font-size:0.8rem;color:var(--text-muted);max-width:140px;">
                                    <?= htmlspecialchars(mb_substr($c['motivo'], 0, 40)) ?><?= strlen($c['motivo']) > 40 ? '…' : '' ?>
                                </td>
                                <td>
                                    <?php
                                    $badge = match($c['estatus']) {
                                        'completada' => 'badge-success',
                                        'cancelada'  => 'badge-error',
                                        default      => 'badge-warning'
                                    };
                                    ?>
                                    <span class="badge <?= $badge ?>"><?= ucfirst($c['estatus']) ?></span>
                                </td>
                                <td>
                                    <form method="POST" action="" style="display:flex;gap:6px;align-items:center;">
                                        <input type="hidden" name="cita_id" value="<?= $c['id'] ?>">
                                        <input type="hidden" name="cambiar_estatus_cita" value="1">
                                        <select name="nuevo_estatus" class="form-control" style="padding:6px 10px;font-size:0.8rem;min-width:120px;">
                                            <option value="pendiente"  <?= $c['estatus'] === 'pendiente'  ? 'selected' : '' ?>>Pendiente</option>
                                            <option value="completada" <?= $c['estatus'] === 'completada' ? 'selected' : '' ?>>Completada</option>
                                            <option value="cancelada"  <?= $c['estatus'] === 'cancelada'  ? 'selected' : '' ?>>Cancelada</option>
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-primary"
                                            onclick="return confirm('¿Confirmas el cambio de estado de esta cita?')">
                                            ✓
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <?php
        $farm_total       = $conn->query("SELECT COUNT(*) FROM citas_farmacia WHERE fecha = '{$filtro_fecha}'")->fetch_row()[0];
        $farm_pendientes  = $conn->query("SELECT COUNT(*) FROM citas_farmacia WHERE fecha = '{$filtro_fecha}' AND estatus = 'pendiente'")->fetch_row()[0];
        $farm_completadas = $conn->query("SELECT COUNT(*) FROM citas_farmacia WHERE fecha = '{$filtro_fecha}' AND estatus = 'completada'")->fetch_row()[0];
        $farm_canceladas  = $conn->query("SELECT COUNT(*) FROM citas_farmacia WHERE fecha = '{$filtro_fecha}' AND estatus = 'cancelada'")->fetch_row()[0];
        ?>

        <!-- Stats farmacia -->
        <div class="admin-stats" style="grid-template-columns:repeat(4,1fr);margin-bottom:16px;">
            <div class="admin-stat">
                <div class="admin-stat-icon blue">
                    <svg viewBox="0 0 24 24"><path d="M9 3H5a2 2 0 00-2 2v4m6-6h10a2 2 0 012 2v4M9 3v18m0 0h10a2 2 0 002-2V9M9 21H5a2 2 0 01-2-2V9m0 0h18"/></svg>
                </div>
                <div>
                    <div class="admin-stat-value"><?= $farm_total ?></div>
                    <div class="admin-stat-label">Total farmacia</div>
                </div>
            </div>
            <div class="admin-stat">
                <div class="admin-stat-icon orange">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 8v4l3 3"/></svg>
                </div>
                <div>
                    <div class="admin-stat-value"><?= $farm_pendientes ?></div>
                    <div class="admin-stat-label">Pendientes</div>
                </div>
            </div>
            <div class="admin-stat">
                <div class="admin-stat-icon green">
                    <svg viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 11-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                </div>
                <div>
                    <div class="admin-stat-value"><?= $farm_completadas ?></div>
                    <div class="admin-stat-label">Completadas</div>
                </div>
            </div>
            <div class="admin-stat">
                <div class="admin-stat-icon red">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                </div>
                <div>
                    <div class="admin-stat-value"><?= $farm_canceladas ?></div>
                    <div class="admin-stat-label">Canceladas</div>
                </div>
            </div>
        </div>

        <!-- Tabla citas farmacia -->
        <div class="admin-panel">
            <div class="admin-panel-header">
                <span class="admin-panel-title">
                    💊 Citas de farmacia — <?= date('d/m/Y', strtotime($filtro_fecha)) ?>
                    <span class="badge badge-muted" style="margin-left:8px;"><?= count($citas_farm) ?></span>
                </span>
            </div>

            <?php if (empty($citas_farm)): ?>
                <div style="text-align:center;padding:36px;color:var(--text-muted);">
                    <p>No hay citas de farmacia para esta fecha</p>
                </div>
            <?php else: ?>
                <div class="admin-table-wrapper">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Paciente</th>
                                <th>Teléfono</th>
                                <th>Hora</th>
                                <th>Medicamento</th>
                                <th>Estado</th>
                                <th>Cambiar estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($citas_farm as $cf): ?>
                            <tr>
                                <td style="font-weight:600;"><?= htmlspecialchars($cf['nombre_completo']) ?></td>
                                <td style="font-size:0.82rem;"><?= $cf['telefono'] ?: '—' ?></td>
                                <td style="font-weight:600;"><?= substr($cf['hora'], 0, 5) ?> hrs</td>
                                <td style="font-size:0.85rem;"><?= htmlspecialchars($cf['medicamento']) ?></td>
                                <td>
                                    <?php
                                    $badge = match($cf['estatus']) {
                                        'completada' => 'badge-success',
                                        'cancelada'  => 'badge-error',
                                        default      => 'badge-warning'
                                    };
                                    ?>
                                    <span class="badge <?= $badge ?>"><?= ucfirst($cf['estatus']) ?></span>
                                </td>
                                <td>
                                    <form method="POST" action="" style="display:flex;gap:6px;align-items:center;">
                                        <input type="hidden" name="farmacia_id" value="<?= $cf['id'] ?>">
                                        <input type="hidden" name="cambiar_estatus_farmacia" value="1">
                                        <select name="nuevo_estatus_farmacia" class="form-control" style="padding:6px 10px;font-size:0.8rem;min-width:120px;">
                                            <option value="pendiente"  <?= $cf['estatus'] === 'pendiente'  ? 'selected' : '' ?>>Pendiente</option>
                                            <option value="completada" <?= $cf['estatus'] === 'completada' ? 'selected' : '' ?>>Completada</option>
                                            <option value="cancelada"  <?= $cf['estatus'] === 'cancelada'  ? 'selected' : '' ?>>Cancelada</option>
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-primary"
                                            onclick="return confirm('¿Confirmas el cambio de estado de esta cita de farmacia?')">
                                            ✓
                                        </button>
                                    </form>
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