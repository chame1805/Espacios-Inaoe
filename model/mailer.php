<?php
use PHPMailer\PHPMailer\PHPMailer; // clase principal para armar y enviar el correo
use PHPMailer\PHPMailer\Exception; // excepción específica de PHPMailer para el try/catch

require_once __DIR__ . '/../vendor/autoload.php'; // carga PHPMailer vía autoload de Composer

// Envía un correo por SMTP usando las credenciales del .env. Función base que usan todas las demás de este archivo.
function auth_send_email($to, $subject, $bodyHtml, $bodyText = '') {
    if (empty($_ENV['SMTP_PASS']) || empty($_ENV['SMTP_USER'])) { // faltan credenciales SMTP configuradas
        error_log('SMTP_USER/SMTP_PASS no están configuradas en .env; no se puede enviar correo.'); // log del servidor
        return ['success' => false, 'message' => 'Configuración SMTP incompleta.']; // aborta sin intentar enviar
    }

    $mail = new PHPMailer(true); // true = lanzar excepciones en errores, para poder capturarlas abajo
    try {
        $mail->isSMTP(); // usar protocolo SMTP en vez de mail() nativo de PHP
        $mail->SMTPDebug  = 0; // sin salida de debug del protocolo SMTP
        $mail->Timeout    = 10; // máximo 10 segundos esperando al servidor SMTP

        $mail->Host = $_ENV['SMTP_HOST'] ?? 'smtp.gmail.com'; // servidor SMTP, con default a Gmail
        $mail->Port = (int) ($_ENV['SMTP_PORT'] ?? 587); // puerto SMTP, forzado a entero
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS; // cifra la conexión con STARTTLS
        $mail->SMTPAuth = true; // el servidor SMTP requiere autenticación
        $mail->Username = $_ENV['SMTP_USER']; // usuario/correo para autenticar
        $mail->Password = $_ENV['SMTP_PASS']; // contraseña o app-password para autenticar

        $mail->CharSet = 'UTF-8'; // codificación del cuerpo del correo (acentos, ñ, etc.)
        $from = $_ENV['SMTP_FROM'] ?? $_ENV['SMTP_USER']; // remitente visible, con fallback al usuario SMTP
        $fromName = $_ENV['SMTP_FROM_NAME'] ?? 'Sistema INAOE Espacios'; // nombre visible del remitente

        $mail->setFrom($from, $fromName); // configura remitente (correo + nombre)
        $mail->addAddress($to); // agrega destinatario
        $mail->isHTML(true); // el cuerpo del correo es HTML
        $mail->Subject = $subject; // asunto del correo
        $mail->Body = $bodyHtml; // cuerpo en HTML
        $mail->AltBody = $bodyText ?: strip_tags($bodyHtml); // versión texto plano, o el HTML sin etiquetas si no se dio una

        error_log("Intentando enviar correo a: $to, asunto: $subject, FROM: $from"); // log antes de enviar
        $mail->send(); // envía el correo por SMTP; lanza Exception si falla
        error_log("Correo enviado exitosamente a: $to"); // log de éxito

        return ['success' => true]; // resultado exitoso para el llamador
    } catch (Exception $e) { // PHPMailer lanzó una excepción (SMTP caído, credenciales malas, etc.)
        error_log("Error al enviar correo: " . $e->getMessage()); // log del error real
        return ['success' => false, 'message' => $e->getMessage()]; // resultado de error para el llamador
    }
}

// Arma la URL de activación de cuenta que se manda por correo (apunta al controller de login, action=4).
function auth_build_activation_url($token) {
    return app_base_url() . '/controller/signin/controller_login.php?action=4&token=' . urlencode($token); // URL absoluta con el token
}

// Arma la URL de restablecimiento de contraseña que se manda por correo (apunta a index.php).
function auth_build_reset_url($token) {
    return app_base_url() . '/index.php?reset_token=' . urlencode($token); // URL absoluta con el token
}

