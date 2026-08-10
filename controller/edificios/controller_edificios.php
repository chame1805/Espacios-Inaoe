<?php
ini_set('display_errors', '0'); // no mostrar errores PHP en la respuesta (evita romper el JSON)
error_reporting(0); // silencia warnings/notices en la salida
require_once __DIR__ . '/../../bootstrap.php'; // autoload + variables de entorno
require_once __DIR__ . '/../../model/edificios/model_edificios.php'; // clase de acceso a datos de edificios

\Auth::bootstrap(); // asegura que la sesión esté iniciada
\Auth::requireLoginJson(); // corta con 401 si no hay sesión activa
\Auth::requireRoleJson('admin'); // corta con 403 si el usuario no es admin

// Controlador HTTP del módulo "edificios": CRUD de edificios, restringido a admin.
class edificiosController {
    private $model; // instancia del modelo de edificios
    public function __construct() { $this->model = new edificios(); }

    // Valida el formato de los datos de un edificio recibidos por POST: nombre y clave
    // no vacíos, número de pisos entero mayor a 0. No toca la BD.
    private function validarEdificio(array $post): array {
        $errores = []; // acumulador de errores por campo

        $nombre = trim($post['nombre_edificio'] ?? ''); // nombre del edificio, sin espacios extremos
        $clave  = trim($post['clave_edificio'] ?? '');  // clave/código corto del edificio
        $pisos  = $post['num_pisos'] ?? ''; // cantidad de pisos que tiene el edificio

        if ($nombre === '') $errores['nombre_edificio'] = 'El nombre del edificio es obligatorio.'; // nombre vacío
        if ($clave === '')  $errores['clave_edificio']  = 'La clave del edificio es obligatoria.';  // clave vacía

        if ($pisos === '' || !is_numeric($pisos) || intval($pisos) < 1) { // pisos vacío, no numérico o menor a 1
            $errores['num_pisos'] = 'El número de pisos debe ser un entero mayor a 0.';
        }

        return $errores; // array vacío = formulario válido
    }

    // action=1: lista todos los edificios activos.
    public function listEdificios()  { echo json_encode($this->model->listEdificios()); }
    // action=2: trae un edificio por id.
    public function getEdificio()    { echo json_encode($this->model->getEdificio($_POST['id_edificio'])); }

    // action=3: valida y crea (o reactiva) un edificio.
    public function saveEdificio() {
        $errores = $this->validarEdificio($_POST); // valida formato de los campos
        if (!empty($errores)) { // hay errores, no llega al modelo
            echo json_encode(['success' => false, 'message' => reset($errores), 'errores' => $errores]);
            return;
        }
        echo json_encode($this->model->saveEdificio(
            $_POST['nombre_edificio'],    $_POST['clave_edificio'],
            $_POST['num_pisos'],          $_POST['descripcion']       ?? '',
            $_POST['ubicacion_referencia'] ?? ''
        ));
    }

    // action=4: valida y actualiza un edificio existente.
    public function updateEdificio() {
        $errores = $this->validarEdificio($_POST);
        if (!empty($errores)) {
            echo json_encode(['success' => false, 'message' => reset($errores), 'errores' => $errores]);
            return;
        }
        echo json_encode($this->model->updateEdificio(
            $_POST['id_edificio'],        $_POST['nombre_edificio'],
            $_POST['clave_edificio'],     $_POST['num_pisos'],
            $_POST['descripcion']       ?? '',
            $_POST['ubicacion_referencia'] ?? ''
        ));
    }

    // action=5: desactiva un edificio (y sus oficinas/espacios en cascada).
    public function deleteEdificio() {
        echo json_encode($this->model->deleteEdificio($_POST['id_edificio']));
    }

    // action=6: lista edificios con todos sus espacios y estado visual (vista completa).
    public function listEdificiosConEspacios() {
        echo json_encode($this->model->listEdificiosConEspacios());
    }

}

$obj = new edificiosController(); // instancia el controller

if (isset($_POST['action'])) { // enrutamiento manual por número de acción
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
