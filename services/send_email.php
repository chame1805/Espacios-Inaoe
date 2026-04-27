<?php
date_default_timezone_set("America/Mexico_City");

// Cargar modelo de emails
require_once __DIR__ . '/../model/email/model_email.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Configuración correo desde .env
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

function enviarCorreo($correoDestino, $asunto, $mensaje) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->CharSet   = 'UTF-8';
        $mail->Host      = getenv('SMTP_HOST') ?: 'smtp.gmail.com';
        $mail->SMTPAuth  = true;
        $mail->Username  = getenv('SMTP_USER') ?: '';
        $mail->Password  = getenv('SMTP_PASS') ?: '';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port      = intval(getenv('SMTP_PORT') ?: 587);
        $mail->setFrom(
            getenv('SMTP_FROM')      ?: getenv('SMTP_USER'),
            getenv('SMTP_FROM_NAME') ?: 'Sistema INAOE'
        );
        $mail->addAddress($correoDestino);
        $mail->Subject = $asunto;
        $mail->Body    = $mensaje;
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("PHPMailer Error: " . $e->getMessage());
        return false;
    }
}

$id_student         = $_GET['id_student']         ?? null;
$fk_process_catalog = $_GET['fk_process_catalog'] ?? null;
$proceso            = $_GET['proceso']             ?? 'Proceso de Liberación';

if (!$id_student || !$fk_process_catalog) {
    echo json_encode(['status' => 'error', 'message' => 'Faltan parámetros']);
    exit;
}

$emailModel = new EmailModel();

// Datos estudiante
$studentData = $emailModel->getDataStudent($id_student);
if (empty($studentData)) {
    echo json_encode(['status' => 'error', 'message' => 'No se encontraron datos del estudiante']);
    exit;
}
$student          = $studentData[0];
$nombreEstudiante = $student['full_name'];
$correoEstudiante = $student['email'];

// Traer pasos del proceso con responsables
$stages = $emailModel->getProcessEmails($fk_process_catalog);

$asunto       = "Registro en el Proceso de Liberación – Sistema de No Adeudo Académico";
$currentTime  = date("Y-m-d H:i:s");
$enlaceSistema = getenv('APP_URL') ?: 'http://52.14.176.208/Inaoe_establecimientos';

$responses = [];

// Obtener el flujo actual del estudiante
$currentFlow = $emailModel->getCurrentFlow($id_student, $fk_process_catalog);

// Verificar que todos los responsables del flujo actual hayan liberado
if (!$emailModel->isCurrentFlowCompleted($id_student, $fk_process_catalog, $currentFlow)) {
    echo json_encode([
        'status' => 'info',
        'data'   => ["Aún no se han liberado todos los encargados del flujo actual, no se envía correo."]
    ]);
    exit;
}

// Buscar el siguiente flujo
$nextFlow = null;
foreach ($stages as $stage) {
    $flow = $stage["execution_flow"];
    if ($flow > $currentFlow) {
        if ($nextFlow === null) $nextFlow = $flow;
        if ($flow === $nextFlow) {
            $correoDestino = $stage["email"];

            $mensajeCorreo  = "Estimado(a) Encargado(a) de área,\n\n";
            $mensajeCorreo .= "Se ha registrado un(a) estudiante en el Proceso de Liberación del Sistema de No Adeudo Académico.\n\n";
            $mensajeCorreo .= "Datos del registro:\n";
            $mensajeCorreo .= "Nombre de la persona estudiante: $nombreEstudiante\n";
            $mensajeCorreo .= "Correo electrónico: $correoEstudiante\n";
            $mensajeCorreo .= "Fecha de aviso: $currentTime\n\n";
            $mensajeCorreo .= "Importante: Cuentas con un periodo máximo de 5 días a partir de este aviso para realizar la liberación correspondiente.\n\n";
            $mensajeCorreo .= "Puedes acceder al sistema en el siguiente enlace:\n";
            $mensajeCorreo .= "$enlaceSistema\n\n";
            $mensajeCorreo .= "Atentamente,\n";
            $mensajeCorreo .= getenv('SMTP_FROM_NAME') ?: 'Sistema INAOE' . "\n";
            $mensajeCorreo .= "Dirección de Formación Académica – INAOE";

            if (enviarCorreo($correoDestino, $asunto, $mensajeCorreo)) {
                $responses[] = "Correo enviado a $correoDestino (flujo $flow)";
            } else {
                $responses[] = "Error al enviar a $correoDestino (flujo $flow)";
            }
        }
    }
}

if (empty($responses)) {
    $responses[] = "No hay siguientes flujos pendientes para este estudiante";
}

echo json_encode(['status' => 'success', 'data' => $responses]);
?>