// Arma la URL de confirmación de cambio de correo (apunta al controller de usuarios, action=confirm_email).
function auth_build_email_change_url($token) {
    return app_base_url() . '/controller/usuarios/controller_usuarios.php?action=confirm_email&token=' . urlencode($token); // URL absoluta con el token
}

// Envía el correo de activación de cuenta a un usuario recién registrado.
function auth_send_activation_email($correo, $nombreCompleto, $token) {
    $url     = auth_build_activation_url($token); // URL de activación con el token
    $nombre  = htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8'); // nombre escapado para insertarlo en HTML
    $urlSafe = htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); // URL escapada para insertarla en el atributo href
    $subject = 'Activa tu cuenta — Sistema INAOE'; // asunto del correo
    // Plantilla HTML del correo de activación (branding INAOE, botón con la URL de activación).
    $html = '
    <div style="font-family:Arial,sans-serif;max-width:520px;margin:0 auto;border:1px solid #e0e0e0;border-radius:10px;overflow:hidden;">
        <div style="background:#691C32;padding:24px;text-align:center;">
            <h2 style="color:#fff;margin:0;font-size:20px;">Sistema INAOE — Espacios</h2>
        </div>
        <div style="padding:28px 32px;">
            <p style="font-size:15px;color:#333;margin-bottom:6px;">Hola, <strong>' . $nombre . '</strong></p>
            <p style="font-size:15px;color:#333;">Tu cuenta ha sido creada en el sistema de administración de espacios del INAOE. Para comenzar a usarla debes activarla.</p>
            <div style="background:#f8f9fa;border-left:4px solid #691C32;border-radius:6px;padding:16px 20px;margin:24px 0;text-align:center;">
                <p style="margin:0 0 14px;font-size:13px;color:#555;">Haz clic en el botón para activar tu cuenta</p>
                <a href="' . $urlSafe . '" style="display:inline-block;background:#691C32;color:#fff;text-decoration:none;
                   padding:12px 36px;border-radius:6px;font-size:15px;font-weight:700;letter-spacing:.03em;">
                    Activar mi cuenta
                </a>
            </div>
            <div style="background:#fff3cd;border-radius:6px;padding:14px 18px;margin:16px 0;">
                <p style="margin:0;font-size:13px;color:#856404;">
                    <strong>&#9888; Importante:</strong> Este enlace vence en <strong>24 horas</strong>.
                    Si no solicitaste esta cuenta, ignora este mensaje.
                </p>
            </div>
            <p style="font-size:13px;color:#999;margin-top:24px;">Este es un mensaje automático, por favor no respondas a este correo.</p>
        </div>
        <div style="background:#f0f0f0;padding:14px;text-align:center;">
            <p style="margin:0;font-size:12px;color:#888;">INAOE — Instituto Nacional de Astrofísica, Óptica y Electrónica</p>
        </div>
    </div>';
    return auth_send_email($correo, $subject, $html); // delega el envío real a la función base
}

