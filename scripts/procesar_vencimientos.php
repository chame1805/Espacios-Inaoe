<?php
/**
 * Script de procesamiento de vencimientos de asignaciones
 *
 * Se ejecuta diariamente via cron. Hace dos cosas:
 *   1. Envía correo de aviso a alumnos cuya asignación vence en 30 días (una sola vez).
 *   2. Marca como 'completado' las asignaciones ya vencidas y libera el espacio en BD.
 *
 * Cron job: 0 7 * * * /opt/homebrew/bin/php /ruta/scripts/procesar_vencimientos.php
 */

date_default_timezone_set('America/Mexico_City');

$root = dirname(__DIR__);

// Cargar .env manualmente (el script corre por CLI, no por web)
$envFile = $root . '/.env';
if (file_exists($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
        [$key, $value] = explode('=', $line, 2);
        $_ENV[trim($key)] = trim($value);
        putenv(trim($key) . '=' . trim($value));
    }
}

require_once $root . '/model/db_connection.php';

// PHPMailer
require_once $root . '/services/PHPMailer/src/Exception.php';
require_once $root . '/services/PHPMailer/src/PHPMailer.php';
require_once $root . '/services/PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// ─────────────────────────────────────────────────────────────
// Helpers
// ─────────────────────────────────────────────────────────────

function log_msg(string $msg): void
{
    $ts = date('Y-m-d H:i:s');
    echo "[$ts] $msg\n";
}

function enviar_correo(string $destino, string $asunto, string $cuerpoHtml): bool
{
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->CharSet    = 'UTF-8';
        $mail->Host       = getenv('SMTP_HOST') ?: 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = getenv('SMTP_USER') ?: '';
        $mail->Password   = getenv('SMTP_PASS') ?: '';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = intval(getenv('SMTP_PORT') ?: 587);
        $mail->setFrom(
            getenv('SMTP_FROM')      ?: getenv('SMTP_USER'),
            getenv('SMTP_FROM_NAME') ?: 'Sistema INAOE'
        );
        $mail->addAddress($destino);
        $mail->isHTML(true);
        $mail->Subject = $asunto;
        $mail->Body    = $cuerpoHtml;
        $mail->AltBody = strip_tags($cuerpoHtml);
        $mail->send();
        return true;
    } catch (Exception $e) {
        log_msg("ERROR PHPMailer: " . $e->getMessage());
        return false;
    }
}

function plantilla_aviso(string $nombre, string $espacio, string $edificio, string $fechaFin, int $diasRestantes): string
{
    $baseUrl = getenv('APP_BASE_URL') ?: 'http://localhost:8000';
    $color   = $diasRestantes <= 7 ? '#c0392b' : '#e67e22';
    return "
    <div style='font-family:Arial,sans-serif;max-width:600px;margin:0 auto;'>
      <div style='background:#691C32;padding:20px 24px;border-radius:8px 8px 0 0;'>
        <h2 style='color:#fff;margin:0;font-size:18px;'>⚠️ Aviso de vencimiento de espacio</h2>
        <p style='color:rgba(255,255,255,.8);margin:4px 0 0;font-size:13px;'>Sistema de Espacios – INAOE</p>
      </div>
      <div style='background:#fff;padding:24px;border:1px solid #e0e0e0;border-top:none;border-radius:0 0 8px 8px;'>
        <p>Estimado(a) <strong>$nombre</strong>,</p>
        <p>Te informamos que tu asignación del espacio <strong>$espacio</strong> en el edificio <strong>$edificio</strong>
           vencerá el <strong style='color:$color;'>$fechaFin</strong>
           (<strong style='color:$color;'>$diasRestantes días restantes</strong>).</p>
        <p>Si deseas continuar usando el espacio, deberás solicitar una <strong>renovación</strong> antes de esa fecha.</p>
        <div style='margin:24px 0;'>
          <a href='$baseUrl' style='background:#691C32;color:#fff;padding:10px 22px;border-radius:5px;
             text-decoration:none;font-weight:bold;'>Ingresar al sistema</a>
        </div>
        <p style='font-size:12px;color:#888;'>Si ya tramitaste tu renovación, puedes ignorar este mensaje.</p>
        <hr style='border:none;border-top:1px solid #eee;margin:20px 0;'>
        <p style='font-size:12px;color:#aaa;'>Dirección de Formación Académica – INAOE</p>
      </div>
    </div>";
}

