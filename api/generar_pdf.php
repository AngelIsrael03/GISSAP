<?php
require_once __DIR__ . '/../includes/auth.php';
requiereLogin();

require_once __DIR__ . '/../includes/fpdf/fpdf.php';

$cita_id     = intval($_GET['cita_id'] ?? 0);
$farmacia_id = intval($_GET['farmacia_id'] ?? 0);

// ── Clase PDF personalizada ──
class GISSAP_PDF extends FPDF {
    public $folio = '';

    function Header() {
        // Fondo azul marino en el header
        $this->SetFillColor(15, 35, 71);
        $this->Rect(0, 0, 210, 38, 'F');

        // Cruz médica (simulada con texto)
        $this->SetFont('Arial', 'B', 18);
        $this->SetTextColor(14, 148, 211);
        $this->SetXY(10, 8);
        $this->Cell(15, 15, '+', 0, 0, 'C');

        // Nombre del sistema
        $this->SetFont('Arial', 'B', 16);
        $this->SetTextColor(255, 255, 255);
        $this->SetXY(24, 9);
        $this->Cell(80, 8, 'GISSAP', 0, 2, 'L');

        // Subtítulo
        $this->SetFont('Arial', '', 8);
        $this->SetTextColor(111, 168, 168);
        $this->SetXY(24, 18);
        $this->Cell(120, 5, 'GESTION INTEGRAL DE SERVICIOS Y SEGURIDAD DEL PACIENTE', 0, 0, 'L');

        // Fecha en el lado derecho
        $this->SetFont('Arial', '', 8);
        $this->SetTextColor(180, 200, 220);
        $this->SetXY(140, 9);
        $this->Cell(60, 5, 'Fecha: ' . date('d/m/Y H:i') . ' hrs', 0, 2, 'R');
        $this->SetXY(140, 15);
        $this->Cell(60, 5, 'Folio: GISSAP-' . $this->folio, 0, 0, 'R');
        $this->Ln(18);
    }

    function Footer() {
        $this->SetY(-18);
        $this->SetFillColor(15, 35, 71);
        $this->Rect(0, $this->GetY(), 210, 20, 'F');
        $this->SetFont('Arial', 'I', 8);
        $this->SetTextColor(111, 168, 168);
        $this->Cell(0, 10, 'GISSAP - Sistema Hospitalario  |  Documento generado automaticamente  |  Pagina ' . $this->PageNo(), 0, 0, 'C');
    }

    function SectionTitle($title, $color = [26, 58, 107]) {
        $this->SetFillColor($color[0], $color[1], $color[2]);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Arial', 'B', 10);
        $this->SetX(10);
        $this->Cell(190, 8, '  ' . strtoupper($title), 0, 1, 'L', true);
        $this->Ln(3);
    }

    function DataRow($label, $value, $fill = false) {
        $this->SetFillColor(240, 244, 251);
        $this->SetTextColor(90, 114, 153);
        $this->SetFont('Arial', 'B', 9);
        $this->SetX(10);
        $this->Cell(55, 8, $label . ':', 0, 0, 'L', $fill);

        $this->SetTextColor(15, 31, 61);
        $this->SetFont('Arial', '', 9);
        $this->Cell(135, 8, $value ?: '---', 0, 1, 'L', $fill);
    }

    function StatusBadge($status) {
        $colors = [
            'pendiente'  => [5, 150, 105],
            'completada' => [26, 58, 107],
            'cancelada'  => [220, 38, 38],
        ];
        $color = $colors[$status] ?? [111, 168, 168];
        $this->SetFillColor($color[0], $color[1], $color[2]);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Arial', 'B', 9);
        $this->SetX(10);
        $this->Cell(40, 7, '  ' . strtoupper($status), 0, 1, 'L', true);
    }
}

$pdf = new GISSAP_PDF();
$pdf->folio = str_pad(($cita_id ?: $farmacia_id), 6, '0', STR_PAD_LEFT);
$pdf->SetMargins(10, 10, 10);
$pdf->SetAutoPageBreak(true, 20);
$pdf->AddPage();
$pdf->Ln(6); // ← agrega esto

