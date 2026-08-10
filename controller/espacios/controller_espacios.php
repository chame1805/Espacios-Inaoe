<?php
ini_set('display_errors', '0'); // no mostrar errores PHP en la respuesta (evita romper el JSON)
error_reporting(0); // silencia warnings/notices en la salida
header('Content-Type: application/json; charset=utf-8'); // toda la respuesta de este endpoint es JSON
require_once __DIR__ . '/../../bootstrap.php'; // autoload + variables de entorno
require_once '../../model/espacios/model_espacios.php'; // clase de acceso a datos de espacios
require_once '../../model/solicitudes/model_solicitudes.php'; // se reutiliza para limpiar asignaciones vencidas

\Auth::bootstrap(); // asegura que la sesión esté iniciada
\Auth::requireLoginJson(); // corta con 401 si no hay sesión activa

// Controlador HTTP del módulo "espacios": CRUD de espacios y estadísticas/dashboard relacionadas.
class espaciosController {
    private $model; // instancia del modelo de espacios
    private $modelSolicitudes; // instancia del modelo de solicitudes (solo para el side-effect de limpieza)

    // Lista blanca de tipos de espacio permitidos (debe reflejar el ENUM tipo_espacio_enum de la BD).
    private $tiposValidos = [
        'cubiculo', 'aula', 'laboratorio', 'auditorio', 'sala_reuniones', 'biblioteca', 'otro'
    ];

    // Lista blanca de estados permitidos (debe reflejar el ENUM estado_espacio de la BD).
    private $estadosValidos = ['disponible', 'ocupado', 'mantenimiento', 'reservado'];

    public function __construct() {
        $this->model            = new espacios();
        $this->modelSolicitudes = new solicitudes();
        $this->modelSolicitudes->limpiarAsignacionesVencidas(); // vence asignaciones caducadas en cada carga (respaldo del cron)
    }

    // Valida el formato de los datos de un espacio recibidos por POST: ids numéricos,
    // código/nombre no vacíos, piso y capacidad numéricos, y tipo/estado contra las
    // whitelists de los ENUM de Postgres. No toca la BD.
    private function validarEspacio(array $post): array {
        $errores = []; // acumulador de errores por campo

        $id_edificio = $post['id_edificio'] ?? ''; // edificio al que pertenece el espacio
        $id_oficina  = $post['id_oficina'] ?? '';  // oficina a la que pertenece el espacio
        $codigo      = trim($post['codigo_espacio'] ?? ''); // código único del espacio
        $nombre      = trim($post['nombre_espacio'] ?? ''); // nombre visible del espacio
        $piso        = $post['piso'] ?? ''; // piso donde está el espacio
        $capacidad   = $post['capacidad'] ?? ''; // capacidad máxima de personas
        $tipo        = strtolower(trim($post['tipo_espacio'] ?? '')); // tipo normalizado a minúsculas
        $estado      = strtolower(trim($post['estado_actual'] ?? '')); // estado normalizado a minúsculas

        if ($id_edificio === '' || !is_numeric($id_edificio)) { // edificio vacío o no numérico
            $errores['id_edificio'] = 'Selecciona un edificio.';
        }
        if ($id_oficina === '' || !is_numeric($id_oficina)) { // oficina vacía o no numérica
            $errores['id_oficina'] = 'Selecciona una oficina.';
        }
        if ($codigo === '') $errores['codigo_espacio'] = 'El código del espacio es obligatorio.'; // código vacío
        if ($nombre === '') $errores['nombre_espacio'] = 'El nombre del espacio es obligatorio.'; // nombre vacío

        if ($piso === '' || !is_numeric($piso)) { // piso vacío o no numérico
            $errores['piso'] = 'El piso debe ser numérico.';
        }
        if ($capacidad === '' || !is_numeric($capacidad) || intval($capacidad) < 1) { // capacidad inválida
            $errores['capacidad'] = 'La capacidad debe ser un entero mayor a 0.';
        }

        if (!in_array($tipo, $this->tiposValidos, true)) { // tipo fuera de la whitelist (comparación estricta)
            $errores['tipo_espacio'] = 'Tipo de espacio inválido.';
        }
        if (!in_array($estado, $this->estadosValidos, true)) { // estado fuera de la whitelist
            $errores['estado_actual'] = 'Estado inválido.';
        }

        return $errores; // array vacío = formulario válido
    }

    // action=1: lista todos los espacios activos con su estado visual.
    public function listEspacios() {
        echo json_encode($this->model->listEspacios());
    }

    // action=2: trae un espacio por id.
    public function getEspacio() {
        echo json_encode($this->model->getEspacio($_POST['id_espacio']));
    }

    // action=3: valida y crea un espacio nuevo.
    public function saveEspacio() {
        $errores = $this->validarEspacio($_POST); // valida formato de los campos
        if (!empty($errores)) { // hay errores, no llega al modelo
            echo json_encode(['success' => false, 'error' => reset($errores), 'errores' => $errores]);
            return;
        }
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
        } catch (Throwable $e) { // atrapa cualquier error inesperado del modelo (p. ej. tipo de dato incorrecto) para no romper la respuesta JSON
            $data = ['success' => false, 'error' => $e->getMessage()];
        }
        echo json_encode($data);
    }

    // action=4: valida y actualiza un espacio existente.
    public function updateEspacio() {
        $errores = $this->validarEspacio($_POST);
        if (!empty($errores)) {
            echo json_encode(['success' => false, 'error' => reset($errores), 'errores' => $errores]);
            return;
        }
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
        } catch (Throwable $e) { // atrapa cualquier error inesperado del modelo
            $data = ['success' => false, 'error' => $e->getMessage()];
        }
        echo json_encode($data);
    }

    // action=5: desactiva un espacio (y cancela sus asignaciones/solicitudes activas).
    public function deleteEspacio() {
        echo json_encode($this->model->deleteEspacio($_POST['id_espacio']));
    }

    // action=6: estadísticas de espacios por estado.
    public function statsEspacios() {
        echo json_encode($this->model->statsEspacios());
    }

    // action=7: lista edificios activos (para selects).
    public function listEdificios() {
        echo json_encode($this->model->listEdificios());
    }

    // action=10: lista todas las oficinas activas (para selects).
    public function listOficinas() {
        echo json_encode($this->model->listOficinas());
    }

    // action=11: lista las oficinas de un edificio específico (select dependiente).
    public function listOficinasPorEdificio() {
        echo json_encode($this->model->listOficinasPorEdificio($_POST['id_edificio']));
    }

    // action=8: estadísticas generales para el dashboard.
    public function dashboardStats() {
        echo json_encode($this->model->dashboardStats());
    }

    // action=9: últimas reservaciones para la tabla de actividad reciente.
    public function reservacionesRecientes() {
        echo json_encode($this->model->reservacionesRecientes());
    }

}

$obj = new espaciosController(); // instancia el controller (el constructor ya limpia asignaciones vencidas)

if (isset($_POST['action'])) { // enrutamiento manual por número de acción
    switch (intval($_POST['action'])) {
        case 1:  $obj->listEspacios();               break;
        case 2:  $obj->getEspacio();                 break;
        case 3:  $obj->saveEspacio();                break;
        case 4:  $obj->updateEspacio();               break;
        case 5:  $obj->deleteEspacio();               break;
        case 6:  $obj->statsEspacios();               break;
        case 7:  $obj->listEdificios();               break;
        case 8:  $obj->dashboardStats();              break;
        case 9:  $obj->reservacionesRecientes();      break;
        case 10: $obj->listOficinas();                break;
        case 11: $obj->listOficinasPorEdificio();     break;
    }
}
?>
