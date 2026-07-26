<?php
require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../model/solicitudes/model_solicitudes.php';

\Auth::bootstrap();
\Auth::requireLoginJson();

class solicitudesController {
    private $model;
    public function __construct() { $this->model = new solicitudes(); }

    public function listSolicitudes() {
        $id_usuario = $_SESSION['id_usuario'] ?? 0;
        $rol = $_SESSION['rol'] ?? '';
        echo json_encode($this->model->listSolicitudes($id_usuario, $rol));
    }

    public function saveSolicitud() {
        $id_usuario = $_SESSION['id_usuario'] ?? 0;
        if (!$id_usuario) {
            echo json_encode(['success' => false, 'message' => 'No autenticado']);
            return;
        }

        $result = $this->model->saveSolicitud(
            $id_usuario,
            $_POST['id_espacio_solicitado'] ?? null,
            $_POST['id_asignacion_origen']  ?? null,
            $_POST['tipo_solicitud']        ?? 'nueva_asignacion',
            $_POST['fecha_inicio']          ?? null,
            $_POST['fecha_fin']             ?? null,
            $_POST['hora_inicio']           ?? null,
            $_POST['hora_fin']              ?? null,
            $_POST['motivo']                ?? '',
            $_POST['notas_adicionales']     ?? '',
            $_POST['id_periodo']            ?? null
        );

        $emailData = $result['email_data'] ?? [];
        unset($result['email_data']);

        // Enviar respuesta al browser ANTES de intentar el correo
        $body = json_encode($result);
        ignore_user_abort(true);
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Length: ' . strlen($body));
        header('Connection: close');
        echo $body;
        if (ob_get_level() > 0) { ob_end_flush(); }
        flush();

        // Ahora mandamos el correo sin bloquear al usuario
        if ($result['success'] && !empty($emailData['correo'])) {
            require_once '../../services/auth_mailer.php';
            $tipoLabel = [
                'nueva_asignacion' => 'Nueva asignación de espacio',
                'renovacion'       => 'Renovación de espacio',
                'cancelacion'      => 'Cancelación de espacio',
            ][$emailData['tipo']] ?? $emailData['tipo'];
            $partes = [];
            if (!empty($emailData['edificio'])) $partes[] = htmlspecialchars($emailData['edificio'], ENT_QUOTES, 'UTF-8');
            if (!empty($emailData['oficina']))  $partes[] = htmlspecialchars($emailData['oficina'],  ENT_QUOTES, 'UTF-8');
            if (!empty($emailData['espacio']))  $partes[] = htmlspecialchars($emailData['espacio'],  ENT_QUOTES, 'UTF-8')
                                                          . ' (' . htmlspecialchars($emailData['codigo'], ENT_QUOTES, 'UTF-8') . ')';
            $espNombre = $partes ? implode(' / ', $partes) : 'Por asignar';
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
            auth_send_email(
                $emailData['correo'],
                'Solicitud recibida — ' . $tipoLabel . ' | INAOE',
                $html
            );
        }
    }

    public function updateEstado() {
        $revisado_por = $_SESSION['id_usuario'] ?? 0;
        $rol          = $_SESSION['rol']        ?? '';
        $id_solicitud = intval($_POST['id_solicitud'] ?? 0);
        $estado       = $_POST['estado'] ?? '';

        // El alumno solo puede cancelar (retirar) sus propias solicitudes pendientes
        if ($rol === 'alumno') {
            if ($estado !== 'cancelado') {
                echo json_encode(['success' => false, 'message' => 'No autorizado.']);
                return;
            }
            $check = $this->model->perteneceAlUsuario($id_solicitud, $revisado_por, 'pendiente');
            if (!$check) {
                echo json_encode(['success' => false, 'message' => 'Solo puedes retirar tus propias solicitudes pendientes.']);
                return;
            }
        }

        echo json_encode($this->model->updateEstado(
            $id_solicitud,
            $estado,
            $revisado_por,
            $_POST['comentarios'] ?? ''
        ));
    }

    public function listEspaciosDisponibles() {
        echo json_encode($this->model->listEspaciosDisponibles());
    }

    public function listPeriodosDisponibles() {
        echo json_encode($this->model->listPeriodosDisponibles());
    }

    public function listAsignacionesActivas() {
        $id_usuario = $_SESSION['id_usuario'] ?? 0;
        echo json_encode($this->model->listAsignacionesActivas($id_usuario));
    }

    public function getNivelAcademico() {
        $id_usuario = $_SESSION['id_usuario'] ?? 0;

        // Avisos ANTES de limpiar: revisa TODOS los usuarios para no depender solo del cron
        $avisos = $this->model->getAvisosRenovacionGlobal();

        // Liberar espacios de asignaciones vencidas (corre en cada carga de página)
        $this->model->limpiarAsignacionesVencidas();

        $data = $this->model->getNivelAcademicoUsuario($id_usuario);

        // Responder al browser antes del correo para no bloquear al usuario
        $body = json_encode($data);
        ignore_user_abort(true);
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Length: ' . strlen($body));
        header('Connection: close');
        echo $body;
        if (ob_get_level() > 0) { ob_end_flush(); }
        flush();

        // Enviar aviso de fin de periodo (respaldo al cron — se dispara en cada carga de página)
        if (!empty($avisos)) {
            require_once '../../services/auth_mailer.php';
            foreach ($avisos as $aviso) {
                $nombre      = htmlspecialchars($aviso['nombre_completo'],  ENT_QUOTES, 'UTF-8');
                $periodo     = htmlspecialchars($aviso['nombre_periodo'],   ENT_QUOTES, 'UTF-8');
                $fechaFin    = date('d/m/Y', strtotime($aviso['fecha_fin']));
                $partes      = [];
                if (!empty($aviso['nombre_edificio'])) $partes[] = htmlspecialchars($aviso['nombre_edificio'], ENT_QUOTES, 'UTF-8');
                if (!empty($aviso['nombre_oficina']))  $partes[] = htmlspecialchars($aviso['nombre_oficina'],  ENT_QUOTES, 'UTF-8');
                if (!empty($aviso['nombre_espacio']))  $partes[] = htmlspecialchars($aviso['nombre_espacio'],  ENT_QUOTES, 'UTF-8')
                                                                 . ' (' . htmlspecialchars($aviso['codigo_espacio'], ENT_QUOTES, 'UTF-8') . ')';
                $espNombre = $partes ? implode(' / ', $partes) : '—';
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
                auth_send_email(
                    $aviso['correo_institucional'],
                    'Aviso: el periodo ' . $aviso['nombre_periodo'] . ' termina mañana — INAOE',
                    $html
                );
            }
        }
    }

}

$obj = new solicitudesController();

if (isset($_POST['action'])) {
    switch (intval($_POST['action'])) {
        case 1: $obj->saveSolicitud();            break;
        case 2: $obj->listSolicitudes();           break;
        case 3: $obj->updateEstado();              break;
        case 4: $obj->listEspaciosDisponibles();   break;
        case 5: $obj->listAsignacionesActivas();   break;
        case 6: $obj->getNivelAcademico();         break;
        case 7: $obj->listPeriodosDisponibles();   break;
    }
}
?>