function plantilla_vencida(string $nombre, string $espacio, string $edificio, string $fechaFin): string
{
    $baseUrl = getenv('APP_BASE_URL') ?: 'http://localhost:8000';
    return "
    <div style='font-family:Arial,sans-serif;max-width:600px;margin:0 auto;'>
      <div style='background:#333;padding:20px 24px;border-radius:8px 8px 0 0;'>
        <h2 style='color:#fff;margin:0;font-size:18px;'>Asignación de espacio finalizada</h2>
        <p style='color:rgba(255,255,255,.7);margin:4px 0 0;font-size:13px;'>Sistema de Espacios – INAOE</p>
      </div>
      <div style='background:#fff;padding:24px;border:1px solid #e0e0e0;border-top:none;border-radius:0 0 8px 8px;'>
        <p>Estimado(a) <strong>$nombre</strong>,</p>
        <p>Tu asignación del espacio <strong>$espacio</strong> en el edificio <strong>$edificio</strong>
           venció el <strong>$fechaFin</strong> y ha sido <strong>marcada como completada</strong>.</p>
        <p>El espacio ha quedado disponible. Si necesitas volver a utilizarlo, deberás realizar una nueva solicitud.</p>
        <div style='margin:24px 0;'>
          <a href='$baseUrl' style='background:#003876;color:#fff;padding:10px 22px;border-radius:5px;
             text-decoration:none;font-weight:bold;'>Solicitar nuevo espacio</a>
        </div>
        <hr style='border:none;border-top:1px solid #eee;margin:20px 0;'>
        <p style='font-size:12px;color:#aaa;'>Dirección de Formación Académica – INAOE</p>
      </div>
    </div>";
}

// ─────────────────────────────────────────────────────────────
// Conexión
// ─────────────────────────────────────────────────────────────

// Verificar que el .env cargó correctamente antes de conectar
if (empty($_ENV['DB_USER'])) {
    log_msg("ERROR: No se cargó el .env correctamente (DB_USER vacío). Abortando.");
    exit(1);
}

$con = new DBconnection();

try {
    // Suprimir el PHP Warning de pg_connect (lo capturamos vía excepción)
    set_error_handler(fn() => true);
    $con->openDB();
    restore_error_handler();
} catch (\RuntimeException $e) {
    restore_error_handler();
    log_msg("ERROR: No se pudo conectar a la base de datos: " . $e->getMessage());
    log_msg("Verifique que PostgreSQL esté corriendo y que DB_USER/DB_PASS en .env sean correctos.");
    exit(1);
}

log_msg("Conexión a BD establecida.");

$procesados  = 0;
$notificados = 0;
$errores     = 0;

// ─────────────────────────────────────────────────────────────
// PASO 1 — Avisos de vencimiento próximo (30 días o menos)
// ─────────────────────────────────────────────────────────────

log_msg("--- PASO 1: Avisos de vencimiento próximo ---");

$resAviso = $con->query(
    "SELECT a.id_asignacion,
            a.fecha_fin,
            (a.fecha_fin - CURRENT_DATE) AS dias_restantes,
            u.nombre_completo,
            u.correo_institucional,
            e.nombre_espacio,
            ed.nombre_edificio
     FROM   asignaciones_espacios a
     INNER JOIN usuarios  u  ON a.id_usuario = u.id_usuario
     INNER JOIN espacios  e  ON a.id_espacio  = e.id_espacio
     INNER JOIN edificios ed ON e.id_edificio = ed.id_edificio
     WHERE  a.estado_asignacion = 'aprobado'
       AND  a.fecha_fin >= CURRENT_DATE
       AND  (a.fecha_fin - CURRENT_DATE) <= 30
       AND  a.aviso_vencimiento_enviado = FALSE"
);

while ($row = pg_fetch_assoc($resAviso)) {
    $id           = intval($row['id_asignacion']);
    $dias         = intval($row['dias_restantes']);
    $fechaFin     = $row['fecha_fin'];
    $nombre       = $row['nombre_completo'];
    $correo       = $row['correo_institucional'];
    $espacio      = $row['nombre_espacio'];
    $edificio     = $row['nombre_edificio'];

    $asunto  = "⚠️ Tu espacio vence en $dias días – INAOE";
    $cuerpo  = plantilla_aviso($nombre, $espacio, $edificio, $fechaFin, $dias);

    if (enviar_correo($correo, $asunto, $cuerpo)) {
        // Marcar aviso como enviado
        $con->queryParams(
            "UPDATE asignaciones_espacios SET aviso_vencimiento_enviado = TRUE, updated_at = NOW()
             WHERE id_asignacion = \$1",
            [$id]
        );
        log_msg("Aviso enviado → $correo (asignación #$id, vence en $dias días)");
        $notificados++;
    } else {
        log_msg("ERROR al enviar aviso → $correo (asignación #$id)");
        $errores++;
    }
}

