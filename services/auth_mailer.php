<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';

function auth_send_email($to, $subject, $bodyHtml, $bodyText = '') {
    if (empty($_ENV['SMTP_PASS'])) {
        error_log('SMTP_PASS no está configurada en .env; no se puede enviar correo.');
        return ['success' => false, 'message' => 'Configuración SMTP incompleta.'];
    }

    $mail = new PHPMailer(true);
    try {
        // Configuración exactamente igual que en el diagnóstico que funciona
        $mail->isSMTP();
        $mail->SMTPDebug  = 0;
        $mail->Timeout    = 10;

        $mail->Host = 'smtp.gmail.com';
        $mail->Port = 587;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->SMTPAuth = true;
        $mail->Username = $_ENV['SMTP_USER'] ?? 'angelchame6@gmail.com';
        $mail->Password = $_ENV['SMTP_PASS'];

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
