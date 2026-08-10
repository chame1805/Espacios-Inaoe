<?php
header('Content-Type: application/json; charset=utf-8'); // toda la respuesta de este endpoint es JSON
require_once __DIR__ . '/../../bootstrap.php'; // autoload + variables de entorno
require_once __DIR__ . '/../../model/inicio/model_inicio.php'; // clase de acceso a datos del dashboard

\Auth::bootstrap(); // asegura que la sesión esté iniciada
\Auth::requireLoginJson(); // corta con 401 si no hay sesión activa

// Controlador HTTP de la pantalla de inicio: agrega varias estadísticas en una sola respuesta.
class inicioController {
    private $model; // instancia del modelo de inicio
    public function __construct() { $this->model = new inicio(); }

    // action=1: arma el payload completo del dashboard (varias consultas en un solo JSON).
    public function getDashboard() {
        echo json_encode([
            'statsEspacios'          => $this->model->getStatsEspacios(),
            'statsAsignaciones'      => $this->model->getStatsAsignaciones(),
            'solicitudesPendientes'  => $this->model->getSolicitudesPendientesCount(),
            'chartData'              => $this->model->getChartDataPorTipo(),
            'reservacionesRecientes' => $this->model->getReservacionesRecientes(),
        ]);
    }

    // action=2: trae los datos del alumno en sesión (para su tarjeta de perfil).
    public function getAlumnoInfo() {
        echo json_encode($this->model->getAlumnoInfo($_SESSION['id_usuario']));
    }

}

$obj = new inicioController(); // instancia el controller

if (isset($_GET['action'])) { // este controller enruta por GET, no por POST
    switch (intval($_GET['action'])) {
        case 1: $obj->getDashboard();  break;
        case 2: $obj->getAlumnoInfo(); break;
    }
}
?>
