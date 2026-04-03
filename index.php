<?php
require_once 'includes/auth.php';

if (estaLogueado()) {
    header('Location: /gissap/dashboard.php');
    exit;
}
if (esAdmin()) {
    header('Location: /gissap/admin/index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $curp       = trim($_POST['curp'] ?? '');
    $contrasena = $_POST['contrasena'] ?? '';

    if (empty($curp) || empty($contrasena)) {
        $error = 'Por favor completa todos los campos.';
    } else {
        $resultado = iniciarSesion($conn, $curp, $contrasena);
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
    <title>GISSAP — Iniciar sesión</title>
    <link rel="stylesheet" href="/gissap/assets/css/style.css">
    <link rel="stylesheet" href="/gissap/assets/css/auth.css">
</head>
<body class="auth-body">

<!-- Fondo animado -->
<div class="auth-bg-circles">
    <div class="pulse-circle" style="width:500px;height:500px;top:-100px;left:-150px;--dur:9s;--delay:0s;"></div>
    <div class="pulse-circle" style="width:400px;height:400px;bottom:0;right:-100px;--dur:11s;--delay:3s;"></div>
    <div class="pulse-circle" style="width:300px;height:300px;top:40%;right:30%;--dur:13s;--delay:6s;"></div>
</div>

<!-- Línea ECG decorativa -->
<div class="auth-ecg-line">
    <svg viewBox="0 0 1440 80" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none">
        <path class="ecg-path"
            d="M0,40 L200,40 L230,40 L240,10 L250,70 L260,20 L270,60 L280,40 L400,40 L430,40 L440,15 L450,65 L460,18 L470,58 L480,40 L700,40 L730,40 L740,12 L750,68 L760,16 L770,62 L780,40 L1000,40 L1030,40 L1040,8 L1050,72 L1060,14 L1070,64 L1080,40 L1440,40"
            stroke="#1a3a6b" stroke-width="1.5" fill="none" class="ecg-path"/>
    </svg>
</div>

<div class="auth-wrapper">

    <!-- Branding -->
    <div class="auth-branding">
        <div class="auth-logo">
            <div class="auth-logo-icon">
                <!-- Ícono de cruz médica SVG -->
                <svg viewBox="0 0 24 24">
                    <path d="M12 2v20M2 12h20" stroke-width="2.5"/>
                </svg>
                <div class="auth-logo-badge"></div>
            </div>
            <div class="auth-logo-text">
                <span class="auth-logo-name">GISSAP</span>
                <span class="auth-logo-tagline">Sistema Hospitalario</span>
            </div>
        </div>

        <h1 class="auth-headline">
            Atención médica<br>
            integral<br>
            y segura
        </h1>

        <p class="auth-description">
            Sistema centralizado para el registro, seguimiento y seguridad del paciente. Diseñado para hospitales de primer nivel.
        </p>

        <div class="auth-features">
            <div class="auth-feature">
                <div class="auth-feature-icon">
                    <svg viewBox="0 0 24 24"><path d="M9 12h6m-3-3v6M12 3c-4.97 0-9 4.03-9 9s4.03 9 9 9 9-4.03 9-9-4.03-9-9-9z"/></svg>
                </div>
                <span class="auth-feature-text">Registro y expediente de pacientes</span>
            </div>
            <div class="auth-feature">
                <div class="auth-feature-icon">
                    <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                </div>
                <span class="auth-feature-text">Gestión de citas médicas y farmacia</span>
            </div>
            <div class="auth-feature">
                <div class="auth-feature-icon">
                    <svg viewBox="0 0 24 24"><path d="M4.93 4.93l14.14 14.14M12 2a10 10 0 100 20A10 10 0 0012 2z"/></svg>
                </div>
                <span class="auth-feature-text">Alertas de urgencias en tiempo real</span>
            </div>
            <div class="auth-feature">
                <div class="auth-feature-icon">
                    <svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
                </div>
                <span class="auth-feature-text">Acceso seguro con CURP y contraseña</span>
            </div>
        </div>

        <div class="auth-bottom-bar">
            <div class="auth-status-dot"></div>
            <span class="auth-status-text">Sistema activo — GISSAP v1.0</span>
        </div>
    </div>

    <!-- Card login -->
    <div class="card auth-card">
        <div class="auth-card-header">
            <h2>Bienvenido</h2>
            <p>Ingresa con tu CURP y contraseña</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error">⚠️ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="curp">CURP</label>
                <div class="input-wrapper">
                    <input
                        type="text"
                        id="curp"
                        name="curp"
                        class="form-control"
                        placeholder="Ej. MELM990101HDFRZR09"
                        maxlength="18"
                        autocomplete="username"
                        value="<?= htmlspecialchars($_POST['curp'] ?? '') ?>"
                        style="text-transform:uppercase"
                        required
                    >
                    <span class="input-icon">
                        <svg viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M16 10h2M16 14h2M6 10c0-1.1.9-2 2-2s2 .9 2 2-.9 2-2 2-2-.9-2-2zM6 14h4"/></svg>
                    </span>
                </div>
            </div>

            <div class="form-group">
                <label for="contrasena">Contraseña</label>
                <div class="input-wrapper">
                    <input
                        type="password"
                        id="contrasena"
                        name="contrasena"
                        class="form-control"
                        placeholder="••••••••"
                        required
                    >
                    <span class="input-icon">
                        <svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
                    </span>
                    <button type="button" class="toggle-pass" onclick="togglePass(this)" title="Mostrar/ocultar">
                        <svg id="eye-icon" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-full btn-lg mt-2">
                Iniciar sesión →
            </button>
        </form>

        <div class="divider">¿No tienes cuenta?</div>

        <a href="/gissap/registro.php" class="btn btn-outline btn-full">
            Registrarme como paciente
        </a>

        <div class="auth-card-footer mt-2">
            <a href="/gissap/admin/index.php">Acceso administrador</a>
        </div>
    </div>

</div>

<script>
function togglePass(btn) {
    const input = document.getElementById('contrasena');
    const isPass = input.type === 'password';
    input.type = isPass ? 'text' : 'password';
    btn.querySelector('svg').style.opacity = isPass ? '0.4' : '1';
}
</script>
</body>
</html>