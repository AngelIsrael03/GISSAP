<?php
require_once __DIR__ . '/includes/auth.php';
requiereLogin();

$error   = '';
$success = '';
$cita_creada = null;

// Cancelar cita
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancelar_cita'])) {
    $id = intval($_POST['cita_id_cancelar']);
    query($conn,
        'UPDATE citas SET estatus = "cancelada" WHERE id = ? AND paciente_id = ? AND estatus = "pendiente"',
        'ii', [$id, $_SESSION['paciente_id']]
    );
}

// Médicos disponibles
$res = $conn->query('SELECT id, nombre, especialidad, area FROM medicos WHERE activo = 1 ORDER BY especialidad, nombre');
$medicos = $res->fetch_all(MYSQLI_ASSOC);

// Guardar nueva cita
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $medico_id = intval($_POST['medico_id'] ?? 0);
    $area      = trim($_POST['area'] ?? '');
    $tipo      = trim($_POST['tipo_consulta'] ?? '');
    $motivo    = trim($_POST['motivo'] ?? '');
    $fecha     = $_POST['fecha'] ?? '';
    $hora      = $_POST['hora'] ?? '';

    if (!$medico_id || !$area || !$tipo || !$motivo || !$fecha || !$hora) {
        $error = 'Por favor completa todos los campos.';
    } elseif ($fecha < date('Y-m-d', strtotime('+1 day'))) {
        $error = 'La fecha debe ser a partir de mañana.';
    } else {
        // Verificar que el horario no esté ocupado
        $stmt = query($conn,
            'SELECT id FROM citas WHERE medico_id = ? AND fecha = ? AND hora = ? AND estatus != "cancelada"',
            'iss', [$medico_id, $fecha, $hora . ':00']
        );
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $error = 'Ese horario ya está ocupado. Por favor elige otro.';
        } else {
            query($conn,
                'INSERT INTO citas (paciente_id, medico_id, area, tipo, motivo, fecha, hora)
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                'iisssss',
                [$_SESSION['paciente_id'], $medico_id, $area, $tipo, $motivo, $fecha, $hora . ':00']
            );

            $cita_id = $conn->insert_id;

            // Obtener datos del médico para el comprobante ← primero esto
            $stmt = query($conn, 'SELECT nombre, especialidad FROM medicos WHERE id = ?', 'i', [$medico_id]);
            $medico_data = $stmt->get_result()->fetch_assoc();

            $cita_creada = [
                'id'           => $cita_id,
                'medico'       => $medico_data['nombre'],
                'especialidad' => $medico_data['especialidad'],
                'area'         => $area,
                'tipo'         => $tipo,
                'motivo'       => $motivo,
                'fecha'        => $fecha,
                'hora'         => $hora,
                'paciente'     => $_SESSION['paciente_nombre'],
            ];

            // Enviar correo ← después de $medico_data y $cita_creada
            $stmt_email = query($conn, 'SELECT email FROM pacientes WHERE id = ?', 'i', [$_SESSION['paciente_id']]);
            $email_pac  = $stmt_email->get_result()->fetch_assoc()['email'];

            if ($email_pac) {
                require_once __DIR__ . '/includes/mailer.php';
                enviarCorreoCita($email_pac, $_SESSION['paciente_nombre'], [
                    'medico'       => $medico_data['nombre'],
                    'especialidad' => $medico_data['especialidad'],
                    'area'         => $area,
                    'tipo'         => $tipo,
                    'fecha'        => $fecha,
                    'hora'         => $hora,
                ]);
            }
        }
    }
}

// Citas próximas
$stmt = query($conn,
    'SELECT c.*, m.nombre as medico_nombre, m.especialidad
     FROM citas c JOIN medicos m ON c.medico_id = m.id
     WHERE c.paciente_id = ? AND c.fecha >= CURDATE()
     ORDER BY c.fecha ASC, c.hora ASC',
    'i', [$_SESSION['paciente_id']]
);
$citas_proximas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Historial
$stmt = query($conn,
    'SELECT c.*, m.nombre as medico_nombre, m.especialidad
     FROM citas c JOIN medicos m ON c.medico_id = m.id
     WHERE c.paciente_id = ? AND c.fecha < CURDATE()
     ORDER BY c.fecha DESC',
    'i', [$_SESSION['paciente_id']]
);
$citas_pasadas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Paciente (para correo)
$stmt = query($conn, 'SELECT email FROM pacientes WHERE id = ?', 'i', [$_SESSION['paciente_id']]);
$paciente = $stmt->get_result()->fetch_assoc();