// Envía el correo de confirmación cuando un alumno crea una solicitud (nueva asignación, renovación o cancelación).
function auth_send_solicitud_recibida_email(array $emailData) {
    if (empty($emailData['correo'])) { // sin correo no hay a quién enviar
        return ['success' => false, 'message' => 'Correo no proporcionado.'];
    }

    // Traduce el código interno del tipo de solicitud a una etiqueta legible; si no hay match, usa el código tal cual.
    $tipoLabel = [
        'nueva_asignacion' => 'Nueva asignación de espacio',
        'renovacion'       => 'Renovación de espacio',
        'cancelacion'      => 'Cancelación de espacio',
    ][$emailData['tipo']] ?? $emailData['tipo'];

    $partes = []; // fragmentos de texto para armar el nombre del espacio solicitado
    if (!empty($emailData['edificio'])) $partes[] = htmlspecialchars($emailData['edificio'], ENT_QUOTES, 'UTF-8'); // agrega edificio si viene
    if (!empty($emailData['oficina']))  $partes[] = htmlspecialchars($emailData['oficina'],  ENT_QUOTES, 'UTF-8'); // agrega oficina si viene
    if (!empty($emailData['espacio']))  $partes[] = htmlspecialchars($emailData['espacio'],  ENT_QUOTES, 'UTF-8') // agrega espacio + código si viene
                                                  . ' (' . htmlspecialchars($emailData['codigo'], ENT_QUOTES, 'UTF-8') . ')';
    $espNombre = $partes ? implode(' / ', $partes) : 'Por asignar'; // une los fragmentos, o texto por defecto si no hay ninguno

    // Plantilla HTML del correo de "solicitud recibida" (muestra el espacio pedido y el estado pendiente).
    $html = '
    <div style="font-family:Arial,sans-serif;max-width:520px;margin:0 auto;border:1px solid #e0e0e0;border-radius:10px;overflow:hidden;">
        <div style="background:#691C32;padding:24px;text-align:center;">
            <h2 style="color:#fff;margin:0;font-size:20px;">Sistema INAOE — Espacios</h2>
        </div>
        <div style="padding:28px 32px;">
            <p style="font-size:15px;color:#333;">Hola, <strong>' . htmlspecialchars($emailData['nombre'], ENT_QUOTES, 'UTF-8') . '</strong></p>
            <p style="font-size:15px;color:#333;">Tu solicitud de <strong>' . htmlspecialchars($tipoLabel, ENT_QUOTES, 'UTF-8') . '</strong> ha sido recibida correctamente.</p>
            <div style="background:#f8f9fa;border-left:4px solid #691C32;border-radius:6px;padding:16px 20px;margin:20px 0;">
                <p style="margin:0 0 6px;font-size:13px;color:#888;">Espacio solicitado</p>
                <p style="margin:0;font-size:16px;font-weight:bold;color:#333;">' . $espNombre . '</p>
            </div>
            <div style="background:#fff3cd;border-radius:6px;padding:14px 18px;margin:16px 0;">
                <p style="margin:0;font-size:14px;color:#856404;">
                    <strong>Estado:</strong> Tu solicitud queda <strong>en espera de confirmación</strong> por parte del administrador.<br>
                    Recibirás otro correo cuando sea aprobada o rechazada.
                </p>
            </div>
            <p style="font-size:13px;color:#999;margin-top:24px;">Este es un mensaje automático, no respondas a este correo.</p>
        </div>
        <div style="background:#f0f0f0;padding:14px;text-align:center;">
            <p style="margin:0;font-size:12px;color:#888;">INAOE — Instituto Nacional de Astrofísica, Óptica y Electrónica</p>
        </div>
    </div>';

    return auth_send_email( // delega el envío real a la función base
        $emailData['correo'], // destinatario
        'Solicitud recibida — ' . $tipoLabel . ' | INAOE', // asunto dinámico según el tipo
        $html // cuerpo HTML armado arriba
    );
}

