<?php
require_once __DIR__ . '/includes/auth.php';
requiereLogin();

// Datos del paciente
$stmt    = query($conn, 'SELECT * FROM pacientes WHERE id = ?', 'i', [$_SESSION['paciente_id']]);
$paciente = $stmt->get_result()->fetch_assoc();

// Procesar alerta de urgencia
$alerta_creada = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['activar_urgencia'])) {
    $lat  = $_POST['latitud']   ?? null;
        $lng  = $_POST['longitud']  ?? null;
        $dir  = $_POST['direccion'] ?? null;

        query($conn,
            'INSERT INTO urgencias (paciente_id, estatus_alerta, latitud, longitud, direccion_aproximada)
            VALUES (?, "ambulancia_en_camino", ?, ?, ?)',
            'isss',
            [$_SESSION['paciente_id'], $lat, $lng, $dir]
        );
    $alerta_id = $conn->insert_id;

    $alerta_creada = [
        'id'        => $alerta_id,
        'fecha'     => date('d/m/Y'),
        'hora'      => date('H:i'),
        'paciente'  => $paciente['nombre_completo'],
        'curp'      => $paciente['curp'],
        'tel'       => $paciente['telefono'] ?: 'No registrado',
        'latitud'   => $lat,
        'longitud'  => $lng,
        'direccion' => $dir,
    ];
}

// Historial de urgencias
$stmt = query($conn,
    'SELECT * FROM urgencias WHERE paciente_id = ? ORDER BY fecha DESC LIMIT 10',
    'i', [$_SESSION['paciente_id']]
);
$historial = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Calcular edad
$edad = date_diff(date_create($paciente['fecha_nacimiento']), date_create('today'))->y;

// Iniciales
$palabras  = explode(' ', $paciente['nombre_completo']);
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
    <title>GISSAP — Urgencias</title>
    <link rel="stylesheet" href="/gissap/assets/css/style.css">
    <link rel="stylesheet" href="/gissap/assets/css/dashboard.css">
    <link rel="stylesheet" href="/gissap/assets/css/urgencias.css">
</head>
<body class="urgencias-body">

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
        <a href="/gissap/farmacia.php" class="nav-item">
            <svg viewBox="0 0 24 24"><path d="M9 3H5a2 2 0 00-2 2v4m6-6h10a2 2 0 012 2v4M9 3v18m0 0h10a2 2 0 002-2V9M9 21H5a2 2 0 01-2-2V9m0 0h18"/></svg>
            Farmacia
        </a>
        <a href="/gissap/urgencias.php" class="nav-item active urgencia">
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
            <span class="topbar-title">Urgencias</span>
        </div>
        <a href="/gissap/dashboard.php" class="btn btn-sm btn-outline">← Volver</a>
    </div>

    <div class="dash-content">

        <!-- Hero -->
        <div class="urgencias-hero">
            <div class="urgencias-hero-text">
                <h2>🚨 Módulo de Urgencias</h2>
                <p>Usa este módulo solo en caso de emergencia médica real. Al presionar el botón se notificará al personal y quedará un registro del evento.</p>
            </div>
            <div class="urgencias-hero-icon">
                <svg viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
            </div>
        </div>

        <div class="urgencias-grid">

            <!-- Botón de emergencia -->
            <div class="urgencias-btn-card">
                <div class="urgencia-pulse-wrapper">
                    <div class="urgencia-pulse-ring"></div>
                    <div class="urgencia-pulse-ring"></div>
                    <div class="urgencia-pulse-ring"></div>
                    <button class="urgencia-main-btn" id="btn-urgencia" onclick="confirmarUrgencia()">
                        <svg viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                    </button>
                </div>

                <div>
                    <p class="urgencias-btn-title">Solicitar ambulancia</p>
                    <p class="urgencias-btn-desc">
                        Al presionar se enviará una alerta inmediata con tus datos al personal de urgencias.
                    </p>
                </div>

                <div class="urgencias-advertencia">
                    ⚠️ Solo para emergencias médicas reales. El uso indebido puede afectar la atención de otros pacientes.
                </div>
            </div>

            <!-- Datos del paciente para urgencias -->
            <div class="urgencias-info-card">
                <div class="urgencias-info-header">
                    <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    <span class="urgencias-info-title">Datos que se enviarán al personal</span>
                </div>
                <div class="urgencias-dato">
                    <span class="urgencias-dato-label">Nombre</span>
                    <span class="urgencias-dato-valor"><?= htmlspecialchars($paciente['nombre_completo']) ?></span>
                </div>
                <div class="urgencias-dato">
                    <span class="urgencias-dato-label">CURP</span>
                    <span class="urgencias-dato-valor" style="font-family:monospace;font-size:0.8rem;"><?= htmlspecialchars($paciente['curp']) ?></span>
                </div>
                <div class="urgencias-dato">
                    <span class="urgencias-dato-label">Edad</span>
                    <span class="urgencias-dato-valor"><?= $edad ?> años</span>
                </div>
                <div class="urgencias-dato">
                    <span class="urgencias-dato-label">Sexo</span>
                    <span class="urgencias-dato-valor"><?= ucfirst($paciente['sexo']) ?></span>
                </div>
                <div class="urgencias-dato">
                    <span class="urgencias-dato-label">Teléfono</span>
                    <span class="urgencias-dato-valor"><?= $paciente['telefono'] ?: 'No registrado' ?></span>
                </div>
                <div class="urgencias-dato">
                    <span class="urgencias-dato-label">Alergias</span>
                    <span class="urgencias-dato-valor"><?= $paciente['alergias'] ?: 'Ninguna' ?></span>
                </div>
            </div>

        </div>

        <!-- Historial de urgencias -->
        <div class="urgencias-historial">
            <div class="panel-header" style="padding:18px 22px 14px;border-bottom:1px solid var(--border);">
                <span class="panel-title">Historial de alertas</span>
            </div>
            <?php if (empty($historial)): ?>
                <div style="text-align:center;padding:36px 20px;color:var(--text-muted);">
                    <svg viewBox="0 0 24 24" style="width:36px;height:36px;stroke:var(--border-hover);fill:none;stroke-width:1.5;margin:0 auto 10px;"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                    <p style="font-size:0.875rem;">Sin alertas registradas</p>
                </div>
            <?php else: ?>
                <?php foreach ($historial as $u): ?>
                    <div class="urgencia-historial-item">
                        <div class="urgencia-historial-icon">
                            <svg viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                        </div>
                        <div class="urgencia-historial-info">
                            <div class="urgencia-historial-fecha">
                                <?= date('d/m/Y', strtotime($u['fecha'])) ?> — <?= date('H:i', strtotime($u['fecha'])) ?> hrs
                            </div>
                            <div class="urgencia-historial-detalle">
                                Alerta enviada · <?= htmlspecialchars($u['estatus_alerta']) ?>
                            </div>
                        </div>
                        <span class="badge badge-error">Registrada</span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </div>
