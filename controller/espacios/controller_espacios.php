<?php
ini_set('display_errors', '0');
error_reporting(0);
header('Content-Type: application/json; charset=utf-8');
require_once '../../model/espacios/model_espacios.php';
require_once '../../model/solicitudes/model_solicitudes.php';

class espaciosController {
    private $model;
    private $modelSolicitudes;

    public function __construct() {
        $this->model            = new espacios();
        $this->modelSolicitudes = new solicitudes();
        $this->modelSolicitudes->limpiarAsignacionesVencidas();
    }

    public function listEspacios() {
        echo json_encode($this->model->listEspacios());
    }

    public function getEspacio() {
        echo json_encode($this->model->getEspacio($_POST['id_espacio']));
    }

    public function saveEspacio() {
        try {
            $data = $this->model->saveEspacio(
                $_POST['id_edificio'], $_POST['id_oficina'], $_POST['codigo_espacio'],
                $_POST['nombre_espacio'], $_POST['piso'], $_POST['capacidad'], $_POST['tipo_espacio'],
                $_POST['estado_actual'],
                $_POST['descripcion'] ?? '', $_POST['numero_oficina'] ?? '',
                $_POST['tiene_proyector'] ?? false, $_POST['tiene_ac'] ?? false, $_POST['tiene_internet'] ?? false,
                $_POST['equipamiento_otro'] ?? '',
                $_POST['fecha_inicio'] ?? null,
                $_POST['fecha_fin'] ?? null, $_POST['horario'] ?? null
            );
        } catch (Throwable $e) {
            $data = ['success' => false, 'error' => $e->getMessage()];
        }
        echo json_encode($data);
    }

    public function updateEspacio() {
        try {
            $data = $this->model->updateEspacio(
                $_POST['id_espacio'], $_POST['id_edificio'], $_POST['id_oficina'],
                $_POST['codigo_espacio'], $_POST['nombre_espacio'], $_POST['piso'], $_POST['capacidad'],
                $_POST['tipo_espacio'], $_POST['estado_actual'],
                $_POST['descripcion'] ?? '', $_POST['numero_oficina'] ?? '',
                $_POST['tiene_proyector'] ?? false, $_POST['tiene_ac'] ?? false, $_POST['tiene_internet'] ?? false,
                $_POST['equipamiento_otro'] ?? '',
                $_POST['fecha_inicio'] ?? null,
                $_POST['fecha_fin'] ?? null, $_POST['horario'] ?? null
            );
        } catch (Throwable $e) {
            $data = ['success' => false, 'error' => $e->getMessage()];
        }
        echo json_encode($data);
    }

    public function deleteEspacio() {
        echo json_encode($this->model->deleteEspacio($_POST['id_espacio']));
    }

    public function statsEspacios() {
        echo json_encode($this->model->statsEspacios());
    }

    public function listEdificios() {
        echo json_encode($this->model->listEdificios());
    }

    public function listOficinas() {
        echo json_encode($this->model->listOficinas());
    }

    public function listOficinasPorEdificio() {
        echo json_encode($this->model->listOficinasPorEdificio($_POST['id_edificio']));
    }

    public function dashboardStats() {
        echo json_encode($this->model->dashboardStats());
    }

    public function reservacionesRecientes() {
        echo json_encode($this->model->reservacionesRecientes());
    }

    public function listReporteAlumnos() {
        echo json_encode($this->model->listReporteAlumnos());
    }

    public function updateReporteAlumno() {
        echo json_encode($this->model->updateReporteAlumno(
            $_POST['id_usuario'],
            $_POST['estatus_estudiante'] ?? 'Activo'
        ));
    }

    public function getPeriodoActivo() {
        echo json_encode($this->model->getPeriodoActivo());
    }

    public function setPeriodoSlot() {
        echo json_encode($this->model->setPeriodoSlot(
            $_POST['slot'] ?? 'activo',
            $_POST['anio'] ?? date('Y')
        ));
    }

    public function activarPeriodoMasivo() {
        echo json_encode($this->model->activarPeriodoMasivo($_POST['slot'] ?? 'activo'));
    }

    public function updateFechaEntregaLlave() {
        echo json_encode($this->model->updateFechaEntregaLlave(
            $_POST['id_asignacion'],
            $_POST['fecha_entrega_llave'] ?? null
        ));
    }

    public function getHistorialPeriodosAlumno() {
        echo json_encode($this->model->getHistorialPeriodosAlumno($_POST['id_usuario']));
    }

    public function setAsistioPeriodo() {
        echo json_encode($this->model->setAsistioPeriodo(
            $_POST['id_usuario'],
            $_POST['id_periodo'],
            intval($_POST['asistio'] ?? 0) === 1
        ));
    }

    public function updateFechaAsignacion() {
        echo json_encode($this->model->updateFechaAsignacion(
            $_POST['id_asignacion'],
            $_POST['fecha_inicio'] ?? null
        ));
    }
}

$obj = new espaciosController();

if (isset($_POST['action'])) {
    switch (intval($_POST['action'])) {
        case 1: $obj->listEspacios();  break;
        case 2: $obj->getEspacio();    break;
        case 3: $obj->saveEspacio();   break;
        case 4: $obj->updateEspacio(); break;
        case 5: $obj->deleteEspacio(); break;
        case 6: $obj->statsEspacios();              break;
        case 7: $obj->listEdificios();              break;
        case 8: $obj->dashboardStats();             break;
        case 9: $obj->reservacionesRecientes();     break;
        case 10: $obj->listOficinas();              break;
        case 11: $obj->listOficinasPorEdificio();   break;
        case 13: $obj->listReporteAlumnos();        break;
        case 14: $obj->updateReporteAlumno();       break;
        case 15: $obj->updateFechaEntregaLlave();   break;
        case 16: $obj->getPeriodoActivo();          break;
        case 17: $obj->setPeriodoSlot();            break;
        case 19: $obj->getHistorialPeriodosAlumno(); break;
        case 20: $obj->setAsistioPeriodo();          break;
        case 21: $obj->updateFechaAsignacion();      break;
        case 22: $obj->activarPeriodoMasivo();       break;
    }
}
?>