// ─────────────────────────────────────────────────────────────
// PASO 2 — Cerrar asignaciones vencidas y liberar espacios
// ─────────────────────────────────────────────────────────────

log_msg("--- PASO 2: Cerrar asignaciones vencidas ---");

$resVencidas = $con->query(
    "SELECT a.id_asignacion,
            a.id_espacio,
            a.fecha_fin,
            u.nombre_completo,
            u.correo_institucional,
            e.nombre_espacio,
            ed.nombre_edificio
     FROM   asignaciones_espacios a
     INNER JOIN usuarios  u  ON a.id_usuario = u.id_usuario
     INNER JOIN espacios  e  ON a.id_espacio  = e.id_espacio
     INNER JOIN edificios ed ON e.id_edificio = ed.id_edificio
     WHERE  a.estado_asignacion = 'aprobado'
       AND  a.fecha_fin < CURRENT_DATE"
);

while ($row = pg_fetch_assoc($resVencidas)) {
    $id        = intval($row['id_asignacion']);
    $idEspacio = intval($row['id_espacio']);
    $fechaFin  = $row['fecha_fin'];
    $nombre    = $row['nombre_completo'];
    $correo    = $row['correo_institucional'];
    $espacio   = $row['nombre_espacio'];
    $edificio  = $row['nombre_edificio'];

    // Marcar asignación como completada
    $con->queryParams(
        "UPDATE asignaciones_espacios
         SET    estado_asignacion = 'completado', updated_at = NOW()
         WHERE  id_asignacion = \$1",
        [$id]
    );

    // Liberar el espacio en BD solo si no tiene otra asignación activa
    $otraActiva = $con->queryParams(
        "SELECT 1 FROM asignaciones_espacios
         WHERE  id_espacio = \$1
           AND  estado_asignacion = 'aprobado'
           AND  fecha_fin >= CURRENT_DATE
           AND  id_asignacion <> \$2
         LIMIT 1",
        [$idEspacio, $id]
    );

    if (!pg_fetch_assoc($otraActiva)) {
        $con->queryParams(
            "UPDATE espacios SET estado_actual = 'disponible' WHERE id_espacio = \$1",
            [$idEspacio]
        );
    }

    // Correo de notificación de cierre
    $asunto = "Tu asignación de espacio ha finalizado – INAOE";
    $cuerpo = plantilla_vencida($nombre, $espacio, $edificio, $fechaFin);

    if (enviar_correo($correo, $asunto, $cuerpo)) {
        log_msg("Correo de cierre enviado → $correo (asignación #$id, venció $fechaFin)");
    } else {
        log_msg("ERROR correo de cierre → $correo (asignación #$id)");
        $errores++;
    }

    log_msg("Asignación #$id marcada como completada. Espacio #$idEspacio liberado.");
    $procesados++;
}

// ─────────────────────────────────────────────────────────────
// PASO 3 — Aviso de renovación de periodo (1 día antes o el mismo día)
// ─────────────────────────────────────────────────────────────

log_msg("--- PASO 3: Aviso de renovación de periodo ---");

$resPeriodo = $con->query(
    "SELECT id, nombre_periodo, anio, fecha_fin AS fecha_fin_periodo
     FROM   periodos
     WHERE  activo = true
     LIMIT  1"
);

$periodo = $resPeriodo ? pg_fetch_assoc($resPeriodo) : null;

