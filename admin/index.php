<?php
require_once __DIR__ . '/../includes/auth.php';

// Login admin
$error = '';

if (isset($_GET['logout_admin'])) {
    unset($_SESSION['admin'], $_SESSION['admin_nombre']);
    header('Location: /gissap/admin/index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_admin'])) {
    $usuario   = trim($_POST['usuario'] ?? '');
    $contrasena = $_POST['contrasena'] ?? '';

    $stmt = query($conn,
        'SELECT id, nombre, contrasena FROM admins WHERE usuario = ?',
        's', [$usuario]
    );
    $admin = $stmt->get_result()->fetch_assoc();

    if (!$admin || !password_verify($contrasena, $admin['contrasena'])) {
        $error = 'Usuario o contraseña incorrectos.';
    } else {
        $_SESSION['admin']         = true;
        $_SESSION['admin_nombre']  = $admin['nombre'];
        $_SESSION['admin_id']      = $admin['id'];
        header('Location: /gissap/admin/index.php');
        exit;
    }
}

// Si no está logueado como admin → mostrar login
if (!esAdmin()) {
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GISSAP — Acceso Administrador</title>
    <link rel="stylesheet" href="/gissap/assets/css/style.css">
    <link rel="stylesheet" href="/gissap/assets/css/admin.css">
</head>
<body class="admin-login-body">
    <div class="admin-login-card">
        <div class="admin-login-logo">
            <div class="admin-login-logo-icon">
                <svg viewBox="0 0 24 24"><path d="M12 2v20M2 12h20" stroke-width="2.5"/></svg>
            </div>
            <div>
                <div class="admin-login-logo-name">GISSAP</div>
                <div class="admin-login-logo-sub">Panel Administrativo</div>
            </div>
        </div>

        <h2 class="admin-login-title">Acceso restringido</h2>
        <p class="admin-login-sub">Ingresa con tus credenciales de administrador</p>

        <?php if ($error): ?>
            <div class="alert alert-error mb-2">⚠️ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label>Usuario</label>
                <input type="text" name="usuario" class="form-control" placeholder="usuario" required autocomplete="username">
            </div>
            <div class="form-group">
                <label>Contraseña</label>
                <input type="password" name="contrasena" class="form-control" placeholder="••••••••" required autocomplete="current-password">
            </div>
            <button type="submit" name="login_admin" class="btn-admin-primary">
                Ingresar al panel →
            </button>
        </form>

        <a href="/gissap/index.php" class="admin-back-link">← Volver al sistema</a>
    </div>
</body>
</html>
<?php
    exit;
}

// ── Admin logueado — Dashboard ──
// Stats generales
$total_pacientes  = $conn->query('SELECT COUNT(*) FROM pacientes WHERE estatus = "activo"')->fetch_row()[0];
$total_bajas      = $conn->query('SELECT COUNT(*) FROM pacientes WHERE estatus = "baja"')->fetch_row()[0];
$total_citas_hoy  = $conn->query('SELECT COUNT(*) FROM citas WHERE fecha = CURDATE()')->fetch_row()[0];
$urgencias_activas = $conn->query('SELECT COUNT(*) FROM urgencias WHERE estatus_alerta = "ambulancia_en_camino"')->fetch_row()[0];

// Citas de hoy
$stmt = query($conn,
    'SELECT c.*, p.nombre_completo, m.nombre as medico_nombre, m.especialidad
     FROM citas c
     JOIN pacientes p ON c.paciente_id = p.id
     JOIN medicos m ON c.medico_id = m.id
     WHERE c.fecha = CURDATE()
     ORDER BY c.hora ASC
     LIMIT 10'
);
$citas_hoy = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Urgencias activas
$stmt = query($conn,
    'SELECT u.*, p.nombre_completo, p.telefono, p.curp
     FROM urgencias u
     JOIN pacientes p ON u.paciente_id = p.id
     WHERE u.estatus_alerta = "ambulancia_en_camino"
     ORDER BY u.fecha DESC'
);
$urgencias = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Registros recientes
$stmt = $conn->query(
    'SELECT * FROM pacientes ORDER BY fecha_registro DESC LIMIT 5'
);
$recientes = $stmt->fetch_all(MYSQLI_ASSOC);

