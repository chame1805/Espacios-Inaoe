<?php
require_once __DIR__ . '/../../bootstrap.php'; // autoload + variables de entorno
require_once __DIR__ . '/../../model/asignaciones/model_asignaciones.php'; // clase de acceso a datos de asignaciones

\Auth::bootstrap(); // asegura que la sesión esté iniciada
\Auth::requireLoginJson(); // corta con 401 si no hay sesión activa (este módulo no exige rol admin: los alumnos también consultan sus asignaciones)

// Controlador HTTP del módulo "asignaciones": asignación directa de espacio por el admin, y consulta de "mis asignaciones" por el alumno.
class asignacionesController {
    private $model; // instancia del modelo de asignaciones
    public function __construct() { $this->model = new asignaciones(); }

    // GET action=8: trae las asignaciones del usuario en sesión (vista del propio alumno).
    public function getMyAsignaciones() {
        echo json_encode($this->model->getAsignacionesPorUsuario($_SESSION['id_usuario']));
    }

    // POST action=1: lista todas las asignaciones (vista de admin).
    public function listAsignaciones()       { echo json_encode($this->model->listAsignaciones()); }
    // POST action=2: trae una asignación por id.
    public function getAsignacion()          { echo json_encode($this->model->getAsignacion($_POST['id_asignacion'])); }
    // POST action=5: lista alumnos sin espacio asignado (candidatos para asignar).
    public function listUsuariosAlumnos()    { echo json_encode($this->model->listUsuariosAlumnos()); }
    // POST action=6: lista espacios disponibles (candidatos para asignar).
    public function listEspaciosDisponibles(){ echo json_encode($this->model->listEspaciosDisponibles()); }
    // POST action=7: estadísticas de asignaciones para las tarjetas del módulo.
    public function statsAsignaciones()     { echo json_encode($this->model->statsAsignaciones()); }

    // POST action=3: asigna un espacio a un alumno directamente (flujo de admin, sin pasar por solicitud).
    public function saveAsignacion() {
        echo json_encode($this->model->saveAsignacion(
            $_POST['id_usuario'],
            $_POST['id_espacio'],
            $_POST['id_aprobado_por'],
            $_POST['fecha_inicio'],
            $_POST['fecha_fin'],
            $_POST['horario_dias']   ?? '',
            $_POST['hora_inicio']    ?? null,
            $_POST['hora_fin']       ?? null,
            $_POST['observaciones']  ?? '',
            $_POST['id_periodo']     ?? null
        ));
    }

    // POST action=4: cambia el estado de una asignación (p. ej. cancelarla).
    public function updateEstado() {
        echo json_encode($this->model->updateEstado($_POST['id_asignacion'], $_POST['estado']));
    }

}

$obj = new asignacionesController(); // instancia el controller

// Ruta especial por GET: "mis asignaciones" del alumno en sesión (no usa el switch de $_POST de abajo).
if (isset($_GET['action']) && intval($_GET['action']) === 8) {
    $obj->getMyAsignaciones();
    return; // corta aquí, no sigue al bloque de $_POST
}

if (isset($_POST['action'])) { // enrutamiento manual por número de acción (vista de admin)
    switch (intval($_POST['action'])) {
        case 1: $obj->listAsignaciones();          break;
        case 2: $obj->getAsignacion();             break;
        case 3: $obj->saveAsignacion();            break;
        case 4: $obj->updateEstado();              break;
        case 5: $obj->listUsuariosAlumnos();       break;
        case 6: $obj->listEspaciosDisponibles();   break;
        case 7: $obj->statsAsignaciones();         break;
    }
}
?>