if ($periodo && $periodo['fecha_fin_periodo']) {
    $fechaFinPeriodo = $periodo['fecha_fin_periodo'];
    $diasAlFin       = (int) (strtotime($fechaFinPeriodo) - strtotime(date('Y-m-d'))) / 86400;

    // Enviar el día antes (1) o el mismo día (0)
    if ($diasAlFin === 1 || $diasAlFin === 0) {
        $cuandoLabel = $diasAlFin === 1 ? 'mañana' : 'hoy';
        log_msg("Periodo '{$periodo['nombre_periodo']} {$periodo['anio']}' termina $cuandoLabel ($fechaFinPeriodo). Enviando avisos...");

        $resAlumnos = $con->query(
            "SELECT u.nombre_completo, u.correo_institucional, e.codigo_espacio
             FROM   asignaciones_espacios a
             INNER JOIN usuarios u ON a.id_usuario = u.id_usuario
             INNER JOIN espacios e ON a.id_espacio  = e.id_espacio
             WHERE  a.estado_asignacion = 'aprobado'
               AND  a.fecha_fin >= CURRENT_DATE"
        );

        $nombrePeriodo = $periodo['nombre_periodo'] . ' ' . $periodo['anio'];

        while ($alumno = pg_fetch_assoc($resAlumnos)) {
            $nombre  = $alumno['nombre_completo'];
            $correo  = $alumno['correo_institucional'];
            $espacio = $alumno['codigo_espacio'];

            $asunto = $diasAlFin === 1
                ? "Recuerda renovar tu espacio — el periodo $nombrePeriodo termina mañana"
                : "Último día para renovar — el periodo $nombrePeriodo termina hoy";

            $baseUrl = getenv('APP_BASE_URL') ?: 'http://localhost:8000';
            $cuerpo  = "
            <div style='font-family:Arial,sans-serif;max-width:600px;margin:0 auto;'>
              <div style='background:#691C32;padding:20px 24px;border-radius:8px 8px 0 0;'>
                <h2 style='color:#fff;margin:0;font-size:18px;'>Renovación de espacio – $nombrePeriodo</h2>
                <p style='color:rgba(255,255,255,.8);margin:4px 0 0;font-size:13px;'>Sistema de Espacios – INAOE</p>
              </div>
              <div style='background:#fff;padding:24px;border:1px solid #e0e0e0;border-top:none;border-radius:0 0 8px 8px;'>
                <p>Estimado(a) <strong>$nombre</strong>,</p>
                <p>El periodo <strong>$nombrePeriodo</strong> termina el <strong style='color:#c0392b;'>$fechaFinPeriodo</strong>.</p>
                <p>Tienes asignado el espacio <strong>$espacio</strong>. Si deseas conservarlo para el siguiente periodo, ingresa al sistema y envía tu solicitud de <strong>renovación</strong>.</p>
                <div style='margin:24px 0;'>
                  <a href='$baseUrl' style='background:#691C32;color:#fff;padding:10px 22px;border-radius:5px;
                     text-decoration:none;font-weight:bold;'>Solicitar renovación</a>
                </div>
                <p style='font-size:12px;color:#888;'>Si ya enviaste tu solicitud puedes ignorar este mensaje.</p>
                <hr style='border:none;border-top:1px solid #eee;margin:20px 0;'>
                <p style='font-size:12px;color:#aaa;'>Dirección de Formación Académica – INAOE</p>
              </div>
            </div>";

            if (enviar_correo($correo, $asunto, $cuerpo)) {
                log_msg("Aviso renovación → $correo (espacio $espacio)");
                $notificados++;
            } else {
                log_msg("ERROR aviso renovación → $correo");
                $errores++;
            }
        }
    } else {
        log_msg("Periodo activo termina en $diasAlFin días. No aplica aviso hoy.");
    }
} else {
    log_msg("No hay periodo activo. Sin avisos de renovación.");
}

// ─────────────────────────────────────────────────────────────
// PASO 4 — Desactivar periodos vencidos
// ─────────────────────────────────────────────────────────────

log_msg("--- PASO 4: Desactivar periodos vencidos ---");

$resPerVencidos = $con->query(
    "UPDATE periodos SET activo = false, proximo = false, updated_at = NOW()
     WHERE activo = true AND fecha_fin <= CURRENT_DATE
     RETURNING id, nombre_periodo, anio"
);

while ($per = pg_fetch_assoc($resPerVencidos)) {
    log_msg("Periodo desactivado: {$per['nombre_periodo']} {$per['anio']} (id #{$per['id']})");
}

$con->closeDB();

log_msg("--- RESUMEN ---");
log_msg("Asignaciones cerradas : $procesados");
log_msg("Avisos enviados       : $notificados");
log_msg("Errores               : $errores");
log_msg("Proceso finalizado.");
