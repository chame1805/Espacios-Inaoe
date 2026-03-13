<?php
require_once '../../model/asignaciones/model_asignaciones.php';

class asignacionesController {
    private $model;
    public function __construct() { $this->model = new asignaciones(); }

    public function getMyAsignaciones() {
        session_start();
        if (!isset($_SESSION['id_usuario'])) {
            echo json_encode(["error" => "No autenticado"]);
            return;
        }
        echo json_encode($this->model->getAsignacionesPorUsuario($_SESSION['id_usuario']));
    }

    public function listAsignaciones()       { echo json_encode($this->model->listAsignaciones()); }
    public function getAsignacion()          { echo json_encode($this->model->getAsignacion($_POST['id_asignacion'])); }
    public function listUsuariosAlumnos()    { echo json_encode($this->model->listUsuariosAlumnos()); }
    public function listEspaciosDisponibles(){ echo json_encode($this->model->listEspaciosDisponibles()); }
    public function statsAsignaciones()     { echo json_encode($this->model->statsAsignaciones()); }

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
            $_POST['observaciones']  ?? ''
        ));
    }

    public function updateEstado() {
        echo json_encode($this->model->updateEstado($_POST['id_asignacion'], $_POST['estado']));
    }
}

$obj = new asignacionesController();

if (isset($_GET["action"])) {
    if (intval($_GET["action"]) === 8) {
        $obj->getMyAsignaciones();
        return;
    }
}

if (isset($_POST['action'])) {
    switch (intval($_POST['action'])) {
        case 1: $obj->listAsignaciones();        break;
        case 2: $obj->getAsignacion();           break;
        case 3: $obj->saveAsignacion();          break;
        case 4: $obj->updateEstado();            break;
        case 5: $obj->listUsuariosAlumnos();     break;
        case 6: $obj->listEspaciosDisponibles(); break;
        case 7: $obj->statsAsignaciones();       break;
    }
}
?>