// ════════════════════════════════════════
// PDF PARA CITA MÉDICA
// ════════════════════════════════════════
if ($cita_id > 0) {

    // Obtener datos de la cita
    $stmt = query($conn,
        'SELECT c.*, p.nombre_completo, p.curp, p.fecha_nacimiento, p.sexo,
                p.telefono, p.email, p.alergias,
                m.nombre as medico_nombre, m.especialidad
         FROM citas c
         JOIN pacientes p ON c.paciente_id = p.id
         JOIN medicos m ON c.medico_id = m.id
         WHERE c.id = ? AND c.paciente_id = ?',
        'ii', [$cita_id, $_SESSION['paciente_id']]
    );
    $cita = $stmt->get_result()->fetch_assoc();

    if (!$cita) {
        die('Cita no encontrada.');
    }

    $edad = date_diff(date_create($cita['fecha_nacimiento']), date_create('today'))->y;

    // Título del comprobante
    $pdf->SetFont('Arial', 'B', 14);
    $pdf->SetTextColor(15, 35, 71);
    $pdf->SetX(10);
    $pdf->Cell(0, 10, 'COMPROBANTE DE CITA MEDICA', 0, 1, 'C');

    $pdf->SetFont('Arial', '', 9);
    $pdf->SetTextColor(90, 114, 153);
    $pdf->SetX(10);
    $pdf->Cell(0, 6, 'Este documento es el comprobante oficial de su cita medica en GISSAP.', 0, 1, 'C');
    $pdf->Ln(4);

    // Sección: Datos del paciente
    $pdf->SectionTitle('Datos del Paciente');
    $pdf->DataRow('Nombre completo', iconv('UTF-8', 'ISO-8859-1', $cita['nombre_completo']), false);
    $pdf->DataRow('CURP', $cita['curp'], true);
    $pdf->DataRow('Edad', $edad . ' anos', false);
    $pdf->DataRow('Sexo', iconv('UTF-8', 'ISO-8859-1', ucfirst($cita['sexo'])), true);
    $pdf->DataRow('Telefono', $cita['telefono'] ?: 'No registrado', false);
    $pdf->DataRow('Correo', $cita['email'] ?: 'No registrado', true);
    $pdf->DataRow('Alergias', iconv('UTF-8', 'ISO-8859-1', $cita['alergias'] ?: 'Ninguna'), false);
    $pdf->Ln(6);

    // Sección: Detalles de la cita
    $pdf->SectionTitle('Detalles de la Cita');
    $pdf->DataRow('Medico asignado', iconv('UTF-8', 'ISO-8859-1', $cita['medico_nombre']), false);
    $pdf->DataRow('Especialidad', iconv('UTF-8', 'ISO-8859-1', $cita['especialidad']), true);
    $pdf->DataRow('Area', iconv('UTF-8', 'ISO-8859-1', ucfirst($cita['area'])), false);
    $pdf->DataRow('Tipo de consulta', iconv('UTF-8', 'ISO-8859-1', ucfirst($cita['tipo'])), true);
    $pdf->DataRow('Fecha de cita', date('d/m/Y', strtotime($cita['fecha'])), false);
    $pdf->DataRow('Hora de cita', substr($cita['hora'], 0, 5) . ' hrs', true);
    $pdf->DataRow('Motivo', iconv('UTF-8', 'ISO-8859-1', $cita['motivo']), false);
    $pdf->Ln(6);

    // Sección: Estado
    $pdf->SectionTitle('Estado de la Cita');
    $pdf->Ln(2);
    $pdf->SetX(10);
    $pdf->SetFont('Arial', '', 9);
    $pdf->SetTextColor(90, 114, 153);
    $pdf->Cell(55, 8, 'Estado actual:', 0, 0, 'L');
    $pdf->StatusBadge($cita['estatus']);
    $pdf->Ln(4);

    // Aviso
    $pdf->SetFillColor(240, 244, 251);
    $pdf->SetTextColor(90, 114, 153);
    $pdf->SetFont('Arial', 'I', 8);
    $pdf->SetX(10);
    $pdf->MultiCell(190, 5,
        iconv('UTF-8', 'ISO-8859-1',
            'IMPORTANTE: Presentarse 15 minutos antes de su cita con identificación oficial y este comprobante. ' .
            'En caso de no poder asistir, favor de cancelar con anticipación. ' .
            'GISSAP no se hace responsable por citas no canceladas.'
        ), 1, 'L', true
    );

    $filename = 'Cita_GISSAP_' . str_pad($cita_id, 6, '0', STR_PAD_LEFT) . '.pdf';
}

