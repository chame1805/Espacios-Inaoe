<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';

function auth_send_email($to, $subject, $bodyHtml, $bodyText = '') {
    $mail = new PHPMailer(true);
    try {
        // Configuración exactamente igual que en el diagnóstico que funciona
        $mail->isSMTP();

        // Deshabilitar debug para envío real
        $mail->SMTPDebug = 0;

        $mail->Host = 'smtp.gmail.com';
        $mail->Port = 587;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->SMTPAuth = true;
        $mail->Username = $_ENV['SMTP_USER'] ?? 'angelchame6@gmail.com';
        $mail->Password = $_ENV['SMTP_PASS'] ?? 'mtpxfnciyeljyffi';

        // Configuración adicional para resolver problemas SSL en Windows
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );

        $mail->CharSet = 'UTF-8';
        $from = $_ENV['SMTP_FROM'] ?? $_ENV['SMTP_USER'] ?? 'angelchame6@gmail.com';
        $fromName = $_ENV['SMTP_FROM_NAME'] ?? 'Sistema INAOE Espacios';

        $mail->setFrom($from, $fromName);
        $mail->addAddress($to);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $bodyHtml;
        $mail->AltBody = $bodyText ?: strip_tags($bodyHtml);

        error_log("Intentando enviar correo a: $to, asunto: $subject, FROM: $from");
        $mail->send();
        error_log("Correo enviado exitosamente a: $to");

        return ['success' => true];
    } catch (Exception $e) {
        error_log("Error al enviar correo: " . $e->getMessage());
        return ['success' => false, 'message' => $e->getMessage()];
    }
}