// Crear nuevo admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear_admin'])) {
    $nombre_new   = trim($_POST['nombre_new'] ?? '');
    $usuario_new  = trim($_POST['usuario_new'] ?? '');
    $pass_new     = $_POST['pass_new'] ?? '';
    $pass_new2    = $_POST['pass_new2'] ?? '';

    if (!$nombre_new || !$usuario_new || !$pass_new) {
        $admin_error = 'Completa todos los campos.';
    } elseif ($pass_new !== $pass_new2) {
        $admin_error = 'Las contraseñas no coinciden.';
    } elseif (strlen($pass_new) < 8) {
        $admin_error = 'La contraseña debe tener al menos 8 caracteres.';
    } else {
        // Verificar que el usuario no exista
        $stmt = query($conn, 'SELECT id FROM admins WHERE usuario = ?', 's', [$usuario_new]);
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $admin_error = 'Ese nombre de usuario ya existe.';
        } else {
            query($conn,
                'INSERT INTO admins (nombre, usuario, contrasena) VALUES (?, ?, ?)',
                'sss',
                [$nombre_new, $usuario_new, password_hash($pass_new, PASSWORD_BCRYPT)]
            );
            $admin_success = 'Administrador creado correctamente.';
        }
    }
}

// Eliminar admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar_admin'])) {
    $id_del = intval($_POST['eliminar_admin_id']);
    // Nunca eliminar al admin principal
    query($conn, 'DELETE FROM admins WHERE id = ? AND usuario != "admin"', 'i', [$id_del]);
}

// Lista de admins
$admins = $conn->query('SELECT id, nombre, usuario, creado_en FROM admins ORDER BY creado_en DESC')->fetch_all(MYSQLI_ASSOC);

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GISSAP — Panel Administrador</title>
    <link rel="stylesheet" href="/gissap/assets/css/style.css">
    <link rel="stylesheet" href="/gissap/assets/css/dashboard.css">
    <link rel="stylesheet" href="/gissap/assets/css/admin.css">
</head>
<body class="admin-body">