// ════════════════════════════════════════
// PDF PARA CITA DE FARMACIA
// ════════════════════════════════════════
elseif ($farmacia_id > 0) {

    $stmt = query($conn,
        'SELECT cf.*, p.nombre_completo, p.curp, p.telefono, p.email
         FROM citas_farmacia cf
         JOIN pacientes p ON cf.paciente_id = p.id
         WHERE cf.id = ? AND cf.paciente_id = ?',
        'ii', [$farmacia_id, $_SESSION['paciente_id']]
    );
    $cita = $stmt->get_result()->fetch_assoc();

    if (!$cita) {
        die('Cita de farmacia no encontrada.');
    }

    // Título
    $pdf->SetFont('Arial', 'B', 14);
    $pdf->SetTextColor(15, 35, 71);
    $pdf->SetX(10);
    $pdf->Cell(0, 10, 'COMPROBANTE DE CITA EN FARMACIA', 0, 1, 'C');

    $pdf->SetFont('Arial', '', 9);
    $pdf->SetTextColor(90, 114, 153);
    $pdf->SetX(10);
    $pdf->Cell(0, 6, 'Este documento es el comprobante para recoger su medicamento en farmacia.', 0, 1, 'C');
    $pdf->Ln(4);

    // Sección: Datos del paciente
    $pdf->SectionTitle('Datos del Paciente', [5, 78, 60]);
    $pdf->DataRow('Nombre completo', iconv('UTF-8', 'ISO-8859-1', $cita['nombre_completo']), false);
    $pdf->DataRow('CURP', $cita['curp'], true);
    $pdf->DataRow('Telefono', $cita['telefono'] ?: 'No registrado', false);
    $pdf->DataRow('Correo', $cita['email'] ?: 'No registrado', true);
    $pdf->Ln(6);

    // Sección: Farmacia
    $pdf->SectionTitle('Detalle de Recogida', [5, 78, 60]);
    $pdf->DataRow('Medicamento', iconv('UTF-8', 'ISO-8859-1', $cita['medicamento']), false);
    $pdf->DataRow('Fecha de recogida', date('d/m/Y', strtotime($cita['fecha'])), true);
    $pdf->DataRow('Hora de recogida', substr($cita['hora'], 0, 5) . ' hrs', false);
    $pdf->DataRow('Servicio', 'Farmacia GISSAP', true);
    $pdf->Ln(6);

    // Estado
    $pdf->SectionTitle('Estado', [5, 78, 60]);
    $pdf->Ln(2);
    $pdf->SetX(10);
    $pdf->SetFont('Arial', '', 9);
    $pdf->SetTextColor(90, 114, 153);
    $pdf->Cell(55, 8, 'Estado actual:', 0, 0, 'L');
    $pdf->StatusBadge($cita['estatus']);
    $pdf->Ln(4);

    // Aviso
    $pdf->SetFillColor(224, 247, 238);
    $pdf->SetTextColor(5, 78, 60);
    $pdf->SetFont('Arial', 'I', 8);
    $pdf->SetX(10);
    $pdf->MultiCell(190, 5,
        iconv('UTF-8', 'ISO-8859-1',
            'IMPORTANTE: Presentar este comprobante y su receta medica al momento de recoger el medicamento. ' .
            'El personal de farmacia verificara la prescripcion antes de entregar el medicamento.'
        ), 1, 'L', true
    );

    $filename = 'Farmacia_GISSAP_' . str_pad($farmacia_id, 6, '0', STR_PAD_LEFT) . '.pdf';

} else {
    die('Parámetros inválidos.');
}

// Generar y descargar el PDF
$pdf->Output('D', $filename);