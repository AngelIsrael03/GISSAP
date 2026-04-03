<?php
require_once __DIR__ . '/../includes/auth.php';
requiereAdmin();

$success = '';
$error   = '';

// Reactivar paciente
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reactivar'])) {
    $id = intval($_POST['paciente_id']);
    query($conn, 'UPDATE pacientes SET estatus = "activo" WHERE id = ?', 'i', [$id]);
    $success = 'Paciente reactivado correctamente.';
}

// Dar de baja desde admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['dar_baja_admin'])) {
    $id          = intval($_POST['paciente_id_baja']);
    $motivo      = $_POST['motivo_baja'] ?? '';
    $observaciones = trim($_POST['observaciones_baja'] ?? '');

    if ($id && $motivo) {
        query($conn,
            'INSERT INTO bajas (paciente_id, motivo, observaciones) VALUES (?, ?, ?)',
            'iss', [$id, $motivo, $observaciones]
        );
        query($conn,
            'UPDATE pacientes SET estatus = "baja" WHERE id = ?',
            'i', [$id]
        );
        $success = 'Paciente dado de baja correctamente.';
    }
}

// Buscar pacientes
$busqueda = trim($_GET['q'] ?? '');
if ($busqueda) {
    $like = '%' . $busqueda . '%';
    $stmt = query($conn,
        'SELECT p.*, 
            (SELECT COUNT(*) FROM citas WHERE paciente_id = p.id) as total_citas
         FROM pacientes p
         WHERE p.nombre_completo LIKE ? OR p.curp LIKE ?
         ORDER BY p.fecha_registro DESC',
        'ss', [$like, $like]
    );
} else {
    $stmt = query($conn,
        'SELECT p.*,
            (SELECT COUNT(*) FROM citas WHERE paciente_id = p.id) as total_citas
         FROM pacientes p
         ORDER BY p.fecha_registro DESC'
    );
}
$pacientes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Stats
$total_activos = $conn->query('SELECT COUNT(*) FROM pacientes WHERE estatus = "activo"')->fetch_row()[0];
$total_bajas   = $conn->query('SELECT COUNT(*) FROM pacientes WHERE estatus = "baja"')->fetch_row()[0];
$total_hoy     = $conn->query('SELECT COUNT(*) FROM pacientes WHERE DATE(fecha_registro) = CURDATE()')->fetch_row()[0];
$urgencias_activas = $conn->query('SELECT COUNT(*) FROM urgencias WHERE estatus_alerta = "ambulancia_en_camino"')->fetch_row()[0];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GISSAP — Pacientes</title>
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
        <a href="/gissap/admin/pacientes.php" class="nav-item active">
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
            <span class="admin-topbar-title">Gestión de pacientes</span>
        </div>
        <div class="admin-badge">🛡 Panel administrativo</div>
    </div>

    <div class="dash-content">

        <?php if ($success): ?>
            <div class="alert alert-success mb-2">✅ <?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="admin-stats" style="grid-template-columns:repeat(3,1fr);margin-bottom:24px;">
            <div class="admin-stat">
                <div class="admin-stat-icon blue">
                    <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                </div>
                <div>
                    <div class="admin-stat-value"><?= $total_activos ?></div>
                    <div class="admin-stat-label">Pacientes activos</div>
                </div>
            </div>
            <div class="admin-stat">
                <div class="admin-stat-icon orange">
                    <svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/></svg>
                </div>
                <div>
                    <div class="admin-stat-value"><?= $total_bajas ?></div>
                    <div class="admin-stat-label">Dados de baja</div>
                </div>
            </div>
            <div class="admin-stat">
                <div class="admin-stat-icon green">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 8v4l3 3"/></svg>
                </div>
                <div>
                    <div class="admin-stat-value"><?= $total_hoy ?></div>
                    <div class="admin-stat-label">Registros hoy</div>
                </div>
            </div>
        </div>

        <!-- Tabla pacientes -->
        <div class="admin-panel">
            <div class="admin-panel-header">
                <span class="admin-panel-title">
                    👥 Todos los pacientes
                    <span class="badge badge-muted" style="margin-left:8px;"><?= count($pacientes) ?></span>
                </span>
                <form method="GET" action="" style="display:flex;gap:8px;align-items:center;">
                    <div class="admin-search">
                        <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                        <input
                            type="text"
                            name="q"
                            placeholder="Buscar por nombre o CURP..."
                            value="<?= htmlspecialchars($busqueda) ?>"
                            oninput="this.form.submit()"
                        >
                    </div>
                    <?php if ($busqueda): ?>
                        <a href="/gissap/admin/pacientes.php" class="btn btn-sm btn-ghost">✕ Limpiar</a>
                    <?php endif; ?>
                </form>
            </div>

            <?php if (empty($pacientes)): ?>
                <div class="empty-state" style="padding:48px;text-align:center;color:var(--text-muted);">
                    <svg viewBox="0 0 24 24" style="width:40px;height:40px;stroke:var(--border-hover);fill:none;stroke-width:1.5;margin:0 auto 12px;"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                    <p>No se encontraron pacientes<?= $busqueda ? ' con ese criterio' : '' ?></p>
                </div>
            <?php else: ?>
                <div class="admin-table-wrapper">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Paciente</th>
                                <th>CURP</th>
                                <th>Edad / Sexo</th>
                                <th>Contacto</th>
                                <th>Citas</th>
                                <th>Registro</th>
                                <th>Estatus</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pacientes as $p):
                                $edad = date_diff(date_create($p['fecha_nacimiento']), date_create('today'))->y;
                                $palabras = explode(' ', $p['nombre_completo']);
                                $iniciales = '';
                                foreach (array_slice($palabras, 0, 2) as $w) {
                                    $iniciales .= strtoupper(mb_substr($w, 0, 1));
                                }
                            ?>
                            <tr>
                                <td>
                                    <div style="display:flex;align-items:center;gap:10px;">
                                        <div style="width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--primary-light));display:flex;align-items:center;justify-content:center;font-weight:700;font-size:0.75rem;color:#fff;flex-shrink:0;">
                                            <?= $iniciales ?>
                                        </div>
                                        <div>
                                            <div style="font-weight:600;font-size:0.875rem;"><?= htmlspecialchars($p['nombre_completo']) ?></div>
                                            <?php if ($p['alergias']): ?>
                                                <div style="font-size:0.72rem;color:var(--error);">⚠ <?= htmlspecialchars(mb_substr($p['alergias'], 0, 30)) ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td style="font-family:monospace;font-size:0.78rem;"><?= htmlspecialchars($p['curp']) ?></td>
                                <td>
                                    <div style="font-size:0.875rem;"><?= $edad ?> años</div>
                                    <div style="font-size:0.75rem;color:var(--text-muted);"><?= ucfirst($p['sexo']) ?></div>
                                </td>
                                <td>
                                    <div style="font-size:0.82rem;"><?= $p['telefono'] ?: '—' ?></div>
                                    <div style="font-size:0.75rem;color:var(--text-muted);"><?= $p['email'] ? htmlspecialchars(mb_substr($p['email'], 0, 22)) : '—' ?></div>
                                </td>
                                <td>
                                    <span class="badge badge-primary"><?= $p['total_citas'] ?> cita<?= $p['total_citas'] != 1 ? 's' : '' ?></span>
                                </td>
                                <td style="font-size:0.82rem;"><?= date('d/m/Y', strtotime($p['fecha_registro'])) ?></td>
                                <td>
                                    <span class="badge <?= $p['estatus'] === 'activo' ? 'badge-success' : 'badge-error' ?>">
                                        <?= ucfirst($p['estatus']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                        <button
                                            class="btn btn-sm btn-outline"
                                            onclick="verPaciente(<?= htmlspecialchars(json_encode($p)) ?>)"
                                        >
                                            Ver
                                        </button>
                                        <?php if ($p['estatus'] === 'activo'): ?>
                                            <button
                                                class="btn btn-sm btn-danger"
                                                onclick="abrirModalBajaAdmin(<?= $p['id'] ?>, '<?= htmlspecialchars(addslashes($p['nombre_completo'])) ?>')"
                                            >
                                                Baja
                                            </button>
                                        <?php endif; ?>
                                        <?php if ($p['estatus'] === 'baja'): ?>
                                            <form method="POST" action="" onsubmit="return confirm('¿Reactivar a <?= htmlspecialchars(addslashes($p['nombre_completo'])) ?>?')">
                                                <input type="hidden" name="paciente_id" value="<?= $p['id'] ?>">
                                                <button type="submit" name="reactivar" class="btn btn-sm btn-primary">
                                                    Reactivar
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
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

<!-- MODAL VER PACIENTE -->
<div class="admin-modal-overlay" id="modal-paciente" style="display:none;">
    <div class="admin-modal" style="max-width:520px;">
        <div class="admin-modal-header">
            <h3 id="modal-nombre">Datos del paciente</h3>
            <p id="modal-curp" style="font-family:monospace;letter-spacing:1px;"></p>
        </div>
        <div class="admin-modal-body" id="modal-body" style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
        </div>
        <div class="admin-modal-footer">
            <button class="btn btn-outline" onclick="cerrarModal()">Cerrar</button>
        </div>
    </div>
</div>

<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('overlay').classList.toggle('visible');
    document.body.style.overflow =
        document.getElementById('sidebar').classList.contains('open') ? 'hidden' : '';
}

