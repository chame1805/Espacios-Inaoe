<?php
ini_set('display_errors', '0');
error_reporting(0);
require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../model/oficinas/model_oficinas.php';

\Auth::bootstrap();
\Auth::requireLoginJson();
\Auth::requireRoleJson('admin');

class oficinasController {
    private $model;
    public function __construct() { $this->model = new oficinas(); }

    public function listOficinas() {
        echo json_encode($this->model->listOficinas());
    }

    public function getOficina() {
        echo json_encode($this->model->getOficina($_POST['id_oficina']));
    }

    public function saveOficina() {
        // FIX: parsea el equipamiento aquí en el controller y lo pasa al modelo
        $proyector = filter_var($_POST['tiene_proyector'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $internet  = filter_var($_POST['tiene_internet']  ?? false, FILTER_VALIDATE_BOOLEAN);
        $ac        = filter_var($_POST['tiene_ac']        ?? false, FILTER_VALIDATE_BOOLEAN);
        $otros     = trim($_POST['equipamiento_otro'] ?? '');

        echo json_encode($this->model->saveOficina(
            $_POST['id_edificio'],
            $_POST['codigo_oficina'],
            $_POST['nombre_oficina'],
            $_POST['piso'],
            $_POST['capacidad'],
            $_POST['descripcion']      ?? '',
            $_POST['responsable']      ?? '',
            $_POST['telefono_oficina'] ?? '',
            $proyector,
            $internet,
            $ac,
            $otros ?: null
        ));
    }

    public function updateOficina() {
        $proyector = filter_var($_POST['tiene_proyector'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $internet  = filter_var($_POST['tiene_internet']  ?? false, FILTER_VALIDATE_BOOLEAN);
        $ac        = filter_var($_POST['tiene_ac']        ?? false, FILTER_VALIDATE_BOOLEAN);
        $otros     = trim($_POST['equipamiento_otro'] ?? '');

        echo json_encode($this->model->updateOficina(
            $_POST['id_oficina'],
            $_POST['id_edificio'],
            $_POST['codigo_oficina'],
            $_POST['nombre_oficina'],
            $_POST['piso'],
            $_POST['capacidad'],
            $_POST['descripcion']      ?? '',
            $_POST['responsable']      ?? '',
            $_POST['telefono_oficina'] ?? '',
            $proyector,
            $internet,
            $ac,
            $otros ?: null
        ));
    }

    public function deleteOficina() {
        echo json_encode($this->model->deleteOficina($_POST['id_oficina']));
    }

    public function listOficinasPorEdificio() {
        echo json_encode($this->model->listOficinasPorEdificio($_POST['id_edificio']));
    }

    public function listOficinasConEspacios() {
        echo json_encode($this->model->listOficinasConEspacios());
    }

    public function getEspaciosDeOficina() {
        echo json_encode($this->model->getEspaciosDeOficina($_POST['id_oficina']));
    }

}

$obj = new oficinasController();

if (isset($_POST['action'])) {
    switch (intval($_POST['action'])) {
        case 1: $obj->listOficinas();             break;
        case 2: $obj->getOficina();                break;
        case 3: $obj->saveOficina();               break;
        case 4: $obj->updateOficina();             break;
        case 5: $obj->deleteOficina();             break;
        case 6: $obj->listOficinasPorEdificio();   break;
        case 7: $obj->listOficinasConEspacios();   break;
        case 8: $obj->getEspaciosDeOficina();      break;
    }
}
?>