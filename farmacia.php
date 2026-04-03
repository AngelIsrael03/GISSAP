<?php
require_once __DIR__ . '/includes/auth.php';
requiereLogin();

$error        = '';
$cita_creada  = null;

// Cancelar cita farmacia
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancelar_farmacia'])) {
    $id = intval($_POST['farmacia_id_cancelar']);
    query($conn,
        'UPDATE citas_farmacia SET estatus = "cancelada" WHERE id = ? AND paciente_id = ? AND estatus = "pendiente"',
        'ii', [$id, $_SESSION['paciente_id']]
    );
}

// Guardar cita de farmacia
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fecha       = $_POST['fecha']       ?? '';
    $hora        = $_POST['hora']        ?? '';
    $medicamento = trim($_POST['medicamento'] ?? '');

    if (!$fecha || !$hora || !$medicamento) {
        $error = 'Por favor completa todos los campos.';
    } elseif ($fecha < date('Y-m-d', strtotime('+1 day'))) {
        $error = 'La fecha debe ser a partir de mañana.';
    } else {
        $stmt = query($conn,
            'SELECT id FROM citas_farmacia
            WHERE fecha = ? AND hora = ? AND estatus != "cancelada"',
            'ss', [$fecha, $hora . ':00']
        );
        $resultado = $stmt->get_result();
        if ($resultado->num_rows > 0) {
            $error = 'Ese horario ya está ocupado. Por favor elige otro.';
        } else {
            try {
                query($conn,
                    'INSERT INTO citas_farmacia (paciente_id, medicamento, fecha, hora)
                    VALUES (?, ?, ?, ?)',
                    'isss',
                    [$_SESSION['paciente_id'], $medicamento, $fecha, $hora . ':00']
                );

                $cita_creada = [
                    'id'          => $conn->insert_id,
                    'paciente'    => $_SESSION['paciente_nombre'],
                    'medicamento' => $medicamento,
                    'fecha'       => $fecha,
                    'hora'        => $hora,
                ];

                // Enviar correo si tiene email
                $stmt_email = query($conn, 'SELECT email, nombre_completo FROM pacientes WHERE id = ?', 'i', [$_SESSION['paciente_id']]);
                $pac_data   = $stmt_email->get_result()->fetch_assoc();

                if ($pac_data['email']) {
                    require_once __DIR__ . '/includes/mailer.php';
                    enviarCorreoFarmacia($pac_data['email'], $pac_data['nombre_completo'], [
                        'medicamento' => $medicamento,
                        'fecha'       => $fecha,
                        'hora'        => $hora,
                    ]);
                }

            } catch (Exception $e) {
                $error = 'Ese horario ya no está disponible. Por favor elige otro.';
            }
        }
    }
}

// Citas farmacia del paciente
$stmt = query($conn,
    'SELECT * FROM citas_farmacia
     WHERE paciente_id = ?
     ORDER BY fecha DESC, hora DESC',
    'i', [$_SESSION['paciente_id']]
);
$mis_citas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$citas_proximas = array_filter($mis_citas, fn($c) =>
    $c['fecha'] >= date('Y-m-d') && $c['estatus'] === 'pendiente'
);

$citas_pasadas = array_filter($mis_citas, fn($c) =>
    $c['fecha'] < date('Y-m-d') || $c['estatus'] !== 'pendiente'
);

// Iniciales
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
    <title>GISSAP — Farmacia</title>
    <link rel="stylesheet" href="/gissap/assets/css/style.css">
    <link rel="stylesheet" href="/gissap/assets/css/dashboard.css">
    <link rel="stylesheet" href="/gissap/assets/css/farmacia.css">