function verPaciente(p) {
    document.getElementById('modal-nombre').textContent = p.nombre_completo;
    document.getElementById('modal-curp').textContent   = p.curp;

    const edad = calcularEdad(p.fecha_nacimiento);
    const campos = [
        ['Fecha de nacimiento', p.fecha_nacimiento],
        ['Edad',               edad + ' años'],
        ['Sexo',               p.sexo.charAt(0).toUpperCase() + p.sexo.slice(1)],
        ['Teléfono',           p.telefono || 'No registrado'],
        ['Correo',             p.email || 'No registrado'],
        ['Alergias',           p.alergias || 'Ninguna'],
        ['Estatus',            p.estatus.charAt(0).toUpperCase() + p.estatus.slice(1)],
        ['Registro',           formatFecha(p.fecha_registro)],
    ];

    const body = document.getElementById('modal-body');
    body.innerHTML = campos.map(([label, valor]) => `
        <div style="background:var(--surface2);border-radius:var(--radius-sm);padding:10px 12px;">
            <div style="font-size:0.7rem;font-weight:600;letter-spacing:0.8px;text-transform:uppercase;color:var(--text-muted);margin-bottom:3px;">${label}</div>
            <div style="font-size:0.875rem;font-weight:600;color:var(--text);">${valor}</div>
        </div>
    `).join('');

    document.getElementById('modal-paciente').style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function cerrarModal() {
    document.getElementById('modal-paciente').style.display = 'none';
    document.body.style.overflow = '';
}

function calcularEdad(fechaNac) {
    const hoy  = new Date();
    const nac  = new Date(fechaNac);
    let edad   = hoy.getFullYear() - nac.getFullYear();
    const m    = hoy.getMonth() - nac.getMonth();
    if (m < 0 || (m === 0 && hoy.getDate() < nac.getDate())) edad--;
    return edad;
}

function formatFecha(fecha) {
    const d = new Date(fecha);
    return d.toLocaleDateString('es-MX', { day:'2-digit', month:'2-digit', year:'numeric' });
}

// Cerrar modal al hacer click fuera
document.getElementById('modal-paciente').addEventListener('click', function(e) {
    if (e.target === this) cerrarModal();
});

function abrirModalBajaAdmin(id, nombre) {
    document.getElementById('baja-admin-id').value     = id;
    document.getElementById('baja-admin-nombre').textContent = nombre;
    document.getElementById('modal-baja-admin').style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function cerrarModalBajaAdmin() {
    document.getElementById('modal-baja-admin').style.display = 'none';
    document.body.style.overflow = '';
}
</script>

<!-- MODAL DAR DE BAJA ADMIN -->
<div class="admin-modal-overlay" id="modal-baja-admin" style="display:none;">
    <div class="admin-modal">
        <div class="admin-modal-header">
            <h3>Dar de baja al paciente</h3>
            <p id="baja-admin-nombre" style="font-weight:600;color:var(--primary-dark);"></p>
        </div>
        <form method="POST" action="">
            <input type="hidden" name="paciente_id_baja" id="baja-admin-id">
            <div class="admin-modal-body">
                <div class="form-group">
                    <label>Motivo de baja *</label>
                    <select name="motivo_baja" class="form-control" required>
                        <option value="">Seleccionar...</option>
                        <option value="termino_tratamiento">Terminó tratamiento</option>
                        <option value="baja_voluntaria">Baja voluntaria</option>
                        <option value="transferencia">Transferencia a otro hospital</option>
                        <option value="defuncion">Defunción</option>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label>Observaciones</label>
                    <textarea
                        name="observaciones_baja"
                        class="form-control"
                        rows="3"
                        placeholder="Información adicional (opcional)..."
                        style="resize:vertical;"
                    ></textarea>
                </div>
            </div>
            <div class="admin-modal-footer">
                <button type="button" class="btn btn-outline" onclick="cerrarModalBajaAdmin()">Cancelar</button>
                <button type="submit" name="dar_baja_admin" class="btn btn-danger">Confirmar baja</button>
            </div>
        </form>
    </div>
</div>
</body>
</html>