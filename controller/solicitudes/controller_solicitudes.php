<?php
require_once __DIR__ . '/../../bootstrap.php'; // autoload + variables de entorno
require_once __DIR__ . '/../../model/solicitudes/model_solicitudes.php'; // clase de acceso a datos de solicitudes

\Auth::bootstrap(); // asegura que la sesión esté iniciada
\Auth::requireLoginJson(); // corta con 401 si no hay sesión activa (alumno y admin comparten este endpoint)

// Controlador HTTP del módulo "solicitudes": flujo de alumno pide / admin aprueba-rechaza.
class solicitudesController {
    private $model; // instancia del modelo de solicitudes
    public function __construct() { $this->model = new solicitudes(); }

    // action=2: lista solicitudes; el alumno solo ve las suyas, el admin las ve todas.
    public function listSolicitudes() {
        $id_usuario = $_SESSION['id_usuario'] ?? 0;
        $rol = $_SESSION['rol'] ?? '';
        echo json_encode($this->model->listSolicitudes($id_usuario, $rol));
    }

    // action=1: crea una solicitud nueva del alumno en sesión y notifica por correo (fuera del ciclo de respuesta).
    public function saveSolicitud() {
        $id_usuario = $_SESSION['id_usuario'] ?? 0;
        if (!$id_usuario) { // por si acaso llega sin sesión (Auth::requireLoginJson ya debería evitarlo)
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

        $emailData = $result['email_data'] ?? []; // datos para el correo de confirmación, separados de la respuesta al browser
        unset($result['email_data']); // no se manda al frontend

        // Enviar respuesta al browser ANTES de intentar el correo
        $body = json_encode($result);
        ignore_user_abort(true); // sigue ejecutando aunque el usuario cierre la pestaña
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Length: ' . strlen($body)); // necesario para que el browser sepa que la respuesta ya terminó
        header('Connection: close'); // le dice al servidor que cierre la conexión con el cliente ya
        echo $body;
        if (ob_get_level() > 0) { ob_end_flush(); } // vacía el buffer de salida hacia el cliente
        flush(); // fuerza el envío inmediato de lo que ya se armó

        // Ahora mandamos el correo sin bloquear al usuario
        if ($result['success'] && !empty($emailData['correo'])) { // el cliente ya recibió su respuesta; esto corre después, en segundo plano
            require_once __DIR__ . '/../../model/mailer.php';
            auth_send_solicitud_recibida_email($emailData);
        }
    }

    // action=3: cambia el estado de una solicitud; el alumno solo puede cancelar las suyas propias y pendientes.
    public function updateEstado() {
        $revisado_por = $_SESSION['id_usuario'] ?? 0;
        $rol          = $_SESSION['rol']        ?? '';
        $id_solicitud = intval($_POST['id_solicitud'] ?? 0);
        $estado       = $_POST['estado'] ?? '';

        // El alumno solo puede cancelar (retirar) sus propias solicitudes pendientes
        if ($rol === 'alumno') { // el admin no pasa por estas restricciones
            if ($estado !== 'cancelado') { // un alumno no puede aprobar/rechazar, solo cancelar
                echo json_encode(['success' => false, 'message' => 'No autorizado.']);
                return;
            }
            $check = $this->model->perteneceAlUsuario($id_solicitud, $revisado_por, 'pendiente'); // confirma dueño + estado antes de dejarlo actuar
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

    // action=4: lista espacios disponibles (para el formulario de nueva solicitud).
    public function listEspaciosDisponibles() {
        echo json_encode($this->model->listEspaciosDisponibles());
    }

    // action=7: lista los periodos habilitados por el admin (opciones válidas para solicitar).
    public function listPeriodosDisponibles() {
        echo json_encode($this->model->listPeriodosDisponibles());
    }

    // action=5: lista las asignaciones activas/vencidas del alumno en sesión (para renovar/cancelar).
    public function listAsignacionesActivas() {
        $id_usuario = $_SESSION['id_usuario'] ?? 0;
        echo json_encode($this->model->listAsignacionesActivas($id_usuario));
    }

    // action=6: trae info académica del alumno para el formulario, y dispara efectos de fondo
    // (avisos de vencimiento y limpieza de asignaciones vencidas) sin bloquear la respuesta.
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
        if (!empty($avisos)) { // el cliente ya recibió su respuesta; esto corre después, en segundo plano
            require_once __DIR__ . '/../../model/mailer.php';
            foreach ($avisos as $aviso) {
                auth_send_aviso_renovacion_email($aviso);
            }
        }
    }

}

$obj = new solicitudesController(); // instancia el controller

if (isset($_POST['action'])) { // enrutamiento manual por número de acción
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