</main>

<!-- OVERLAY SIDEBAR -->
<div class="sidebar-overlay" id="overlay" onclick="toggleSidebar()"></div>

<!-- MODAL CONFIRMACIÓN -->
<div class="modal-overlay" id="modal-confirm" style="display:none;">
    <div class="modal-card">
        <div class="modal-header-urgencia">
            <div class="modal-sirena">🚨</div>
            <h3>¿Confirmar alerta de urgencia?</h3>
            <p>Se notificará al personal con tus datos médicos</p>
        </div>
        <div class="modal-body-urgencia">
            <div class="alerta-info">
                <div class="alerta-row">
                    <span>Paciente</span>
                    <span><?= htmlspecialchars($paciente['nombre_completo']) ?></span>
                </div>
                <div class="alerta-row">
                    <span>Teléfono</span>
                    <span><?= $paciente['telefono'] ?: 'No registrado' ?></span>
                </div>
                <div class="alerta-row">
                    <span>Alergias</span>
                    <span><?= $paciente['alergias'] ?: 'Ninguna' ?></span>
                </div>
            </div>
            <form method="POST" action="" id="form-urgencia">
                <input type="hidden" id="latitud" name="latitud">
                <input type="hidden" id="longitud" name="longitud">
                <input type="hidden" id="direccion" name="direccion">
                <div id="geo-status" style="font-size:0.8rem;color:var(--text-muted);margin-bottom:14px;min-height:20px;text-align:center;"></div>
                <div style="display:flex;gap:10px;">
                    <button type="button" class="btn btn-outline" style="flex:1;" onclick="cerrarModal()">
                        Cancelar
                    </button>
                    <button type="submit" name="activar_urgencia" id="btn-enviar" class="btn btn-danger" style="flex:1.5;" disabled>
                        🚨 Enviar alerta ahora
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL ALERTA ENVIADA -->
<?php if ($alerta_creada): ?>
<div class="modal-overlay" id="modal-enviada">
    <div class="modal-card">
        <div class="modal-header-urgencia">
            <div class="modal-sirena">🚑</div>
            <h3>¡Ambulancia en camino!</h3>
            <p>El personal ha sido notificado con tus datos</p>
        </div>
        <div class="modal-body-urgencia">
            <div class="alerta-estado">
                <div class="alerta-estado-dot"></div>
                Alerta activa — Personal notificado
            </div>
            <div class="alerta-info">
                <div class="alerta-row">
                    <span>Paciente</span>
                    <span><?= htmlspecialchars($alerta_creada['paciente']) ?></span>
                </div>
                <div class="alerta-row">
                    <span>CURP</span>
                    <span style="font-family:monospace;font-size:0.8rem;"><?= htmlspecialchars($alerta_creada['curp']) ?></span>
                </div>
                <div class="alerta-row">
                    <span>Fecha y hora</span>
                    <span><?= $alerta_creada['fecha'] ?> — <?= $alerta_creada['hora'] ?> hrs</span>
                </div>
                <div class="alerta-row">
                    <span>Teléfono</span>
                    <span><?= htmlspecialchars($alerta_creada['tel']) ?></span>
                </div>
                <?php if ($alerta_creada['latitud']): ?>
                <div class="alerta-row" style="flex-direction:column;align-items:flex-start;gap:6px;">
                    <span>Ubicación</span>
                    <span style="font-size:0.78rem;word-break:break-all;">
                        <?= htmlspecialchars(mb_substr($alerta_creada['direccion'], 0, 80)) ?>
                    </span>
                </div>
                <a href="https://www.google.com/maps?q=<?= $alerta_creada['latitud'] ?>,<?= $alerta_creada['longitud'] ?>"
                target="_blank"
                class="btn btn-outline btn-full mb-2"
                style="font-size:0.85rem;">
                📍 Ver en Google Maps
                </a>
                <?php endif; ?>
            </div>
            <button onclick="cerrarEnviada()" class="btn btn-primary btn-full">
                Entendido
            </button>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('overlay').classList.toggle('visible');
    document.body.style.overflow =
        document.getElementById('sidebar').classList.contains('open') ? 'hidden' : '';
}

