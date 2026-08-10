<?php
require_once __DIR__ . '/../../bootstrap.php'; // autoload + variables de entorno
require_once __DIR__ . '/../../model/usuarios/model_usuarios.php'; // clase de acceso a datos de usuarios

\Auth::bootstrap(); // asegura que la sesión esté iniciada (el require de login/rol se aplica más abajo, después de la ruta especial de confirm_email)

// Controlador HTTP del módulo "usuarios": administración de cuentas de alumnos y autogestión del propio perfil.
class usuariosController
{
    private $usuarios; // instancia del modelo de usuarios, creada por cada método (no en el constructor)

    // Lista blanca de niveles académicos permitidos.
    private $nivelesValidos = ['maestria', 'doctorado', 'especialidad'];

    public function __construct() {}

    // Valida los datos para crear un usuario nuevo (incluye password obligatoria).
    // El modelo se queda solo con los checks que dependen de la BD (duplicados).
    private function validarSaveUser(array $post): array
    {
        $errores = []; // acumulador de errores por campo

        $nombre    = trim($post['nombre'] ?? ''); // nombre del usuario
        $correo    = trim($post['correo'] ?? ''); // correo institucional
        $matricula = trim($post['matricula'] ?? ''); // matrícula
        $id_rol    = trim((string)($post['id_rol'] ?? '')); // rol asignado, forzado a string
        $password  = (string)($post['password'] ?? ''); // contraseña, forzada a string
        $nivel     = strtolower(trim($post['nivel_academico'] ?? '')); // nivel normalizado a minúsculas

        if ($nombre === '')    $errores['nombre']    = 'El nombre es obligatorio.'; // nombre vacío
        if ($matricula === '') $errores['matricula'] = 'La matrícula es obligatoria.'; // matrícula vacía
        if ($id_rol === '')    $errores['id_rol']    = 'Selecciona un rol.'; // rol vacío
        if ($password === '')  $errores['password']  = 'La contraseña es obligatoria.'; // password vacía

        if ($correo === '') { // correo no proporcionado
            $errores['correo'] = 'El correo institucional es obligatorio.';
        } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) { // formato de correo inválido
            $errores['correo'] = 'Correo institucional inválido.';
        }

        if ($nivel !== '' && !in_array($nivel, $this->nivelesValidos, true)) { // nivel dado pero fuera de whitelist
            $errores['nivel_academico'] = 'Nivel académico inválido.';
        }