// Iniciales para avatar
$palabras  = explode(' ', $_SESSION['paciente_nombre']);
$iniciales = '';
foreach (array_slice($palabras, 0, 2) as $p) {
    $iniciales .= strtoupper(mb_substr($p, 0, 1));
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GISSAP — Mis citas</title>
    <link rel="stylesheet" href="/gissap/assets/css/style.css">
    <link rel="stylesheet" href="/gissap/assets/css/dashboard.css">
    <link rel="stylesheet" href="/gissap/assets/css/citas.css">
</head>
<body class="citas-body">

<!-- SIDEBAR (igual al dashboard) -->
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
        <a href="/gissap/perfil.php" class="nav-item">
            <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            Mi perfil
        </a>
        <span class="nav-section-label">Servicios</span>
        <a href="/gissap/citas.php" class="nav-item active">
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
                <div class="sidebar-user-name"><?= htmlspecialchars(explode(' ', $_SESSION['paciente_nombre'])[0]) ?></div>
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
            <span class="topbar-title">Mis citas</span>
        </div>
        <a href="/gissap/dashboard.php" class="btn btn-sm btn-outline">← Volver</a>
    </div>

    <div class="dash-content">

        <?php if ($error): ?>
            <div class="alert alert-error mb-2">⚠️ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- Formulario nueva cita -->
        <div class="cita-form-card">
            <div class="cita-form-topbar"></div>
            <div class="cita-form-body">
                <p class="cita-form-title">Agendar nueva cita</p>
                <p class="cita-form-sub">Selecciona médico, fecha y horario disponible</p>

                <form method="POST" action="" id="form-cita" autocomplete="off">
                    <div class="cita-form-grid">

                        <div class="form-group">
                            <label for="tipo_consulta">Tipo de consulta *</label>
                            <select id="tipo_consulta" name="tipo_consulta" class="form-control" required>
                                <option value="">Seleccionar...</option>
                                <option value="normal">Normal</option>
                                <option value="urgente">Urgente</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="area">Área *</label>
                            <select id="area" name="area" class="form-control" required>
                                <option value="">Seleccionar...</option>
                                <option value="consulta">Consulta</option>
                                <option value="urgencias">Urgencias</option>
                                <option value="hospitalizacion">Hospitalización</option>
                            </select>
                        </div>

                        <div class="form-group full">
                            <label for="medico_id">Médico *</label>
                            <select id="medico_id" name="medico_id" class="form-control" required onchange="cargarHorarios()">
                                <option value="">Seleccionar médico...</option>
                                <?php foreach ($medicos as $m): ?>
                                    <option value="<?= $m['id'] ?>">
                                        <?= htmlspecialchars($m['nombre']) ?> — <?= htmlspecialchars($m['especialidad']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="fecha">Fecha *</label>
                            <input
                                type="date"
                                id="fecha"
                                name="fecha"
                                class="form-control"
                                min="<?= date('Y-m-d', strtotime('+1 day')) ?>"
                                onchange="cargarHorarios()"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label>Horario disponible *</label>
                            <input type="hidden" id="hora" name="hora" required>
                            <div class="horarios-wrapper" id="horarios-wrapper">
                                <div style="font-size:0.82rem;color:var(--text-soft);padding:8px 0;">
                                    Selecciona médico y fecha para ver horarios
                                </div>
                            </div>
                        </div>

                        <div class="form-group full">
                            <label for="motivo">Motivo de consulta *</label>
                            <textarea
                                id="motivo"
                                name="motivo"
                                class="form-control"
                                placeholder="Describe brevemente el motivo de tu visita..."
                                rows="3"
                                style="resize:vertical;"
                                required
                            ></textarea>
                        </div>

                    </div>

                    <div style="display:flex;justify-content:flex-end;padding-top:16px;border-top:1px solid var(--border);margin-top:8px;">
                        <button type="submit" class="btn btn-primary btn-lg">
                            Confirmar cita →
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Historial de citas -->
        <div class="historial-panel">
            <div class="panel-header">
                <span class="panel-title">Historial de citas</span>
            </div>
            <div class="historial-tabs">
                <button class="historial-tab active" onclick="switchTab('proximas', this)">
                    Próximas (<?= count($citas_proximas) ?>)
                </button>
                <button class="historial-tab" onclick="switchTab('pasadas', this)">
                    Pasadas (<?= count($citas_pasadas) ?>)
                </button>
            </div>

            <!-- Próximas -->
            <div class="tab-content active" id="tab-proximas">
                <?php if (empty($citas_proximas)): ?>
                    <div class="empty-state">
                        <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                        <p>No tienes citas próximas</p>
                    </div>
                <?php else: ?>
                    <div class="table-wrapper">
                        <table class="citas-full-table">
                            <thead>
                                <tr>
                                    <th>Médico</th>
                                    <th>Fecha</th>
                                    <th>Hora</th>
                                    <th>Área</th>
                                    <th>Tipo</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($citas_proximas as $c): ?>
                                <tr>
                                    <td>
                                        <div class="cita-doctor"><?= htmlspecialchars($c['medico_nombre']) ?></div>
                                        <div class="cita-especialidad"><?= htmlspecialchars($c['especialidad']) ?></div>
                                    </td>
                                    <td><?= date('d/m/Y', strtotime($c['fecha'])) ?></td>
                                    <td><?= substr($c['hora'], 0, 5) ?> hrs</td>
                                    <td><span class="badge badge-primary"><?= ucfirst($c['area']) ?></span></td>
                                    <td><span class="badge badge-muted"><?= ucfirst($c['tipo']) ?></span></td>
                                    <td>
                                        <?php
                                        $badge = match($c['estatus']) {
                                            'completada' => 'badge-success',
                                            'cancelada'  => 'badge-error',
                                            default      => 'badge-success'
                                        };
                                        ?>
                                        <span class="badge <?= $badge ?>"><?= ucfirst($c['estatus']) ?></span>
                                    </td>
                                    <td>
                                        <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                            <a href="/gissap/api/generar_pdf.php?cita_id=<?= $c['id'] ?>"
                                            class="btn btn-sm btn-outline">⬇ PDF</a>
                                            <?php if ($c['estatus'] === 'pendiente'): ?>
                                            <form method="POST" action=""
                                                onsubmit="return confirm('¿Cancelar esta cita con <?= htmlspecialchars(addslashes($c['medico_nombre'])) ?>?')">
                                                <input type="hidden" name="cita_id_cancelar" value="<?= $c['id'] ?>">
                                                <button type="submit" name="cancelar_cita" class="btn btn-sm btn-danger">Cancelar</button>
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

            <!-- Pasadas -->
            <div class="tab-content" id="tab-pasadas">
                <?php if (empty($citas_pasadas)): ?>
                    <div class="empty-state">
                        <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                        <p>Sin historial de citas anteriores</p>
                    </div>
                <?php else: ?>
                    <div class="table-wrapper">
                        <table class="citas-full-table">
                            <thead>
                                <tr>
                                    <th>Médico</th>
                                    <th>Fecha</th>
                                    <th>Hora</th>
                                    <th>Área</th>
                                    <th>Motivo</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($citas_pasadas as $c): ?>
                                <tr>
                                    <td>
                                        <div class="cita-doctor"><?= htmlspecialchars($c['medico_nombre']) ?></div>
                                        <div class="cita-especialidad"><?= htmlspecialchars($c['especialidad']) ?></div>
                                    </td>
                                    <td><?= date('d/m/Y', strtotime($c['fecha'])) ?></td>
                                    <td><?= substr($c['hora'], 0, 5) ?> hrs</td>
                                    <td><span class="badge badge-primary"><?= ucfirst($c['area']) ?></span></td>
                                    <td style="max-width:160px;font-size:0.8rem;color:var(--text-muted);">
                                        <?= htmlspecialchars(mb_substr($c['motivo'], 0, 50)) ?><?= strlen($c['motivo']) > 50 ? '…' : '' ?>
                                    </td>
                                    <td>
                                        <span class="badge <?= $c['estatus'] === 'completada' ? 'badge-success' : 'badge-error' ?>">
                                            <?= ucfirst($c['estatus']) ?>
                                        </span>
                                    </td>
                                    <td>
                                    <a href="/gissap/api/generar_pdf.php?cita_id=<?= $c['id'] ?>"
                                    class="btn btn-sm btn-outline">⬇ PDF</a>
                                </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>
</main>

<!-- OVERLAY SIDEBAR MÓVIL -->
<div class="sidebar-overlay" id="overlay" onclick="toggleSidebar()"></div>

<!-- COMPROBANTE MODAL -->
<?php if ($cita_creada): ?>
<div class="comprobante-overlay" id="comprobante">
    <div class="comprobante-card">
        <div class="comprobante-header">
            <div class="comprobante-check">
                <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
            </div>
            <h3>¡Cita confirmada!</h3>
            <p>Tu cita ha sido registrada exitosamente</p>
        </div>
        <div class="comprobante-body">
            <div class="comprobante-info">
                <div class="comprobante-row">
                    <span>Paciente</span>
                    <span><?= htmlspecialchars($cita_creada['paciente']) ?></span>
                </div>
                <div class="comprobante-row">
                    <span>Médico</span>
                    <span><?= htmlspecialchars($cita_creada['medico']) ?></span>
                </div>
                <div class="comprobante-row">
                    <span>Especialidad</span>
                    <span><?= htmlspecialchars($cita_creada['especialidad']) ?></span>
                </div>
                <div class="comprobante-row">
                    <span>Fecha</span>
                    <span><?= date('d/m/Y', strtotime($cita_creada['fecha'])) ?></span>
                </div>
                <div class="comprobante-row">
                    <span>Hora</span>
                    <span><?= $cita_creada['hora'] ?> hrs</span>
                </div>
                <div class="comprobante-row">
                    <span>Área</span>
                    <span><?= ucfirst($cita_creada['area']) ?></span>
                </div>
                <div class="comprobante-row">
                    <span>Tipo</span>
                    <span><?= ucfirst($cita_creada['tipo']) ?></span>
                </div>
            </div>
            <div class="comprobante-actions">
                <button onclick="descargarPDF()" class="btn btn-outline">
                    ⬇ Descargar PDF
                </button>
                <button onclick="cerrarComprobante()" class="btn btn-primary">
                    Listo ✓
                </button>
            </div>
        </div>
    </div>
</div>

<script>
const citaData = <?= json_encode($cita_creada) ?>;
</script>
<?php endif; ?>

<script>
// ── Sidebar móvil ──
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('overlay').classList.toggle('visible');
    document.body.style.overflow =
        document.getElementById('sidebar').classList.contains('open') ? 'hidden' : '';
}

// ── Tabs historial ──
function switchTab(tab, btn) {
    document.querySelectorAll('.tab-content').forEach(el => el.classList.remove('active'));
    document.querySelectorAll('.historial-tab').forEach(el => el.classList.remove('active'));
    document.getElementById('tab-' + tab).classList.add('active');
    btn.classList.add('active');
}

// ── Cargar horarios disponibles ──
const todosHorarios = [
    '08:00','08:30','09:00','09:30','10:00','10:30',
    '11:00','11:30','12:00','12:30','13:00','13:30',
    '14:00','14:30','15:00','15:30','16:00','16:30',
    '17:00','17:30','18:00'
];

async function cargarHorarios() {
    const medicoId = document.getElementById('medico_id').value;
    const fecha    = document.getElementById('fecha').value;
    const wrapper  = document.getElementById('horarios-wrapper');
    const horaInput = document.getElementById('hora');

    horaInput.value = '';

    if (!medicoId || !fecha) {
        wrapper.innerHTML = '<div style="font-size:0.82rem;color:var(--text-soft);padding:8px 0;">Selecciona médico y fecha para ver horarios</div>';
        return;
    }

    wrapper.innerHTML = '<div class="horarios-loading"><div class="spinner"></div> Verificando disponibilidad...</div>';

    try {
        const res  = await fetch(`/gissap/api/check_horario.php?medico_id=${medicoId}&fecha=${fecha}&tipo=medica`);
        const data = await res.json();
        const ocupados = data.ocupados || [];

        let html = '<div class="horarios-grid">';
        todosHorarios.forEach(h => {
            const ocupado = ocupados.includes(h);
            html += `<button type="button" class="horario-btn${ocupado ? '' : ''}"
                ${ocupado ? 'disabled title="Horario ocupado"' : ''}
                onclick="seleccionarHora('${h}', this)">
                ${h}
            </button>`;
        });
        html += '</div>';
        html += `<div class="horarios-hint">
            <span class="hint-dot"><span style="background:var(--surface2);border:1.5px solid var(--border);"></span> Disponible</span>
            <span class="hint-dot"><span style="background:var(--primary);"></span> Seleccionado</span>
            <span class="hint-dot"><span style="background:var(--border);opacity:0.4;"></span> Ocupado</span>
        </div>`;
        wrapper.innerHTML = html;

    } catch(e) {
        wrapper.innerHTML = '<div style="color:var(--error);font-size:0.82rem;">Error al cargar horarios. Intenta de nuevo.</div>';
    }
}

function seleccionarHora(hora, btn) {
    document.querySelectorAll('.horario-btn').forEach(b => b.classList.remove('selected'));
    btn.classList.add('selected');
    document.getElementById('hora').value = hora;
}

// ── Comprobante ──
function cerrarComprobante() {
    document.getElementById('comprobante').style.display = 'none';
}

function descargarPDF() {
    window.location.href = '/gissap/api/generar_pdf.php?cita_id=' + citaData.id;
}
</script>

</body>
</html>