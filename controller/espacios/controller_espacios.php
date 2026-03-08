<?php
require_once '../../model/espacios/model_espacios.php';

class espaciosController {
    private $model;

    public function __construct() {
        $this->model = new espacios();
    }

    public function listEspacios() {
        echo json_encode($this->model->listEspacios());
    }

    public function getEspacio() {
        echo json_encode($this->model->getEspacio($_POST['id_espacio']));
    }

    public function saveEspacio() {
        $data = $this->model->saveEspacio(
            $_POST['id_edificio'], $_POST['codigo_espacio'], $_POST['nombre_espacio'],
            $_POST['piso'],        $_POST['capacidad'],      $_POST['tipo_espacio'],
            $_POST['estado_actual'], $_POST['tiene_proyector'] ?? '0',
            $_POST['tiene_ac']    ?? '0', $_POST['tiene_internet'] ?? '1',
            $_POST['descripcion'] ?? ''
        );
        echo json_encode($data);
    }

    public function updateEspacio() {
        $data = $this->model->updateEspacio(
            $_POST['id_espacio'],    $_POST['id_edificio'],    $_POST['codigo_espacio'],
            $_POST['nombre_espacio'],$_POST['piso'],           $_POST['capacidad'],
            $_POST['tipo_espacio'],  $_POST['estado_actual'],  $_POST['tiene_proyector'] ?? '0',
            $_POST['tiene_ac']    ?? '0', $_POST['tiene_internet'] ?? '1',
            $_POST['descripcion'] ?? ''
        );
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
}

$obj = new espaciosController();

if (isset($_POST['action'])) {
    switch (intval($_POST['action'])) {
        case 1: $obj->listEspacios();  break;
        case 2: $obj->getEspacio();    break;
        case 3: $obj->saveEspacio();   break;
        case 4: $obj->updateEspacio(); break;
        case 5: $obj->deleteEspacio(); break;
        case 6: $obj->statsEspacios(); break;
        case 7: $obj->listEdificios(); break;
    }
}
?>
