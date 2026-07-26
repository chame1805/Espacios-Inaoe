<?php
ini_set('display_errors', '0');
error_reporting(0);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../model/reporte_alumnos/model_reporte_alumnos.php';

\Auth::bootstrap();
\Auth::requireLoginJson();
\Auth::requireRoleJson('admin');

class reporteAlumnosController {
    private $model;

    public function __construct() {
        $this->model = new reporte_alumnos();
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

    public function eliminarPeriodoSlot() {
        echo json_encode($this->model->eliminarPeriodoSlot($_POST['slot'] ?? 'activo'));
    }

    public function setPeriodoHabilitado() {
        echo json_encode($this->model->setPeriodoHabilitado(
            $_POST['slot'] ?? 'activo',
            intval($_POST['habilitado'] ?? 0) === 1
        ));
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

$obj = new reporteAlumnosController();

if (isset($_POST['action'])) {
    switch (intval($_POST['action'])) {
        case 13: $obj->listReporteAlumnos();          break;
        case 14: $obj->updateReporteAlumno();         break;
        case 15: $obj->updateFechaEntregaLlave();     break;
        case 16: $obj->getPeriodoActivo();            break;
        case 17: $obj->setPeriodoSlot();              break;
        case 18: $obj->eliminarPeriodoSlot();         break;
        case 19: $obj->getHistorialPeriodosAlumno();  break;
        case 20: $obj->setAsistioPeriodo();           break;
        case 21: $obj->updateFechaAsignacion();       break;
        case 22: $obj->setPeriodoHabilitado();        break;
    }
}
?>