// Envía el correo de aviso un día antes de que venza el periodo de un espacio asignado (recordatorio de renovación).
function auth_send_aviso_renovacion_email(array $aviso) {
    if (empty($aviso['correo_institucional'])) { // sin correo no hay a quién avisar
        return ['success' => false, 'message' => 'Correo no proporcionado.'];
    }

    $nombre   = htmlspecialchars($aviso['nombre_completo'], ENT_QUOTES, 'UTF-8'); // nombre del alumno, escapado
    $periodo  = htmlspecialchars($aviso['nombre_periodo'],  ENT_QUOTES, 'UTF-8'); // nombre del periodo, escapado
    $fechaFin = date('d/m/Y', strtotime($aviso['fecha_fin'])); // fecha de fin formateada a dd/mm/aaaa

    $partes = []; // fragmentos de texto para armar el nombre del espacio asignado
    if (!empty($aviso['nombre_edificio'])) $partes[] = htmlspecialchars($aviso['nombre_edificio'], ENT_QUOTES, 'UTF-8'); // edificio
    if (!empty($aviso['nombre_oficina']))  $partes[] = htmlspecialchars($aviso['nombre_oficina'],  ENT_QUOTES, 'UTF-8'); // oficina
    if (!empty($aviso['nombre_espacio']))  $partes[] = htmlspecialchars($aviso['nombre_espacio'],  ENT_QUOTES, 'UTF-8') // espacio + código
                                                     . ' (' . htmlspecialchars($aviso['codigo_espacio'], ENT_QUOTES, 'UTF-8') . ')';
    $espNombre = $partes ? implode(' / ', $partes) : '—'; // une los fragmentos, o guion si no hay ninguno

    // Plantilla HTML del correo de aviso de vencimiento (recuerda renovar antes de que termine el periodo).
    $html = '
    <div style="font-family:Arial,sans-serif;max-width:520px;margin:0 auto;border:1px solid #e0e0e0;border-radius:10px;overflow:hidden;">
        <div style="background:#691C32;padding:24px;text-align:center;">
            <h2 style="color:#fff;margin:0;font-size:20px;">Sistema INAOE — Espacios</h2>
        </div>
        <div style="padding:28px 32px;">
            <p style="font-size:15px;color:#333;">Hola, <strong>' . $nombre . '</strong></p>
            <p style="font-size:15px;color:#333;">El periodo <strong>' . $periodo . '</strong> termina mañana (<strong>' . $fechaFin . '</strong>).</p>
            <div style="background:#f8f9fa;border-left:4px solid #691C32;border-radius:6px;padding:16px 20px;margin:20px 0;">
                <p style="margin:0 0 6px;font-size:13px;color:#888;">Tu espacio asignado</p>
                <p style="margin:0;font-size:16px;font-weight:bold;color:#333;">' . $espNombre . '</p>
            </div>
            <div style="background:#fff3cd;border-radius:6px;padding:14px 18px;margin:16px 0;">
                <p style="margin:0;font-size:14px;color:#856404;">
                    Si deseas conservar este espacio el próximo periodo, inicia sesión y envía una solicitud de <strong>Renovación</strong> antes de que termine el periodo.<br><br>
                    Si no renuevas, el espacio quedará disponible para otros alumnos.
                </p>
            </div>
            <p style="font-size:13px;color:#999;margin-top:24px;">Este es un mensaje automático, no respondas a este correo.</p>
        </div>
        <div style="background:#f0f0f0;padding:14px;text-align:center;">
            <p style="margin:0;font-size:12px;color:#888;">INAOE — Instituto Nacional de Astrofísica, Óptica y Electrónica</p>
        </div>
    </div>';

    return auth_send_email( // delega el envío real a la función base
        $aviso['correo_institucional'], // destinatario
        'Aviso: el periodo ' . $aviso['nombre_periodo'] . ' termina mañana — INAOE', // asunto con el nombre del periodo
        $html // cuerpo HTML armado arriba
    );
}