<!-- SIDEBAR ADMIN -->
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
        <a href="/gissap/admin/index.php" class="nav-item active">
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
            <span class="admin-topbar-title">Dashboard — <?= date('d/m/Y') ?></span>
        </div>
        <div class="admin-badge">
            🛡 Panel administrativo
        </div>
    </div>

    <div class="dash-content">

        <!-- Stats -->
        <div class="admin-stats">
            <div class="admin-stat">
                <div class="admin-stat-icon blue">
                    <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                </div>
                <div>
                    <div class="admin-stat-value"><?= $total_pacientes ?></div>
                    <div class="admin-stat-label">Pacientes activos</div>
                </div>
            </div>
            <div class="admin-stat">
                <div class="admin-stat-icon green">
                    <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                </div>
                <div>
                    <div class="admin-stat-value"><?= $total_citas_hoy ?></div>
                    <div class="admin-stat-label">Citas hoy</div>
                </div>
            </div>
            <div class="admin-stat">
                <div class="admin-stat-icon orange">
                    <svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/></svg>
                </div>
                <div>
                    <div class="admin-stat-value"><?= $total_bajas ?></div>
                    <div class="admin-stat-label">Bajas registradas</div>
                </div>
            </div>
            <div class="admin-stat">
                <div class="admin-stat-icon red">
                    <svg viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/></svg>
                </div>
                <div>
                    <div class="admin-stat-value"><?= $urgencias_activas ?></div>
                    <div class="admin-stat-label">Urgencias activas</div>
                </div>
            </div>
        </div>

        <!-- Urgencias activas (si hay) -->
        <?php if (!empty($urgencias)): ?>
        <div class="admin-panel" style="border-color:rgba(220,38,38,0.3);">
            <div class="admin-panel-header" style="background:rgba(220,38,38,0.04);">
                <span class="admin-panel-title" style="color:#dc2626;">🚨 Urgencias activas (<?= count($urgencias) ?>)</span>
                <a href="/gissap/admin/urgencias.php" class="btn btn-sm btn-danger">Ver todas →</a>
            </div>
            <div class="admin-table-wrapper">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Paciente</th>
                            <th>Hora alerta</th>
                            <th>Teléfono</th>
                            <th>Ubicación</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($urgencias as $u): ?>
                        <tr class="urgencia-activa-row">
                            <td>
                                <div style="font-weight:600;"><?= htmlspecialchars($u['nombre_completo']) ?></div>
                                <div style="font-size:0.75rem;color:var(--text-muted);font-family:monospace;"><?= htmlspecialchars($u['curp']) ?></div>
                            </td>
                            <td><?= date('H:i', strtotime($u['fecha'])) ?> hrs</td>
                            <td><?= $u['telefono'] ?: '—' ?></td>
                            <td>
                                <?php if ($u['latitud']): ?>
                                    <a href="https://www.google.com/maps?q=<?= $u['latitud'] ?>,<?= $u['longitud'] ?>"
                                       target="_blank" class="btn btn-sm btn-outline" style="font-size:0.78rem;">
                                       📍 Ver mapa
                                    </a>
                                <?php else: ?>
                                    <span style="color:var(--text-muted);font-size:0.82rem;">Sin ubicación</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="POST" action="/gissap/admin/urgencias.php" style="display:inline;">
                                    <input type="hidden" name="urgencia_id" value="<?= $u['id'] ?>">
                                    <button type="submit" name="marcar_atendida" class="btn btn-sm btn-primary">
                                        ✓ Atendida
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <!-- Citas de hoy -->
        <div class="admin-panel">
            <div class="admin-panel-header">
                <span class="admin-panel-title">📅 Citas de hoy</span>
                <a href="/gissap/admin/pacientes.php" class="btn btn-sm btn-outline">Ver pacientes</a>
            </div>
            <?php if (empty($citas_hoy)): ?>
                <div class="empty-state" style="padding:32px;text-align:center;color:var(--text-muted);">
                    <p>No hay citas programadas para hoy</p>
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
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($citas_hoy as $c): ?>
                            <tr>
                                <td style="font-weight:600;"><?= htmlspecialchars($c['nombre_completo']) ?></td>
                                <td>
                                    <div><?= htmlspecialchars($c['medico_nombre']) ?></div>
                                    <div style="font-size:0.75rem;color:var(--text-muted);"><?= htmlspecialchars($c['especialidad']) ?></div>
                                </td>
                                <td><?= substr($c['hora'], 0, 5) ?> hrs</td>
                                <td><span class="badge badge-primary"><?= ucfirst($c['area']) ?></span></td>
                                <td><span class="badge badge-muted"><?= ucfirst($c['tipo']) ?></span></td>
                                <td><span class="badge badge-success"><?= ucfirst($c['estatus']) ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Registros recientes -->
        <div class="admin-panel">
            <div class="admin-panel-header">
                <span class="admin-panel-title">👤 Registros recientes</span>
            </div>
            <div class="admin-table-wrapper">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>CURP</th>
                            <th>Sexo</th>
                            <th>Registro</th>
                            <th>Estatus</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recientes as $p): ?>
                        <tr>
                            <td style="font-weight:600;"><?= htmlspecialchars($p['nombre_completo']) ?></td>
                            <td style="font-family:monospace;font-size:0.8rem;"><?= htmlspecialchars($p['curp']) ?></td>
                            <td><?= ucfirst($p['sexo']) ?></td>
                            <td style="font-size:0.82rem;"><?= date('d/m/Y', strtotime($p['fecha_registro'])) ?></td>
                            <td>
                                <span class="badge <?= $p['estatus'] === 'activo' ? 'badge-success' : 'badge-error' ?>">
                                    <?= ucfirst($p['estatus']) ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

                <!-- Panel de administradores -->
        <div class="admin-panel">
            <div class="admin-panel-header">
                <span class="admin-panel-title">🛡 Administradores del sistema</span>
                <button class="btn btn-sm btn-outline" onclick="abrirModalAdmin()">+ Nuevo admin</button>
            </div>

            <?php if (!empty($admin_error ?? '')): ?>
                <div class="alert alert-error" style="margin:16px 24px 0;">⚠️ <?= htmlspecialchars($admin_error) ?></div>
            <?php endif; ?>
            <?php if (!empty($admin_success ?? '')): ?>
                <div class="alert alert-success" style="margin:16px 24px 0;">✅ <?= htmlspecialchars($admin_success) ?></div>
            <?php endif; ?>

            <div class="admin-table-wrapper">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Usuario</th>
                            <th>Creado</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($admins as $a): ?>
                        <tr>
                            <td style="font-weight:600;"><?= htmlspecialchars($a['nombre']) ?></td>
                            <td style="font-family:monospace;"><?= htmlspecialchars($a['usuario']) ?></td>
                            <td style="font-size:0.82rem;"><?= date('d/m/Y', strtotime($a['creado_en'])) ?></td>
                            <td>
                                <?php if ($a['usuario'] !== 'admin'): ?>
                                <form method="POST" action="" onsubmit="return confirm('¿Eliminar este administrador?')">
                                    <input type="hidden" name="eliminar_admin_id" value="<?= $a['id'] ?>">
                                    <button type="submit" name="eliminar_admin" class="btn btn-sm btn-danger">Eliminar</button>
                                </form>
                                <?php else: ?>
                                    <span class="badge badge-primary">Principal</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</main>

