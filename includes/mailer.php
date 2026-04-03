<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/PHPMailer.php';
require_once __DIR__ . '/SMTP.php';
require_once __DIR__ . '/Exception.php';

function enviarCorreoCita($destinatario, $nombre, $datos_cita) {
    $mail = new PHPMailer(true);
    try {
        // Configuración SMTP
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'destru268@gmail.com'; // ← tu Gmail
        $mail->Password   = 'ubjqakahfslqmpwi';    // ← sin espacios
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->CharSet    = 'UTF-8';

        // Remitente y destinatario
        $mail->setFrom('destru268@gmail.com', 'GISSAP - Sistema Hospitalario');
        $mail->addAddress($destinatario, $nombre);

        // Contenido HTML del correo
        $mail->isHTML(true);
        $mail->Subject = 'Confirmación de cita — GISSAP';
        $mail->Body    = generarHTMLCita($nombre, $datos_cita);
        $mail->AltBody = generarTextoCita($nombre, $datos_cita);

        $mail->send();
        return ['error' => false, 'mensaje' => 'Correo enviado correctamente.'];
    } catch (Exception $e) {
        return ['error' => true, 'mensaje' => 'No se pudo enviar el correo: ' . $mail->ErrorInfo];
    }
}

function enviarCorreoFarmacia($destinatario, $nombre, $datos_farmacia) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'destru268@gmail.com';
        $mail->Password   = 'ubjqakahfslqmpwi';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom('destru268@gmail.com', 'GISSAP - Sistema Hospitalario');
        $mail->addAddress($destinatario, $nombre);

        $mail->isHTML(true);
        $mail->Subject = 'Confirmación de cita en farmacia — GISSAP';
        $mail->Body    = generarHTMLFarmacia($nombre, $datos_farmacia);
        $mail->AltBody = generarTextoFarmacia($nombre, $datos_farmacia);

        $mail->send();
        return ['error' => false, 'mensaje' => 'Correo enviado correctamente.'];
    } catch (Exception $e) {
        return ['error' => true, 'mensaje' => 'No se pudo enviar el correo: ' . $mail->ErrorInfo];
    }
}