// Envía el correo de recuperación de contraseña con el enlace para restablecerla.
function auth_send_reset_email($correo, $nombreCompleto, $token) {
    $url     = auth_build_reset_url($token); // URL de reset con el token
    $nombre  = htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8'); // nombre escapado para el HTML
    $urlSafe = htmlspecialchars($url, ENT_QUOTES, 'UTF-8'); // URL escapada para el atributo href
    $subject = 'Recuperación de contraseña — Sistema INAOE'; // asunto del correo
    // Plantilla HTML del correo de recuperación de contraseña (botón con la URL de reset, expira en 60 min).
    $html = '
    <div style="font-family:Arial,sans-serif;max-width:520px;margin:0 auto;border:1px solid #e0e0e0;border-radius:10px;overflow:hidden;">
        <div style="background:#1a1a2e;padding:24px;text-align:center;">
            <h2 style="color:#fff;margin:0;font-size:20px;">Sistema INAOE — Espacios</h2>
        </div>
        <div style="padding:28px 32px;">
            <p style="font-size:15px;color:#333;margin-bottom:6px;">Hola, <strong>' . $nombre . '</strong></p>
            <p style="font-size:15px;color:#333;">Recibimos una solicitud para restablecer la contraseña de tu cuenta.</p>
            <div style="background:#f8f9fa;border-left:4px solid #1a1a2e;border-radius:6px;padding:16px 20px;margin:24px 0;text-align:center;">
                <p style="margin:0 0 14px;font-size:13px;color:#555;">Haz clic en el botón para crear una nueva contraseña</p>
                <a href="' . $urlSafe . '" style="display:inline-block;background:#1a1a2e;color:#fff;text-decoration:none;
                   padding:12px 36px;border-radius:6px;font-size:15px;font-weight:700;letter-spacing:.03em;">
                    Restablecer contraseña
                </a>
            </div>
            <div style="background:#f8d7da;border-radius:6px;padding:14px 18px;margin:16px 0;">
                <p style="margin:0;font-size:13px;color:#721c24;">
                    <strong>&#9888; Importante:</strong> Este enlace vence en <strong>60 minutos</strong>.
                    Si no solicitaste este cambio, ignora este mensaje — tu contraseña no será modificada.
                </p>
            </div>
            <p style="font-size:13px;color:#999;margin-top:24px;">Este es un mensaje automático, por favor no respondas a este correo.</p>
        </div>
        <div style="background:#f0f0f0;padding:14px;text-align:center;">
            <p style="margin:0;font-size:12px;color:#888;">INAOE — Instituto Nacional de Astrofísica, Óptica y Electrónica</p>
        </div>
    </div>';
    return auth_send_email($correo, $subject, $html); // delega el envío real a la función base
}

// Envía el correo de "espacio asignado" cuando el admin asigna un espacio directamente a un alumno (sin pasar por solicitud).
function auth_send_espacio_asignado_email($correo, $nombreCompleto, $nombreEspacio, $codigoEspacio, $fechaInicio, $fechaFin) {
    $nombre   = htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8'); // nombre del alumno, escapado
    $espacio  = htmlspecialchars($nombreEspacio . ' (' . $codigoEspacio . ')', ENT_QUOTES, 'UTF-8'); // espacio + código, escapado
    $inicio   = htmlspecialchars($fechaInicio ?? '', ENT_QUOTES, 'UTF-8'); // fecha de inicio, escapada
    $fin      = htmlspecialchars($fechaFin ?? '', ENT_QUOTES, 'UTF-8'); // fecha de fin, escapada
    // Plantilla HTML del correo de espacio asignado directamente por el admin.
    $html = "<p>Hola $nombre,</p>"
          . "<p>Se te ha asignado un espacio de trabajo en el sistema INAOE.</p>"
          . "<table style='border-collapse:collapse'>"
          . "<tr><td style='padding:4px 12px 4px 0'><strong>Espacio:</strong></td><td>$espacio</td></tr>"
          . "<tr><td style='padding:4px 12px 4px 0'><strong>Fecha inicio:</strong></td><td>$inicio</td></tr>"
          . "<tr><td style='padding:4px 12px 4px 0'><strong>Fecha fin:</strong></td><td>$fin</td></tr>"
          . "</table>"
          . "<p>Si tienes alguna duda, comunícate con la administración.</p>";
    return auth_send_email($correo, 'Espacio asignado - Sistema INAOE', $html); // delega el envío real a la función base
}

