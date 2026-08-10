<?php
ini_set('display_errors', '0'); // no mostrar errores PHP en la respuesta (evita romper el JSON)
error_reporting(0); // silencia warnings/notices para que no se filtren en la salida
require_once __DIR__ . '/../../bootstrap.php'; // autoload + variables de entorno
require_once __DIR__ . '/../../model/oficinas/model_oficinas.php'; // clase de acceso a datos de oficinas

\Auth::bootstrap(); // asegura que la sesión esté iniciada
\Auth::requireLoginJson(); // corta con 401 si no hay sesión activa
\Auth::requireRoleJson('admin'); // corta con 403 si el usuario en sesión no es admin

// Controlador HTTP del módulo "oficinas": recibe $_POST, delega al modelo y responde JSON.
class oficinasController {
    private $model; // instancia del modelo de oficinas
    public function __construct() { $this->model = new oficinas(); } // crea el modelo una vez por request

    // Valida el formato de los datos de una oficina recibidos por POST: id_edificio
    // numérico, código/nombre no vacíos, piso y capacidad numéricos. No toca la BD.
    private function validarOficina(array $post): array {
        $errores = []; // acumulador de errores, clave = campo, valor = mensaje

        $id_edificio = $post['id_edificio'] ?? ''; // id del edificio al que pertenece la oficina
        $codigo      = trim($post['codigo_oficina'] ?? ''); // código único de la oficina, sin espacios extremos
        $nombre      = trim($post['nombre_oficina'] ?? ''); // nombre visible de la oficina
        $piso        = $post['piso'] ?? ''; // número de piso donde está la oficina
        $capacidad   = $post['capacidad'] ?? ''; // capacidad máxima de personas

        if ($id_edificio === '' || !is_numeric($id_edificio)) { // vacío o no numérico
            $errores['id_edificio'] = 'Selecciona un edificio.'; // mensaje de error para ese campo
        }
        if ($codigo === '') $errores['codigo_oficina'] = 'El código de la oficina es obligatorio.'; // código vacío
        if ($nombre === '') $errores['nombre_oficina'] = 'El nombre de la oficina es obligatorio.'; // nombre vacío

        if ($piso === '' || !is_numeric($piso)) { // piso vacío o no numérico
            $errores['piso'] = 'El piso debe ser numérico.';
        }
        if ($capacidad === '' || !is_numeric($capacidad) || intval($capacidad) < 1) { // capacidad inválida o menor a 1
            $errores['capacidad'] = 'La capacidad debe ser un entero mayor a 0.';
        }

        return $errores; // array vacío = sin errores, formulario válido
    }

    // action=1: lista todas las oficinas activas.
    public function listOficinas() {
        echo json_encode($this->model->listOficinas());
    }

    // action=2: trae una oficina por id.
    public function getOficina() {
        echo json_encode($this->model->getOficina($_POST['id_oficina']));
    }

    // action=3: valida y crea una oficina nueva.
    public function saveOficina() {
        $errores = $this->validarOficina($_POST); // valida formato de los campos recibidos
        if (!empty($errores)) { // hay errores de validación, no llega al modelo
            echo json_encode(['success' => false, 'message' => reset($errores), 'errores' => $errores]);
            return;
        }
        // FIX: parsea el equipamiento aquí en el controller y lo pasa al modelo
        $proyector = filter_var($_POST['tiene_proyector'] ?? false, FILTER_VALIDATE_BOOLEAN); // normaliza checkbox a bool real
        $internet  = filter_var($_POST['tiene_internet']  ?? false, FILTER_VALIDATE_BOOLEAN);
        $ac        = filter_var($_POST['tiene_ac']        ?? false, FILTER_VALIDATE_BOOLEAN);
        $otros     = trim($_POST['equipamiento_otro'] ?? ''); // texto libre de equipamiento adicional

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
            $otros ?: null // null si quedó vacío después de trim
        ));
    }

    // action=4: valida y actualiza una oficina existente.
    public function updateOficina() {
        $errores = $this->validarOficina($_POST);
        if (!empty($errores)) {
            echo json_encode(['success' => false, 'message' => reset($errores), 'errores' => $errores]);
            return;
        }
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

    // action=5: desactiva una oficina (y sus espacios en cascada).
    public function deleteOficina() {
        echo json_encode($this->model->deleteOficina($_POST['id_oficina']));
    }

    // action=6: lista oficinas de un edificio (para select dependiente).
    public function listOficinasPorEdificio() {
        echo json_encode($this->model->listOficinasPorEdificio($_POST['id_edificio']));
    }

    // action=7: lista oficinas con todos sus espacios y estado visual.
    public function listOficinasConEspacios() {
        echo json_encode($this->model->listOficinasConEspacios());
    }

    // action=8: lista los espacios de una oficina específica.
    public function getEspaciosDeOficina() {
        echo json_encode($this->model->getEspaciosDeOficina($_POST['id_oficina']));
    }

}

$obj = new oficinasController(); // instancia el controller

if (isset($_POST['action'])) { // solo despacha si vino un action en el POST
    switch (intval($_POST['action'])) { // enrutamiento manual por número de acción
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