</head>
<body class="farmacia-body">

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
        <a href="/gissap/perfil.php" class="nav-item">
            <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            Mi perfil
        </a>
        <span class="nav-section-label">Servicios</span>
        <a href="/gissap/citas.php" class="nav-item">
            <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
            Mis citas
        </a>
        <a href="/gissap/farmacia.php" class="nav-item active">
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
            <span class="topbar-title">Farmacia</span>
        </div>
        <a href="/gissap/dashboard.php" class="btn btn-sm btn-outline">← Volver</a>
    </div>

    <div class="dash-content">

        <?php if ($error): ?>
            <div class="alert alert-error mb-2">⚠️ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- Hero -->
        <div class="farmacia-hero">
            <div class="farmacia-hero-text">
                <h2>Cita en farmacia</h2>
                <p>Agenda el horario para recoger tu medicamento sin filas</p>
            </div>
            <div class="farmacia-hero-icon">
                <svg viewBox="0 0 24 24"><path d="M9 3H5a2 2 0 00-2 2v4m6-6h10a2 2 0 012 2v4M9 3v18m0 0h10a2 2 0 002-2V9M9 21H5a2 2 0 01-2-2V9m0 0h18"/><path d="M12 11v6M9 14h6"/></svg>
            </div>
        </div>

        <div class="farmacia-grid">

            <!-- Formulario -->
            <div class="farmacia-form-card">
                <div class="farmacia-form-topbar"></div>
                <div class="farmacia-form-body">
                    <p class="farmacia-form-title">Agendar recogida</p>
                    <p class="farmacia-form-sub">Selecciona medicamento, fecha y horario disponible</p>

                    <form method="POST" action="" autocomplete="off">

                        <div class="form-group">
                            <label for="medicamento">Medicamento *</label>
                            <input
                                type="text"
                                id="medicamento"
                                name="medicamento"
                                class="form-control"
                                placeholder="Ej. Metformina 500mg, Paracetamol..."
                                required
                            >
                            <span class="form-hint" style="font-size:0.74rem;color:var(--text-soft);margin-top:4px;display:block;">
                                Escribe el medicamento tal como aparece en tu receta
                            </span>
                        </div>

                        <div class="form-group">
                            <label for="fecha">Fecha de recogida *</label>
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
                            <div id="horarios-wrapper">
                                <div style="font-size:0.82rem;color:var(--text-soft);padding:8px 0;">
                                    Selecciona una fecha para ver los horarios
                                </div>
                            </div>
                        </div>

                        <div style="padding-top:16px;border-top:1px solid var(--border);margin-top:8px;">
                            <button type="submit" class="btn btn-full" style="background:#059669;color:#fff;padding:14px;font-size:0.95rem;font-weight:600;border-radius:var(--radius-md);border:none;cursor:pointer;transition:var(--transition);"
                                onmouseover="this.style.background='#047857'"
                                onmouseout="this.style.background='#059669'">
                                Confirmar cita en farmacia →
                            </button>
                        </div>

                    </form>
                </div>
            </div>

            <!-- Mis citas farmacia próximas -->
            <div class="farmacia-citas-panel">
                <div class="panel-header" style="padding:18px 22px 14px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;">
                    <span class="panel-title">Mis citas próximas</span>
                    <span class="badge badge-success"><?= count($citas_proximas) ?> pendiente<?= count($citas_proximas) !== 1 ? 's' : '' ?></span>
                </div>

                <?php if (empty($citas_proximas)): ?>
                    <div class="empty-state" style="text-align:center;padding:36px 20px;color:var(--text-muted);">
                        <svg viewBox="0 0 24 24" style="width:36px;height:36px;stroke:var(--border-hover);fill:none;stroke-width:1.5;margin:0 auto 10px;">
                            <path d="M9 3H5a2 2 0 00-2 2v4m6-6h10a2 2 0 012 2v4M9 3v18m0 0h10a2 2 0 002-2V9M9 21H5a2 2 0 01-2-2V9m0 0h18"/>
                        </svg>
                        <p style="font-size:0.875rem;">No tienes citas próximas en farmacia</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($citas_proximas as $c): ?>
                        <div class="farmacia-cita-item">
                            <div class="farmacia-cita-icon">
                                <svg viewBox="0 0 24 24"><path d="M9 3H5a2 2 0 00-2 2v4m6-6h10a2 2 0 012 2v4M9 3v18m0 0h10a2 2 0 002-2V9M9 21H5a2 2 0 01-2-2V9m0 0h18"/><path d="M12 11v6M9 14h6"/></svg>
                            </div>
                            <div class="farmacia-cita-info">
                                <div class="farmacia-cita-fecha">
                                    <?= date('d/m/Y', strtotime($c['fecha'])) ?> — <?= substr($c['hora'], 0, 5) ?> hrs
                                </div>
                                <div class="farmacia-cita-detalle">
                                    <?= htmlspecialchars($c['medicamento']) ?>
                                </div>
                            </div>
                            <div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;">
                                <a href="/gissap/api/generar_pdf.php?farmacia_id=<?= $c['id'] ?>"
                                class="btn btn-sm btn-outline">⬇ PDF</a>
                                <form method="POST" action=""
                                    onsubmit="return confirm('¿Cancelar esta cita de farmacia?')">
                                    <input type="hidden" name="farmacia_id_cancelar" value="<?= $c['id'] ?>">
                                    <button type="submit" name="cancelar_farmacia" class="btn btn-sm btn-danger">Cancelar</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <?php if (!empty($citas_pasadas)): ?>
                    <div style="padding:14px 22px;border-top:1px solid var(--border);">
                        <p style="font-size:0.75rem;font-weight:700;letter-spacing:0.8px;text-transform:uppercase;color:var(--text-muted);margin-bottom:10px;">Historial</p>
                        <?php foreach (array_slice($citas_pasadas, 0, 3) as $c): ?>
                            <div class="farmacia-cita-item" style="padding:12px 0;opacity:0.65;">
                                <div class="farmacia-cita-info">
                                    <div class="farmacia-cita-fecha"><?= date('d/m/Y', strtotime($c['fecha'])) ?> — <?= substr($c['hora'], 0, 5) ?> hrs</div>
                                    <div class="farmacia-cita-detalle"><?= htmlspecialchars($c['medicamento']) ?></div>
                                </div>
                                <div style="display:flex;gap:6px;align-items:center;">
                                    <a href="/gissap/api/generar_pdf.php?farmacia_id=<?= $c['id'] ?>"
                                    class="btn btn-sm btn-outline" style="opacity:1;">⬇ PDF</a>
                                    <span class="badge badge-muted"><?= ucfirst($c['estatus']) ?></span>
                                </div>
                                        </div>
                                    <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </div>