// ── HTML del correo de cita médica ──
function generarHTMLCita($nombre, $d) {
    $nombre_safe = htmlspecialchars($nombre);
    return "
    <!DOCTYPE html>
    <html lang='es'>
    <head><meta charset='UTF-8'></head>
    <body style='margin:0;padding:0;background:#f0f4fb;font-family:Arial,sans-serif;'>
        <table width='100%' cellpadding='0' cellspacing='0' style='background:#f0f4fb;padding:32px 0;'>
            <tr><td align='center'>
                <table width='580' cellpadding='0' cellspacing='0' style='background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 4px 24px rgba(26,58,107,0.10);'>

                    <!-- Header -->
                    <tr>
                        <td style='background:linear-gradient(135deg,#0f2347,#1a3a6b);padding:28px 36px;'>
                            <table width='100%'>
                                <tr>
                                    <td>
                                        <span style='font-size:22px;font-weight:900;color:#ffffff;letter-spacing:-0.5px;'>+ GISSAP</span><br>
                                        <span style='font-size:10px;color:rgba(255,255,255,0.55);letter-spacing:2px;text-transform:uppercase;'>Sistema Hospitalario</span>
                                    </td>
                                    <td align='right'>
                                        <span style='background:rgba(255,255,255,0.12);color:#fff;font-size:11px;padding:6px 14px;border-radius:99px;'>Confirmación de cita</span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Cuerpo -->
                    <tr>
                        <td style='padding:36px;'>
                            <p style='font-size:22px;font-weight:700;color:#0f2347;margin:0 0 8px;'>¡Tu cita ha sido confirmada!</p>
                            <p style='font-size:14px;color:#5a7299;margin:0 0 28px;'>Hola <strong>{$nombre_safe}</strong>, aquí están los detalles de tu cita médica en GISSAP.</p>

                            <!-- Card de cita -->
                            <table width='100%' cellpadding='0' cellspacing='0' style='background:#f0f4fb;border-radius:12px;overflow:hidden;margin-bottom:24px;'>
                                <tr><td style='background:#1a3a6b;padding:12px 20px;'>
                                    <span style='color:#fff;font-size:12px;font-weight:700;letter-spacing:1px;text-transform:uppercase;'>Detalles de la cita</span>
                                </td></tr>
                                <tr><td style='padding:20px;'>
                                    <table width='100%' cellpadding='6' cellspacing='0'>
                                        <tr>
                                            <td style='color:#5a7299;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.8px;width:140px;'>Médico</td>
                                            <td style='color:#0f2347;font-size:14px;font-weight:600;'>{$d['medico']}</td>
                                        </tr>
                                        <tr style='background:#e8edf7;'>
                                            <td style='color:#5a7299;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.8px;padding:8px 6px;'>Especialidad</td>
                                            <td style='color:#0f2347;font-size:14px;font-weight:600;padding:8px 6px;'>{$d['especialidad']}</td>
                                        </tr>
                                        <tr>
                                            <td style='color:#5a7299;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.8px;'>Área</td>
                                            <td style='color:#0f2347;font-size:14px;font-weight:600;'>" . ucfirst($d['area']) . "</td>
                                        </tr>
                                        <tr style='background:#e8edf7;'>
                                            <td style='color:#5a7299;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.8px;padding:8px 6px;'>Fecha</td>
                                            <td style='color:#0f2347;font-size:14px;font-weight:600;padding:8px 6px;'>" . date('d/m/Y', strtotime($d['fecha'])) . "</td>
                                        </tr>
                                        <tr>
                                            <td style='color:#5a7299;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.8px;'>Hora</td>
                                            <td style='color:#0f2347;font-size:14px;font-weight:600;'>{$d['hora']} hrs</td>
                                        </tr>
                                        <tr style='background:#e8edf7;'>
                                            <td style='color:#5a7299;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.8px;padding:8px 6px;'>Tipo</td>
                                            <td style='color:#0f2347;font-size:14px;font-weight:600;padding:8px 6px;'>" . ucfirst($d['tipo']) . "</td>
                                        </tr>
                                    </table>
                                </td></tr>
                            </table>

                            <!-- Aviso -->
                            <table width='100%' cellpadding='0' cellspacing='0' style='background:#fff3cd;border-left:4px solid #d97706;border-radius:0 8px 8px 0;margin-bottom:24px;'>
                                <tr><td style='padding:14px 16px;font-size:13px;color:#92400e;'>
                                    ⏰ <strong>Recuerda:</strong> Preséntate 15 minutos antes con identificación oficial y este comprobante.
                                </td></tr>
                            </table>

                            <p style='font-size:12px;color:#8aa3c8;text-align:center;margin:0;'>
                                Si no puedes asistir, cancela tu cita con anticipación desde tu panel en GISSAP.
                            </p>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style='background:#0f2347;padding:20px 36px;text-align:center;'>
                            <p style='color:rgba(255,255,255,0.4);font-size:11px;margin:0;'>
                                GISSAP — Gestión Integral de Servicios y Seguridad del Paciente<br>
                                Este es un correo automático, por favor no respondas a este mensaje.
                            </p>
                        </td>
                    </tr>

                </table>
            </td></tr>
        </table>
    </body>
    </html>";
}

// ── Texto plano cita médica ──
function generarTextoCita($nombre, $d) {
    return "Hola {$nombre},\n\n"
        . "Tu cita médica ha sido confirmada en GISSAP.\n\n"
        . "DETALLES:\n"
        . "Médico: {$d['medico']}\n"
        . "Especialidad: {$d['especialidad']}\n"
        . "Área: {$d['area']}\n"
        . "Fecha: " . date('d/m/Y', strtotime($d['fecha'])) . "\n"
        . "Hora: {$d['hora']} hrs\n"
        . "Tipo: {$d['tipo']}\n\n"
        . "Preséntate 15 minutos antes con identificación oficial.\n\n"
        . "GISSAP - Sistema Hospitalario";
}