        return $errores; // array vacío = formulario válido
    }

    // Valida los datos para actualizar un usuario existente (misma regla que crear, pero sin exigir password).
    private function validarUpdateUser(array $post): array
    {
        $errores = $this->validarSaveUser($post); // reutiliza las mismas reglas
        unset($errores['password']); // al actualizar no es obligatorio cambiar la contraseña
        return $errores;
    }

    // Valida los datos cuando el propio usuario edita su perfil ("mis datos").
    private function validarMisDatos(array $post): array
    {
        $errores = []; // acumulador de errores por campo

        $nombre    = trim($post['nombre'] ?? ''); // nombre del usuario
        $matricula = trim($post['matricula'] ?? ''); // matrícula
        $correo    = trim($post['correo'] ?? ''); // correo institucional
        $nivel     = strtolower(trim($post['nivel_academico'] ?? '')); // nivel normalizado

        if ($nombre === '')    $errores['nombre']    = 'El nombre es obligatorio.'; // nombre vacío
        if ($matricula === '') $errores['matricula'] = 'La matrícula es obligatoria.'; // matrícula vacía

        if ($correo === '') { // correo no proporcionado
            $errores['correo'] = 'El correo institucional es obligatorio.';
        } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) { // formato inválido
            $errores['correo'] = 'Correo institucional inválido.';
        }

        if ($nivel !== '' && !in_array($nivel, $this->nivelesValidos, true)) { // nivel dado pero inválido
            $errores['nivel_academico'] = 'Nivel académico inválido.';
        }

        return $errores; // array vacío = formulario válido
    }

    // GET action=11: trae los datos del usuario en sesión (para su propia vista de cuenta).
    public function getMyInfo()
    {
        if (!isset($_SESSION['id_usuario'])) { // guarda extra aunque ya pasó por requireLoginJson más abajo
            echo json_encode(["error" => "No autenticado"]);
            return;
        }
        $this->usuarios = new usuarios();
        echo json_encode($this->usuarios->getUserInfo($_SESSION['id_usuario']));
    }

    // action=1 (admin): lista todos los alumnos.
    public function listUser()
    {
        $this->usuarios = new usuarios();
        echo json_encode($this->usuarios->listUser());
    }

    // action=2 (admin): trae info de un usuario por id recibido en POST.
    public function getUserInfo()
    {
        if (!isset($_POST["id_usuario"])) { // falta el parámetro requerido
            echo json_encode(["status" => "error", "message" => "Parámetro no recibido."]);
            return;
        }
        $this->usuarios = new usuarios();
        echo json_encode($this->usuarios->getUserInfo($_POST["id_usuario"]));
    }

    // action=6: trae datos para editar; un no-admin solo puede pedir los suyos propios (ignora el id que mande).
    public function getUserInfoById()
    {
        // Un usuario no-admin solo puede leer su propia información,
        // sin importar qué id_usuario mande el cliente.
        $id = (($_SESSION['rol'] ?? '') === 'admin')
            ? intval($_POST['id_usuario'] ?? 0) // admin: puede pedir cualquier id
            : intval($_SESSION['id_usuario'] ?? 0); // no-admin: siempre su propio id de sesión

        $this->usuarios = new usuarios();
        echo json_encode($this->usuarios->getUserInfoById($id));
    }

    // action=3: cambia la propia contraseña, verificando la actual; siempre sobre el usuario en sesión.
    public function updatePassword()
    {
        // Cambiar la propia contraseña (con verificación de la actual) siempre es
        // sobre la sesión activa, sin importar el rol ni el id_usuario que mande el cliente.
        // Para que un admin cambie la contraseña de OTRO usuario existe updatePasswordWithoutCheck().
        $id = intval($_SESSION['id_usuario'] ?? 0);

        $this->usuarios = new usuarios();
        $ok = $this->usuarios->updatePassword($id, $_POST["currentPassword"], $_POST["newPassword"]);
        echo json_encode($ok ? ['success' => true] : ['success' => false, 'msg' => 'Contraseña actual incorrecta.']);
    }

    // action=7 (admin): cambia la contraseña de OTRO usuario, sin pedir la actual.
    public function updatePasswordWithoutCheck()
    {
        $this->usuarios = new usuarios();
        echo json_encode($this->usuarios->updatePasswordWithoutCheck($_POST['id_usuario'], $_POST['new_password']));
    }

    // action=5 (admin): elimina un usuario por completo (hard delete).
    public function deleteUser()
    {
        $this->usuarios = new usuarios();
        echo json_encode($this->usuarios->deleteUser($_POST['id_usuario']));
    }

    // action=8 (admin): lista los roles disponibles (para selects).
    public function listRoles()
    {
        $this->usuarios = new usuarios();
        echo json_encode($this->usuarios->listRoles());
    }

    // action=9: lista programas académicos, opcionalmente filtrados por nivel.
    public function listProgramas()
    {
        $this->usuarios = new usuarios();
        $nivel = $_POST['nivel'] ?? null;
        echo json_encode($this->usuarios->listProgramas($nivel));
    }

    // action=10 (admin): valida y crea un usuario nuevo (ya activo, sin flujo de correo).
    public function saveUser()
    {
        $errores = $this->validarSaveUser($_POST);
        if (!empty($errores)) { // hay errores de validación, no llega al modelo
            echo json_encode(['success' => false, 'message' => reset($errores), 'errores' => $errores]);
            return;
        }
        $this->usuarios = new usuarios();
        $r = $this->usuarios->saveUser(
            $_POST["nombre"], $_POST["correo"], $_POST["matricula"],
            $_POST["id_rol"], $_POST["id_programa"] ?? null,
            $_POST["telefono"] ?? '',
            $_POST["password"],
            $_POST["nivel_academico"] ?? null,
            $_POST["fecha_ingreso"] ?? null
        );
        echo json_encode($r);
    }

    // action=12 (admin): valida y actualiza un usuario existente.
    public function updateUser()
    {
        $errores = $this->validarUpdateUser($_POST);
        if (!empty($errores)) {
            echo json_encode(['success' => false, 'message' => reset($errores), 'errores' => $errores]);
            return;
        }
        $this->usuarios = new usuarios();
        echo json_encode($this->usuarios->updateUser(
            $_POST["id_usuario"], $_POST["nombre"], $_POST["correo"], $_POST["matricula"],
            $_POST["id_rol"], $_POST["id_programa"] ?? null,
            $_POST["telefono"] ?? '',
            $_POST["nivel_academico"] ?? null,
            $_POST["fecha_ingreso"] ?? null
        ));
    }

    // action=13 (admin): activa manualmente la cuenta de un alumno (sin pasar por el correo de activación).
    public function activateUserByAdmin()
    {
        $this->usuarios = new usuarios();
        echo json_encode($this->usuarios->activateUserByAdmin($_POST['id_usuario']));
    }

    // action=14: el propio alumno actualiza sus datos; si cambia el correo, queda pendiente de confirmación.
    public function updateMisDatos()
    {
        if (!isset($_SESSION['id_usuario'])) { // guarda extra, aunque ya pasó por requireLoginJson
            echo json_encode(['success' => false, 'message' => 'No autenticado']);
            return;
        }
        $errores = $this->validarMisDatos($_POST);
        if (!empty($errores)) {
            echo json_encode(['success' => false, 'message' => reset($errores), 'errores' => $errores]);
            return;
        }
        $this->usuarios = new usuarios();
        echo json_encode($this->usuarios->updateMisDatos(
            $_SESSION['id_usuario'], // siempre sobre el propio usuario en sesión, no un id arbitrario del POST
            $_POST['nombre']          ?? '',
            $_POST['matricula']       ?? '',
            $_POST['correo']          ?? '',
            $_POST['telefono']        ?? '',
            $_POST['nivel_academico'] ?? '',
            $_POST['id_programa']     ?? '',
            $_POST['fecha_ingreso']   ?? ''
        ));
    }

    // GET action=confirm_email: confirma el cambio de correo pendiente a partir del token del enlace.
    public function confirmEmailChange()
    {
        $this->usuarios = new usuarios();
        $result = $this->usuarios->confirmEmailChange($_GET['token'] ?? '');

        $base = app_base_url();

        if ($result['success']) { // redirige al perfil con el resultado en la URL (es un link que se abre en el navegador, no responde JSON)
            header('Location: ' . $base . '/view/perfil/perfil.php?email_confirmado=1');
        } else {
            header('Location: ' . $base . '/view/perfil/perfil.php?email_error=' . urlencode($result['message']));
        }
        exit;
    }
}

