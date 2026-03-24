<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';

function auth_send_email($to, $subject, $bodyHtml, $bodyText = '') {
    // Alternativa: usar mailto de Windows temporalmente
    $mail = new PHPMailer(false); // No usar excepciones para probar

    try {
        // Configuración para servidor local o servicio alternativo
        $smtpHost = $_ENV['SMTP_HOST'] ?? 'localhost';
        $smtpPort = intval($_ENV['SMTP_PORT'] ?? 25);
        $smtpUser = $_ENV['SMTP_USER'] ?? '';
        $smtpPass = $_ENV['SMTP_PASS'] ?? '';
        $from = $_ENV['SMTP_FROM'] ?? 'no-reply@inaoep.mx';
        $fromName = $_ENV['SMTP_FROM_NAME'] ?? 'Sistema INAOE Espacios';

        // Intentar sin SSL primero
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->Port = 587;
        $mail->SMTPAuth = false;
        $mail->SMTPSecure = false;
        $mail->SMTPAutoTLS = false;

        // Si no tiene SSL, usar mail() de PHP como fallback
        if (!extension_loaded('openssl')) {
            error_log("OpenSSL no disponible, usando método alternativo para: $to");

            $headers = "MIME-Version: 1.0" . "\r\n";
            $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
            $headers .= "From: $fromName <$from>" . "\r\n";

            if (mail($to, $subject, $bodyHtml, $headers)) {
                error_log("Correo enviado via mail() PHP a: $to");
                return ['success' => true, 'method' => 'php_mail'];
            } else {
                error_log("Falló envío via mail() PHP a: $to");
                return ['success' => false, 'message' => 'No se pudo enviar correo (sin OpenSSL)'];
            }
        }

        $mail->CharSet = 'UTF-8';
        $mail->setFrom($from, $fromName);
        $mail->addAddress($to);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $bodyHtml;
        $mail->AltBody = $bodyText ?: strip_tags($bodyHtml);

        $mail->send();
        error_log("Correo enviado exitosamente a: $to");
        return ['success' => true];

    } catch (Exception $e) {
        error_log("Error al enviar correo: " . $e->getMessage());

        // Fallback a mail() PHP básico
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $headers .= "From: Sistema INAOE <no-reply@inaoep.mx>" . "\r\n";

        if (mail($to, $subject, $bodyHtml, $headers)) {
            error_log("Correo enviado via fallback mail() a: $to");
            return ['success' => true, 'method' => 'php_mail_fallback'];
        }

        return ['success' => false, 'message' => $e->getMessage()];
    }
}
?>