</main>

<!-- OVERLAY SIDEBAR -->
<div class="sidebar-overlay" id="overlay" onclick="toggleSidebar()"></div>

<!-- COMPROBANTE -->
<?php if ($cita_creada): ?>
<div class="comprobante-overlay" id="comprobante">
    <div class="comprobante-card">
        <div class="comprobante-header">
            <div class="comprobante-check">
                <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
            </div>
            <h3>¡Cita en farmacia confirmada!</h3>
            <p>Tu cita ha sido registrada exitosamente</p>
        </div>
        <div class="comprobante-body">
            <div class="comprobante-info">
                <div class="comprobante-row">
                    <span>Paciente</span>
                    <span><?= htmlspecialchars($cita_creada['paciente']) ?></span>
                </div>
                <div class="comprobante-row">
                    <span>Medicamento</span>
                    <span><?= htmlspecialchars($cita_creada['medicamento']) ?></span>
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
                    <span>Servicio</span>
                    <span>Farmacia</span>
                </div>
            </div>
            <div class="comprobante-actions">
                <button onclick="descargarPDF()" class="btn btn-outline">⬇ Descargar PDF</button>
                <button onclick="cerrarComprobante()" class="btn" style="background:#059669;color:#fff;flex:1;">Listo ✓</button>
            </div>
        </div>
    </div>
</div>
<script>
const citaData = <?= json_encode($cita_creada) ?>;
</script>
<?php endif; ?>

<script>
// ── Sidebar ──
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('overlay').classList.toggle('visible');
    document.body.style.overflow =
        document.getElementById('sidebar').classList.contains('open') ? 'hidden' : '';
}

// ── Horarios farmacia ──
const todosHorarios = [
    '08:00','08:30','09:00','09:30','10:00','10:30',
    '11:00','11:30','12:00','12:30','13:00','13:30',
    '14:00','14:30','15:00','15:30','16:00','16:30',
    '17:00','17:30','18:00'
];

async function cargarHorarios() {
    const fecha   = document.getElementById('fecha').value;
    const wrapper = document.getElementById('horarios-wrapper');
    const horaInput = document.getElementById('hora');
    horaInput.value = '';

    if (!fecha) return;

    wrapper.innerHTML = '<div style="display:flex;align-items:center;gap:8px;font-size:0.82rem;color:var(--text-muted);padding:8px 0;"><div class="spinner"></div> Verificando disponibilidad...</div>';

    try {
        const res  = await fetch(`/gissap/api/check_horario.php?fecha=${fecha}&tipo=farmacia`);
        const data = await res.json();
        const ocupados = data.ocupados || [];

        let html = '<div class="horarios-grid">';
        todosHorarios.forEach(h => {
            const ocupado = ocupados.includes(h);
            html += `<button type="button" class="horario-btn"
                ${ocupado ? 'disabled title="Ocupado"' : ''}
                onclick="seleccionarHora('${h}', this)">
                ${h}
            </button>`;
        });
        html += '</div>';
        wrapper.innerHTML = html;
    } catch(e) {
        wrapper.innerHTML = '<div style="color:var(--error);font-size:0.82rem;">Error al cargar horarios.</div>';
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
    window.location.href = '/gissap/api/generar_pdf.php?farmacia_id=' + citaData.id;
}
</script>

</body>
</html>