// ── HTML del correo de farmacia ──
function generarHTMLFarmacia($nombre, $d) {
    $nombre_safe = htmlspecialchars($nombre);
    return "
    <!DOCTYPE html>
    <html lang='es'>
    <head><meta charset='UTF-8'></head>
    <body style='margin:0;padding:0;background:#f0f4fb;font-family:Arial,sans-serif;'>
        <table width='100%' cellpadding='0' cellspacing='0' style='background:#f0f4fb;padding:32px 0;'>
            <tr><td align='center'>
                <table width='580' cellpadding='0' cellspacing='0' style='background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 4px 24px rgba(5,150,105,0.10);'>

                    <!-- Header verde farmacia -->
                    <tr>
                        <td style='background:linear-gradient(135deg,#064e3b,#059669);padding:28px 36px;'>
                            <table width='100%'>
                                <tr>
                                    <td>
                                        <span style='font-size:22px;font-weight:900;color:#ffffff;'>+ GISSAP</span><br>
                                        <span style='font-size:10px;color:rgba(255,255,255,0.55);letter-spacing:2px;text-transform:uppercase;'>Farmacia</span>
                                    </td>
                                    <td align='right'>
                                        <span style='background:rgba(255,255,255,0.15);color:#fff;font-size:11px;padding:6px 14px;border-radius:99px;'>Cita en farmacia</span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Cuerpo -->
                    <tr>
                        <td style='padding:36px;'>
                            <p style='font-size:22px;font-weight:700;color:#064e3b;margin:0 0 8px;'>¡Tu cita en farmacia está lista!</p>
                            <p style='font-size:14px;color:#5a7299;margin:0 0 28px;'>Hola <strong>{$nombre_safe}</strong>, aquí están los detalles para recoger tu medicamento.</p>

                            <table width='100%' cellpadding='0' cellspacing='0' style='background:#f0fdf9;border-radius:12px;overflow:hidden;margin-bottom:24px;'>
                                <tr><td style='background:#059669;padding:12px 20px;'>
                                    <span style='color:#fff;font-size:12px;font-weight:700;letter-spacing:1px;text-transform:uppercase;'>Detalle de recogida</span>
                                </td></tr>
                                <tr><td style='padding:20px;'>
                                    <table width='100%' cellpadding='6' cellspacing='0'>
                                        <tr>
                                            <td style='color:#5a7299;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.8px;width:140px;'>Medicamento</td>
                                            <td style='color:#064e3b;font-size:14px;font-weight:600;'>{$d['medicamento']}</td>
                                        </tr>
                                        <tr style='background:#d1fae5;'>
                                            <td style='color:#5a7299;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.8px;padding:8px 6px;'>Fecha</td>
                                            <td style='color:#064e3b;font-size:14px;font-weight:600;padding:8px 6px;'>" . date('d/m/Y', strtotime($d['fecha'])) . "</td>
                                        </tr>
                                        <tr>
                                            <td style='color:#5a7299;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.8px;'>Hora</td>
                                            <td style='color:#064e3b;font-size:14px;font-weight:600;'>{$d['hora']} hrs</td>
                                        </tr>
                                        <tr style='background:#d1fae5;'>
                                            <td style='color:#5a7299;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.8px;padding:8px 6px;'>Servicio</td>
                                            <td style='color:#064e3b;font-size:14px;font-weight:600;padding:8px 6px;'>Farmacia GISSAP</td>
                                        </tr>
                                    </table>
                                </td></tr>
                            </table>

                            <table width='100%' cellpadding='0' cellspacing='0' style='background:#dcfce7;border-left:4px solid #059669;border-radius:0 8px 8px 0;margin-bottom:24px;'>
                                <tr><td style='padding:14px 16px;font-size:13px;color:#064e3b;'>
                                    💊 <strong>Recuerda:</strong> Presenta este comprobante y tu receta médica al momento de recoger el medicamento.
                                </td></tr>
                            </table>

                            <p style='font-size:12px;color:#8aa3c8;text-align:center;margin:0;'>
                                El personal de farmacia verificará la prescripción antes de entregar el medicamento.
                            </p>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style='background:#064e3b;padding:20px 36px;text-align:center;'>
                            <p style='color:rgba(255,255,255,0.4);font-size:11px;margin:0;'>
                                GISSAP — Gestión Integral de Servicios y Seguridad del Paciente<br>
                                Este es un correo automático, por favor no respondas a este mensaje.
                            </p>
                        </td>
                    </tr>

                </table>
            </td></tr>
        </table>
    </body>
    </html>";
}

// ── Texto plano farmacia ──
function generarTextoFarmacia($nombre, $d) {
    return "Hola {$nombre},\n\n"
        . "Tu cita en farmacia ha sido confirmada en GISSAP.\n\n"
        . "DETALLES:\n"
        . "Medicamento: {$d['medicamento']}\n"
        . "Fecha: " . date('d/m/Y', strtotime($d['fecha'])) . "\n"
        . "Hora: {$d['hora']} hrs\n\n"
        . "Presenta este comprobante y tu receta médica al recoger.\n\n"
        . "GISSAP - Sistema Hospitalario";
}