// Enlace de confirmación de correo: llega desde el correo del usuario, sin sesión activa.
if (isset($_GET['action']) && $_GET['action'] === 'confirm_email') { // se resuelve ANTES de exigir sesión, porque el usuario llega desde su correo sin estar logueado
    $obj = new usuariosController();
    $obj->confirmEmailChange();
    return;
}

\Auth::requireLoginJson(); // a partir de aquí, todo lo demás sí exige sesión activa

$obj = new usuariosController(); // instancia el controller

if (isset($_GET["action"])) { // única ruta por GET además de confirm_email: "mi info" del usuario en sesión
    if (intval($_GET["action"]) === 11) {
        $obj->getMyInfo();
        return;
    }
}

// Acciones de administración de usuarios: solo admin.
$adminOnlyActions = [1, 2, 5, 7, 8, 10, 12, 13]; // subconjunto de acciones que además exigen rol admin

if (isset($_POST["action"])) { // enrutamiento manual por número de acción
    $action = intval($_POST["action"]);

    if (in_array($action, $adminOnlyActions, true)) { // corta con 403 si la acción es admin-only y el usuario no lo es
        \Auth::requireRoleJson('admin');
    }

    switch ($action) {
        case 1:  $obj->listUser();                break;
        case 2:  $obj->getUserInfo();              break;
        case 3:  $obj->updatePassword();           break;
        case 5:  $obj->deleteUser();               break;
        case 6:  $obj->getUserInfoById();           break;
        case 7:  $obj->updatePasswordWithoutCheck(); break;
        case 8:  $obj->listRoles();                break;
        case 9:  $obj->listProgramas();            break;
        case 10: $obj->saveUser();                 break;
        case 12: $obj->updateUser();               break;
        case 13: $obj->activateUserByAdmin();      break;
        case 14: $obj->updateMisDatos();           break;
    }
}
