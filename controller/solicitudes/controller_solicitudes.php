<?php
session_start();
require_once '../../model/solicitudes/model_solicitudes.php';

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
            $_POST['id_espacio_solicitado']           ?? null,
            $_POST['id_asignacion_origen'] ?? null,
            $_POST['tipo_solicitud']       ?? 'nueva_asignacion',
            $_POST['fecha_inicio']         ?? null,
            $_POST['fecha_fin']            ?? null,
            $_POST['hora_inicio']          ?? null,
            $_POST['hora_fin']             ?? null,
            $_POST['motivo']               ?? '',
            $_POST['notas_adicionales']    ?? ''
        );
        echo json_encode($result);
    }

    public function updateEstado() {
        $revisado_por = $_SESSION['id_usuario'] ?? 0;
        echo json_encode($this->model->updateEstado(
            $_POST['id_solicitud'],
            $_POST['estado'],
            $revisado_por,
            $_POST['comentarios'] ?? ''
        ));
    }

    public function listEspaciosDisponibles() {
        echo json_encode($this->model->listEspaciosDisponibles());
    }

    public function listAsignacionesActivas() {
        $id_usuario = $_SESSION['id_usuario'] ?? 0;
        echo json_encode($this->model->listAsignacionesActivas($id_usuario));
    }

    public function getNivelAcademico() {
        $id_usuario = $_SESSION['id_usuario'] ?? 0;
        echo json_encode($this->model->getNivelAcademicoUsuario($id_usuario));
    }
}

$obj = new solicitudesController();
if (isset($_POST['action'])) {
    switch (intval($_POST['action'])) {
        case 1: $obj->saveSolicitud();          break;
        case 2: $obj->listSolicitudes();        break;
        case 3: $obj->updateEstado();           break;
        case 4: $obj->listEspaciosDisponibles();break;
        case 5: $obj->listAsignacionesActivas();break;
        case 6: $obj->getNivelAcademico();      break;
    }
}
?>
