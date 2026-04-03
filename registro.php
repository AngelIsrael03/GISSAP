<?php
require_once __DIR__ . '/includes/auth.php';

if (estaLogueado()) {
    header('Location: /gissap/dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos = [
        'nombre_completo'  => trim($_POST['nombre_completo'] ?? ''),
        'curp'             => strtoupper(trim($_POST['curp'] ?? '')),
        'fecha_nacimiento' => $_POST['fecha_nacimiento'] ?? '',
        'sexo'             => $_POST['sexo'] ?? '',
        'telefono'         => trim($_POST['telefono'] ?? ''),
        'email'            => trim($_POST['email'] ?? ''),
        'alergias'         => trim($_POST['alergias'] ?? ''),
        'contrasena'       => $_POST['contrasena'] ?? '',
        'contrasena2'      => $_POST['contrasena2'] ?? '',
    ];

    if (empty($datos['nombre_completo']) || empty($datos['curp']) ||
        empty($datos['fecha_nacimiento']) || empty($datos['sexo']) ||
        empty($datos['contrasena'])) {
        $error = 'Por favor completa todos los campos obligatorios.';
    } elseif (strlen($datos['curp']) !== 18) {
        $error = 'La CURP debe tener exactamente 18 caracteres.';
    } elseif ($datos['contrasena'] !== $datos['contrasena2']) {
        $error = 'Las contraseñas no coinciden.';
    } elseif (strlen($datos['contrasena']) < 8) {
        $error = 'La contraseña debe tener al menos 8 caracteres.';
    } else {
        $resultado = registrarPaciente($conn, $datos);
        if ($resultado['error']) {
            $error = $resultado['mensaje'];
        } else {
            header('Location: /gissap/dashboard.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GISSAP — Registro de paciente</title>
    <link rel="stylesheet" href="/gissap/assets/css/style.css">
    <link rel="stylesheet" href="/gissap/assets/css/registro.css">
</head>
<body class="registro-body">

    <!-- Header -->
    <div class="registro-header">
        <div class="registro-logo-icon">
            <svg viewBox="0 0 24 24"><path d="M12 2v20M2 12h20" stroke-width="2.5"/></svg>
        </div>
        <div>
            <div class="registro-logo-name">GISSAP</div>
            <div class="registro-logo-sub">Sistema Hospitalario</div>
        </div>
    </div>

    <!-- Card -->
    <div class="registro-card">
        <div class="registro-card-topbar"></div>
        <div class="registro-card-body">

            <!-- Indicador 2 pasos -->
            <div class="steps-indicator">
                <div class="step-item active" id="step-ind-1">
                    <div class="step-circle">1</div>
                    <span class="step-label">Datos personales</span>
                </div>
                <div class="step-item" id="step-ind-2">
                    <div class="step-circle">2</div>
                    <span class="step-label">Contraseña</span>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-error mb-2">⚠️ <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="" id="form-registro" autocomplete="off">

                <!-- ── PASO 1: DATOS PERSONALES ── -->
                <div class="step-section active" id="step-1">
                    <p class="step-title">Datos personales</p>
                    <p class="step-subtitle">Esta información formará tu expediente en el sistema</p>

                    <div class="form-grid">

                        <div class="form-group full">
                            <label for="nombre_completo">Nombre completo *</label>
                            <input
                                type="text"
                                id="nombre_completo"
                                name="nombre_completo"
                                class="form-control"
                                placeholder="Ej. María González Pérez"
                                value="<?= htmlspecialchars($_POST['nombre_completo'] ?? '') ?>"
                                required
                            >
                        </div>

                        <div class="form-group full">
                            <label for="curp">CURP *</label>
                            <input
                                type="text"
                                id="curp"
                                name="curp"
                                class="form-control"
                                placeholder="Ej. GOPM990101MDFNRR09"
                                maxlength="18"
                                value="<?= htmlspecialchars($_POST['curp'] ?? '') ?>"
                                style="text-transform:uppercase; letter-spacing:1.5px;"
                                required
                            >
                            <span class="form-hint">18 caracteres exactos — se usará para iniciar sesión</span>
                        </div>

                        <div class="form-group">
                            <label for="fecha_nacimiento">Fecha de nacimiento *</label>
                            <input
                                type="date"
                                id="fecha_nacimiento"
                                name="fecha_nacimiento"
                                class="form-control"
                                max="<?= date('Y-m-d') ?>"
                                value="<?= htmlspecialchars($_POST['fecha_nacimiento'] ?? '') ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label>Sexo *</label>
                            <div class="radio-group">
                                <div class="radio-option">
                                    <input type="radio" id="sexo-m" name="sexo" value="masculino"
                                        <?= (($_POST['sexo'] ?? '') === 'masculino') ? 'checked' : '' ?>>
                                    <label class="radio-label" for="sexo-m">♂ Masc.</label>
                                </div>
                                <div class="radio-option">
                                    <input type="radio" id="sexo-f" name="sexo" value="femenino"
                                        <?= (($_POST['sexo'] ?? '') === 'femenino') ? 'checked' : '' ?>>
                                    <label class="radio-label" for="sexo-f">♀ Fem.</label>
                                </div>
                                <div class="radio-option">
                                    <input type="radio" id="sexo-o" name="sexo" value="otro"
                                        <?= (($_POST['sexo'] ?? '') === 'otro') ? 'checked' : '' ?>>
                                    <label class="radio-label" for="sexo-o">Otro</label>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="telefono">Teléfono</label>
                            <input
                                type="tel"
                                id="telefono"
                                name="telefono"
                                class="form-control"
                                placeholder="Ej. 4771234567"
                                maxlength="15"
                                value="<?= htmlspecialchars($_POST['telefono'] ?? '') ?>"
                            >
                        </div>

                        <div class="form-group">
                            <label for="email">Correo electrónico</label>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                class="form-control"
                                placeholder="correo@ejemplo.com"
                                value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                            >
                            <span class="form-hint">Opcional — para confirmaciones de cita</span>
                        </div>

                        <div class="form-group full">
                            <label for="alergias">Alergias conocidas</label>
                            <input
                                type="text"
                                id="alergias"
                                name="alergias"
                                class="form-control"
                                placeholder="Ej. Penicilina, látex... (dejar vacío si ninguna)"
                                value="<?= htmlspecialchars($_POST['alergias'] ?? '') ?>"
                            >
                        </div>

                    </div>

                    <div class="step-nav">
                        <a href="/gissap/index.php" class="btn btn-ghost btn-sm">← Volver</a>
                        <button type="button" class="btn btn-primary" onclick="irPaso(2)">
                            Siguiente →
                        </button>
                    </div>
                </div>

                <!-- ── PASO 2: CONTRASEÑA ── -->
                <div class="step-section" id="step-2">
                    <p class="step-title">Crea tu contraseña</p>
                    <p class="step-subtitle">Usarás tu CURP y esta contraseña cada vez que inicies sesión</p>

                    <div class="form-grid">

                        <div class="form-group full">
                            <label for="contrasena">Contraseña *</label>
                            <div class="input-wrapper" style="position:relative;">
                                <input
                                    type="password"
                                    id="contrasena"
                                    name="contrasena"
                                    class="form-control"
                                    placeholder="Mínimo 8 caracteres"
                                    oninput="checkStrength(this.value)"
                                    required
                                >
                                <button type="button" class="toggle-pass" onclick="togglePass('contrasena', this)">
                                    <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                            </div>
                            <div class="password-strength">
                                <div class="strength-bar" id="bar1"></div>
                                <div class="strength-bar" id="bar2"></div>
                                <div class="strength-bar" id="bar3"></div>
                                <div class="strength-bar" id="bar4"></div>
                                <span class="strength-label" id="strength-label"></span>
                            </div>
                        </div>

                        <div class="form-group full">
                            <label for="contrasena2">Confirmar contraseña *</label>
                            <div class="input-wrapper" style="position:relative;">
                                <input
                                    type="password"
                                    id="contrasena2"
                                    name="contrasena2"
                                    class="form-control"
                                    placeholder="Repite tu contraseña"
                                    oninput="checkMatch()"
                                    required
                                >
                                <button type="button" class="toggle-pass" onclick="togglePass('contrasena2', this)">
                                    <svg viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                            </div>
                            <span class="form-hint" id="match-hint"></span>
                        </div>

                    </div>

                    <div class="step-nav">
                        <button type="button" class="btn btn-outline" onclick="irPaso(1)">← Anterior</button>
                        <button type="submit" class="btn btn-primary btn-lg">
                            Registrarme →
                        </button>
                    </div>
                </div>

            </form>
        </div>
    </div>

    <div class="registro-footer">
        ¿Ya tienes cuenta? <a href="/gissap/index.php">Inicia sesión aquí</a>
    </div>

<script>
let pasoActual = 1;

function irPaso(n) {
    if (n > pasoActual && !validarPaso(pasoActual)) return;

    document.getElementById('step-' + pasoActual).classList.remove('active');
    document.getElementById('step-ind-' + pasoActual).classList.remove('active');

    if (n > pasoActual) {
        document.getElementById('step-ind-' + pasoActual).classList.add('completed');
    } else {
        document.getElementById('step-ind-' + pasoActual).classList.remove('completed');
    }

    pasoActual = n;
    document.getElementById('step-' + pasoActual).classList.add('active');
    document.getElementById('step-ind-' + pasoActual).classList.add('active');
}

function validarPaso(paso) {
    if (paso === 1) {
        const nombre = document.getElementById('nombre_completo').value.trim();
        const curp   = document.getElementById('curp').value.trim();
        const fecha  = document.getElementById('fecha_nacimiento').value;
        const sexo   = document.querySelector('input[name="sexo"]:checked');
        if (!nombre)           { alert('Ingresa tu nombre completo.'); return false; }
        if (curp.length !== 18){ alert('La CURP debe tener 18 caracteres.'); return false; }
        if (!fecha)            { alert('Selecciona tu fecha de nacimiento.'); return false; }
        if (!sexo)             { alert('Selecciona tu sexo.'); return false; }
    }
    return true;
}

function checkStrength(val) {
    let score = 0;
    if (val.length >= 8)           score++;
    if (/[A-Z]/.test(val))         score++;
    if (/[0-9]/.test(val))         score++;
    if (/[^A-Za-z0-9]/.test(val))  score++;

    const levels = ['','weak','medium','strong','strong'];
    const labels = ['','Débil','Regular','Buena','Fuerte'];

    ['bar1','bar2','bar3','bar4'].forEach((id, i) => {
        const el = document.getElementById(id);
        el.className = 'strength-bar';
        if (i < score) el.classList.add(levels[score]);
    });
    document.getElementById('strength-label').textContent = val.length ? labels[score] : '';
}

function checkMatch() {
    const p1   = document.getElementById('contrasena').value;
    const p2   = document.getElementById('contrasena2').value;
    const hint = document.getElementById('match-hint');
    if (!p2) { hint.textContent = ''; return; }
    if (p1 === p2) {
        hint.textContent = '✓ Las contraseñas coinciden';
        hint.style.color = 'var(--success)';
    } else {
        hint.textContent = '✗ No coinciden';
        hint.style.color = 'var(--error)';
    }
}

function togglePass(id, btn) {
    const input = document.getElementById(id);
    input.type  = input.type === 'password' ? 'text' : 'password';
    btn.querySelector('svg').style.opacity = input.type === 'text' ? '0.4' : '1';
}
</script>

</body>
</html>