<?php
ini_set('display_errors', '0'); // no mostrar errores PHP en la respuesta (evita romper el JSON)
error_reporting(0); // silencia warnings/notices en la salida
header('Content-Type: application/json; charset=utf-8'); // toda la respuesta de este endpoint es JSON
require_once __DIR__ . '/../../bootstrap.php'; // autoload + variables de entorno
require_once __DIR__ . '/../../model/reporte_alumnos/model_reporte_alumnos.php'; // clase de acceso a datos del reporte

\Auth::bootstrap(); // asegura que la sesión esté iniciada
\Auth::requireLoginJson(); // corta con 401 si no hay sesión activa
\Auth::requireRoleJson('admin'); // corta con 403 si el usuario no es admin: este módulo es solo para administración

// Controlador HTTP del módulo "reporte de alumnos": tabla consolidada de alumnos, periodos y asistencia.
class reporteAlumnosController {
    private $model; // instancia del modelo de reporte de alumnos

    // Lista blanca de estatus posibles de un alumno.
    private $estatusValidos = [
        'Activo', 'Semipresencial', 'Estancia', 'Trabaja modalidad remota',
        'Permiso', 'Baja', 'Graduado'
    ];

    public function __construct() {
        $this->model = new reporte_alumnos();
    }

    // Comprueba que el estatus recibido esté dentro de la whitelist. No toca la BD.
    private function validarEstatus($estatus): array {
        $estatus = trim((string)$estatus); // normaliza a string sin espacios extremos
        if (!in_array($estatus, $this->estatusValidos, true)) { // no está en la lista permitida
            return ['estatus_estudiante' => 'Estatus no válido.'];
        }
        return []; // válido, sin errores
    }

    // Comprueba que el año de un periodo esté dentro de un rango razonable. No toca la BD.
    private function validarPeriodoSlot($anio): array {
        $anioInt = intval($anio); // castea a entero
        if ($anioInt < 2020 || $anioInt > 2099) { // fuera del rango permitido
            return ['anio' => 'Año no válido.'];
        }
        return []; // válido, sin errores
    }

    // action=13: lista el reporte completo de alumnos.
    public function listReporteAlumnos() {
        echo json_encode($this->model->listReporteAlumnos());
    }

    // action=14: actualiza el estatus de un alumno, validado contra la whitelist.
    public function updateReporteAlumno() {
        $estatus = $_POST['estatus_estudiante'] ?? 'Activo'; // default a 'Activo' si no viene
        $errores = $this->validarEstatus($estatus);
        if (!empty($errores)) { // estatus fuera de la whitelist
            echo json_encode(['success' => false, 'error' => reset($errores), 'errores' => $errores]);
            return;
        }
        echo json_encode($this->model->updateReporteAlumno(
            $_POST['id_usuario'],
            $estatus
        ));
    }

    // action=16: trae el periodo marcado como activo.
    public function getPeriodoActivo() {
        echo json_encode($this->model->getPeriodoActivo());
    }

    // action=17: captura el año de un slot de periodo (Enero-Julio o Agosto-Diciembre).
    public function setPeriodoSlot() {
        $anio = $_POST['anio'] ?? date('Y'); // default al año actual si no viene
        $errores = $this->validarPeriodoSlot($anio);
        if (!empty($errores)) { // año fuera del rango permitido
            echo json_encode(['success' => false, 'error' => reset($errores), 'errores' => $errores]);
            return;
        }
        echo json_encode($this->model->setPeriodoSlot(
            $_POST['slot'] ?? 'activo',
            $anio
        ));
    }

    // action=18: borra el periodo asignado a un slot.
    public function eliminarPeriodoSlot() {
        echo json_encode($this->model->eliminarPeriodoSlot($_POST['slot'] ?? 'activo'));
    }

    // action=22: activa/desactiva un slot de periodo para registro/renovación.
    public function setPeriodoHabilitado() {
        echo json_encode($this->model->setPeriodoHabilitado(
            $_POST['slot'] ?? 'activo',
            intval($_POST['habilitado'] ?? 0) === 1 // convierte '1'/'0' del frontend a bool real
        ));
    }

    // action=15: actualiza a mano la fecha de entrega de llave de una asignación.
    public function updateFechaEntregaLlave() {
        echo json_encode($this->model->updateFechaEntregaLlave(
            $_POST['id_asignacion'],
            $_POST['fecha_entrega_llave'] ?? null
        ));
    }

    // action=20: marca/desmarca la asistencia de un alumno en un periodo.
    public function setAsistioPeriodo() {
        echo json_encode($this->model->setAsistioPeriodo(
            $_POST['id_usuario'],
            $_POST['id_periodo'],
            intval($_POST['asistio'] ?? 0) === 1
        ));
    }

    // action=21: actualiza a mano la fecha de inicio de una asignación.
    public function updateFechaAsignacion() {
        echo json_encode($this->model->updateFechaAsignacion(
            $_POST['id_asignacion'],
            $_POST['fecha_inicio'] ?? null
        ));
    }
}

$obj = new reporteAlumnosController(); // instancia el controller

if (isset($_POST['action'])) { // enrutamiento manual por número de acción
    switch (intval($_POST['action'])) {
        case 13: $obj->listReporteAlumnos();          break;
        case 14: $obj->updateReporteAlumno();         break;
        case 15: $obj->updateFechaEntregaLlave();     break;
        case 16: $obj->getPeriodoActivo();            break;
        case 17: $obj->setPeriodoSlot();              break;
        case 18: $obj->eliminarPeriodoSlot();         break;
        case 20: $obj->setAsistioPeriodo();           break;
        case 21: $obj->updateFechaAsignacion();       break;
        case 22: $obj->setPeriodoHabilitado();        break;
    }
}
?>