function confirmarUrgencia() {
    document.getElementById('modal-confirm').style.display = 'flex';
    document.body.style.overflow = 'hidden';
    obtenerUbicacion();
}

function cerrarModal() {
    document.getElementById('modal-confirm').style.display = 'none';
    document.body.style.overflow = '';
}

function cerrarEnviada() {
    document.getElementById('modal-enviada').style.display = 'none';
    document.body.style.overflow = '';
    const btn = document.getElementById('btn-urgencia');
    btn.classList.add('activado');
    btn.innerHTML = `<svg viewBox="0 0 24 24" style="width:42px;height:42px;stroke:#fff;fill:none;stroke-width:2.5;stroke-linecap:round;"><polyline points="20 6 9 17 4 12"/></svg>`;
}

function obtenerUbicacion() {
    const status  = document.getElementById('geo-status');
    const btnEnviar = document.getElementById('btn-enviar');

    if (!navigator.geolocation) {
        status.innerHTML = '⚠️ Tu navegador no soporta geolocalización. La alerta se enviará sin ubicación.';
        status.style.color = 'var(--warning)';
        btnEnviar.disabled = false;
        return;
    }

    status.innerHTML = '<span style="display:flex;align-items:center;justify-content:center;gap:6px;"><span class="spinner" style="border-top-color:var(--error);"></span> Obteniendo tu ubicación...</span>';
    btnEnviar.disabled = true;

    navigator.geolocation.getCurrentPosition(
        async (pos) => {
            const lat = pos.coords.latitude;
            const lng = pos.coords.longitude;

            document.getElementById('latitud').value  = lat;
            document.getElementById('longitud').value = lng;

            // Intentar obtener dirección aproximada con API gratuita
            try {
                const res  = await fetch(`https://nominatim.openstreetmap.org/reverse?lat=${lat}&lon=${lng}&format=json`);
                const data = await res.json();
                const dir  = data.display_name || `${lat}, ${lng}`;
                document.getElementById('direccion').value = dir;
                status.innerHTML = `✅ Ubicación obtenida: <strong>${dir.split(',').slice(0,3).join(',')}</strong>`;
                status.style.color = 'var(--success)';
            } catch {
                document.getElementById('direccion').value = `${lat}, ${lng}`;
                status.innerHTML = `✅ Ubicación obtenida (${lat.toFixed(5)}, ${lng.toFixed(5)})`;
                status.style.color = 'var(--success)';
            }

            btnEnviar.disabled = false;
        },
        (err) => {
            let msg = '';
            switch(err.code) {
                case err.PERMISSION_DENIED:
                    msg = '❌ Permiso de ubicación denegado. La alerta se enviará sin ubicación.'; break;
                case err.POSITION_UNAVAILABLE:
                    msg = '⚠️ Ubicación no disponible. La alerta se enviará sin ubicación.'; break;
                default:
                    msg = '⚠️ No se pudo obtener ubicación. La alerta se enviará sin ubicación.';
            }
            status.innerHTML = msg;
            status.style.color = 'var(--warning)';
            btnEnviar.disabled = false;
        },
        { timeout: 10000, maximumAge: 0, enableHighAccuracy: true }
    );
}
</script>

</body>
</html>