<div class="sidebar-overlay" id="overlay" onclick="toggleSidebar()"></div>

    <!-- MODAL NUEVO ADMIN -->
    <div class="admin-modal-overlay" id="modal-admin" style="display:none;">
        <div class="admin-modal">
            <div class="admin-modal-header">
                <h3>Nuevo administrador</h3>
                <p>El nuevo admin podrá acceder al panel completo</p>
            </div>
            <form method="POST" action="">
                <div class="admin-modal-body">
                    <div class="form-group">
                        <label>Nombre completo *</label>
                        <input type="text" name="nombre_new" class="form-control" placeholder="Ej. Dr. Juan Pérez" required>
                    </div>
                    <div class="form-group">
                        <label>Usuario *</label>
                        <input type="text" name="usuario_new" class="form-control" placeholder="Ej. jperez" required autocomplete="off">
                    </div>
                    <div class="form-group">
                        <label>Contraseña *</label>
                        <input type="password" name="pass_new" class="form-control" placeholder="Mínimo 8 caracteres" required>
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label>Confirmar contraseña *</label>
                        <input type="password" name="pass_new2" class="form-control" placeholder="Repite la contraseña" required>
                    </div>
                </div>
                <div class="admin-modal-footer">
                    <button type="button" class="btn btn-outline" onclick="cerrarModalAdmin()">Cancelar</button>
                    <button type="submit" name="crear_admin" class="btn-admin-primary" style="width:auto;padding:12px 24px;margin-top:0;">
                        Crear administrador →
                    </button>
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

function abrirModalAdmin() {
    document.getElementById('modal-admin').style.display = 'flex';
    document.body.style.overflow = 'hidden';
}

function cerrarModalAdmin() {
    document.getElementById('modal-admin').style.display = 'none';
    document.body.style.overflow = '';
}
</script>

</body>
</html>