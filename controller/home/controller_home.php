<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../model/home/model_home.php';

\Auth::bootstrap();
\Auth::requireLoginJson();

class homeController {
    private $model;
    public function __construct() { $this->model = new home(); }

    public function getDashboard() {
        echo json_encode([
            'statsEspacios'          => $this->model->getStatsEspacios(),
            'statsAsignaciones'      => $this->model->getStatsAsignaciones(),
            'solicitudesPendientes'  => $this->model->getSolicitudesPendientesCount(),
            'chartData'              => $this->model->getChartDataPorTipo(),
            'reservacionesRecientes' => $this->model->getReservacionesRecientes(),
        ]);
    }

    public function getAlumnoInfo() {
        echo json_encode($this->model->getAlumnoInfo($_SESSION['id_usuario']));
    }

}

$obj = new homeController();

if (isset($_GET['action'])) {
    switch (intval($_GET['action'])) {
        case 1: $obj->getDashboard();  break;
        case 2: $obj->getAlumnoInfo(); break;
    }
}
?>
