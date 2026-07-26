<?php
ini_set('display_errors', '0');
error_reporting(0);
require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../model/edificios/model_edificios.php';

\Auth::bootstrap();
\Auth::requireLoginJson();
\Auth::requireRoleJson('admin');

class edificiosController {
    private $model;
    public function __construct() { $this->model = new edificios(); }

    public function listEdificios()  { echo json_encode($this->model->listEdificios()); }
    public function getEdificio()    { echo json_encode($this->model->getEdificio($_POST['id_edificio'])); }

    public function saveEdificio() {
        echo json_encode($this->model->saveEdificio(
            $_POST['nombre_edificio'],    $_POST['clave_edificio'],
            $_POST['num_pisos'],          $_POST['descripcion']       ?? '',
            $_POST['ubicacion_referencia'] ?? ''
        ));
    }

    public function updateEdificio() {
        echo json_encode($this->model->updateEdificio(
            $_POST['id_edificio'],        $_POST['nombre_edificio'],
            $_POST['clave_edificio'],     $_POST['num_pisos'],
            $_POST['descripcion']       ?? '',
            $_POST['ubicacion_referencia'] ?? ''
        ));
    }

    public function deleteEdificio() {
        echo json_encode($this->model->deleteEdificio($_POST['id_edificio']));
    }

    public function listEdificiosConEspacios() {
        echo json_encode($this->model->listEdificiosConEspacios());
    }

}

$obj = new edificiosController();

if (isset($_POST['action'])) {
    switch (intval($_POST['action'])) {
        case 1: $obj->listEdificios();            break;
        case 2: $obj->getEdificio();               break;
        case 3: $obj->saveEdificio();              break;
        case 4: $obj->updateEdificio();            break;
        case 5: $obj->deleteEdificio();            break;
        case 6: $obj->listEdificiosConEspacios();  break;
    }
}
?>