// Envía el correo de resultado de una solicitud (aprobada o rechazada), con los datos del espacio y comentarios del admin si los hay.
function auth_send_solicitud_resultado_email($correo, $nombreCompleto, $aprobado, $nombreEspacio, $codigoEspacio, $fechaInicio, $fechaFin, $comentarios) {
    $nombre  = htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8'); // nombre del alumno, escapado
    $espacio = $nombreEspacio // espacio + código, escapado; guion si no hay espacio (caso rechazo sin espacio ligado)
        ? htmlspecialchars($nombreEspacio . ' (' . $codigoEspacio . ')', ENT_QUOTES, 'UTF-8')
        : '—';

    if ($aprobado) { // arma el correo de aprobación con los datos de la asignación
        $subject = 'Solicitud aprobada - Sistema INAOE';
        $html = "<p>Hola $nombre,</p>"
              . "<p>Tu solicitud de espacio ha sido <strong>aprobada</strong>.</p>"
              . "<table style='border-collapse:collapse'>"
              . "<tr><td style='padding:4px 12px 4px 0'><strong>Espacio:</strong></td><td>$espacio</td></tr>"
              . "<tr><td style='padding:4px 12px 4px 0'><strong>Fecha inicio:</strong></td><td>" . htmlspecialchars($fechaInicio ?? '', ENT_QUOTES, 'UTF-8') . "</td></tr>"
              . "<tr><td style='padding:4px 12px 4px 0'><strong>Fecha fin:</strong></td><td>" . htmlspecialchars($fechaFin ?? '', ENT_QUOTES, 'UTF-8') . "</td></tr>"
              . "</table>"
              . ($comentarios ? "<p><strong>Comentarios:</strong> " . htmlspecialchars($comentarios, ENT_QUOTES, 'UTF-8') . "</p>" : '')
              . "<p>Puedes iniciar sesión para consultar los detalles de tu asignación.</p>";
    } else { // arma el correo de rechazo con el motivo si lo hay
        $subject = 'Solicitud rechazada - Sistema INAOE';
        $html = "<p>Hola $nombre,</p>"
              . "<p>Lamentamos informarte que tu solicitud de espacio ha sido <strong>rechazada</strong>.</p>"
              . ($espacio !== '—' ? "<p><strong>Espacio solicitado:</strong> $espacio</p>" : '')
              . ($comentarios ? "<p><strong>Motivo:</strong> " . htmlspecialchars($comentarios, ENT_QUOTES, 'UTF-8') . "</p>" : '')
              . "<p>Si tienes dudas, comunícate con la administración.</p>";
    }
    return auth_send_email($correo, $subject, $html); // delega el envío real a la función base
}

// Envía al correo NUEVO el enlace para confirmar un cambio de correo institucional solicitado por el usuario.
function auth_send_confirmacion_correo_email($correoNuevo, $nombreCompleto, $token) {
    $nombre  = htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8'); // nombre del usuario, escapado
    $urlSafe = htmlspecialchars(auth_build_email_change_url($token), ENT_QUOTES, 'UTF-8'); // URL de confirmación, escapada para el href
    // Plantilla HTML del correo de confirmación de nuevo correo.
    $html = '<p>Hola ' . $nombre . ',</p>'
          . '<p>Se solicitó cambiar el correo de tu cuenta en el Sistema INAOE a esta dirección.</p>'
          . '<p>Para confirmar, haz clic en el siguiente enlace:</p>'
          . '<p><a href="' . $urlSafe . '">Confirmar nuevo correo</a></p>'
          . '<p>El enlace vence en 24 horas. Si no solicitaste este cambio, ignora este mensaje.</p>';
    return auth_send_email($correoNuevo, 'Confirma tu nuevo correo - Sistema INAOE', $html); // delega el envío real a la función base
}

// Envía al correo ANTERIOR un aviso de seguridad de que se solicitó cambiar el correo de la cuenta.
function auth_send_aviso_cambio_correo_email($correoActual, $nombreCompleto, $correoNuevo) {
    $nombre = htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8'); // nombre del usuario, escapado
    $nuevo  = htmlspecialchars($correoNuevo, ENT_QUOTES, 'UTF-8'); // correo destino solicitado, escapado
    // Plantilla HTML del aviso de seguridad al correo anterior.
    $html = '<p>Hola ' . $nombre . ',</p>'
          . '<p>Se solicitó cambiar el correo de tu cuenta a <strong>' . $nuevo . '</strong>.</p>'
          . '<p>El cambio se aplicará solo si se confirma desde el nuevo correo.</p>'
          . '<p>Si no fuiste tú, comunícate con el administrador del sistema de inmediato.</p>';
    return auth_send_email($correoActual, 'Aviso de seguridad: cambio de correo solicitado - INAOE', $html); // delega el envío real a la función base
}
