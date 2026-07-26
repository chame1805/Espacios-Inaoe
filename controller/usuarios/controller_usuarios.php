<?php
require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../model/usuarios/model_usuarios.php';

\Auth::bootstrap();

class usuariosController
{
    private $usuarios;

    public function __construct() {}

    public function getMyInfo()
    {
        if (!isset($_SESSION['id_usuario'])) {
            echo json_encode(["error" => "No autenticado"]);
            return;
        }
        $this->usuarios = new usuarios();
        echo json_encode($this->usuarios->getUserInfo($_SESSION['id_usuario']));
    }

    public function listUser()
    {
        $this->usuarios = new usuarios();
        echo json_encode($this->usuarios->listUser());
    }

    public function getUserInfo()
    {
        if (!isset($_POST["id_usuario"])) {
            echo json_encode(["status" => "error", "message" => "Parámetro no recibido."]);
            return;
        }
        $this->usuarios = new usuarios();
        echo json_encode($this->usuarios->getUserInfo($_POST["id_usuario"]));
    }

    public function getUserInfoById()
    {
        // Un usuario no-admin solo puede leer su propia información,
        // sin importar qué id_usuario mande el cliente.
        $id = (($_SESSION['rol'] ?? '') === 'admin')
            ? intval($_POST['id_usuario'] ?? 0)
            : intval($_SESSION['id_usuario'] ?? 0);

        $this->usuarios = new usuarios();
        echo json_encode($this->usuarios->getUserInfoById($id));
    }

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

    public function updatePasswordWithoutCheck()
    {
        $this->usuarios = new usuarios();
        echo json_encode($this->usuarios->updatePasswordWithoutCheck($_POST['id_usuario'], $_POST['new_password']));
    }

    public function deleteUser()
    {
        $this->usuarios = new usuarios();
        echo json_encode($this->usuarios->deleteUser($_POST['id_usuario']));
    }

    public function listRoles()
    {
        $this->usuarios = new usuarios();
        echo json_encode($this->usuarios->listRoles());
    }

    public function listProgramas()
    {
        $this->usuarios = new usuarios();
        $nivel = $_POST['nivel'] ?? null;
        echo json_encode($this->usuarios->listProgramas($nivel));
    }

    public function saveUser()
    {
        $this->usuarios = new usuarios();
        $r = $this->usuarios->saveUser(
            $_POST["nombre"], $_POST["correo"], $_POST["matricula"],
            $_POST["id_rol"], $_POST["id_programa"] ?? null,
            $_POST["telefono"] ?? '', $_POST["generacion"] ?? '',
            $_POST["password"],
            $_POST["nivel_academico"] ?? null,
            $_POST["fecha_ingreso"] ?? null,
            $_POST["semestre_actual"] ?? 1,
            $_POST["tutor_id"] ?? null
        );
        echo json_encode($r);
    }

    public function updateUser()
    {
        $this->usuarios = new usuarios();
        echo json_encode($this->usuarios->updateUser(
            $_POST["id_usuario"], $_POST["nombre"], $_POST["correo"], $_POST["matricula"],
            $_POST["id_rol"], $_POST["id_programa"] ?? null,
            $_POST["telefono"] ?? '', $_POST["generacion"] ?? '',
            $_POST["nivel_academico"] ?? null,
            $_POST["fecha_ingreso"] ?? null,
            $_POST["semestre_actual"] ?? 1,
            $_POST["tutor_id"] ?? null
        ));
    }

    public function activateUserByAdmin()
    {
        $this->usuarios = new usuarios();
        echo json_encode($this->usuarios->activateUserByAdmin($_POST['id_usuario']));
    }

    public function updateMisDatos()
    {
        if (!isset($_SESSION['id_usuario'])) {
            echo json_encode(['success' => false, 'message' => 'No autenticado']);
            return;
        }
        $this->usuarios = new usuarios();
        echo json_encode($this->usuarios->updateMisDatos(
            $_SESSION['id_usuario'],
            $_POST['nombre']          ?? '',
            $_POST['matricula']       ?? '',
            $_POST['correo']          ?? '',
            $_POST['telefono']        ?? '',
            $_POST['nivel_academico'] ?? '',
            $_POST['id_programa']     ?? '',
            $_POST['fecha_ingreso']   ?? ''
        ));
    }

    public function confirmEmailChange()
    {
        $this->usuarios = new usuarios();
        $result = $this->usuarios->confirmEmailChange($_GET['token'] ?? '');

        $base = $_ENV['APP_BASE_URL'] ?? getenv('APP_BASE_URL') ?? '';
        if (!$base) {
            $envFile = __DIR__ . '/../../.env';
            if (file_exists($envFile)) {
                foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                    if (strpos(trim($line), '#') === 0) continue;
                    [$k, $v] = array_pad(explode('=', $line, 2), 2, '');
                    if (trim($k) === 'APP_BASE_URL') { $base = trim($v); break; }
                }
            }
        }
        $base = rtrim($base, '/');

        if ($result['success']) {
            header('Location: ' . $base . '/view/perfil/perfil.php?email_confirmado=1');
        } else {
            header('Location: ' . $base . '/view/perfil/perfil.php?email_error=' . urlencode($result['message']));
        }
        exit;
    }
}

// Enlace de confirmación de correo: llega desde el correo del usuario, sin sesión activa.
if (isset($_GET['action']) && $_GET['action'] === 'confirm_email') {
    $obj = new usuariosController();
    $obj->confirmEmailChange();
    return;
}

\Auth::requireLoginJson();

$obj = new usuariosController();

if (isset($_GET["action"])) {
    if (intval($_GET["action"]) === 11) {
        $obj->getMyInfo();
        return;
    }
}

// Acciones de administración de usuarios: solo admin.
$adminOnlyActions = [1, 2, 5, 7, 8, 10, 12, 13];

if (isset($_POST["action"])) {
    $action = intval($_POST["action"]);

    if (in_array($action, $adminOnlyActions, true)) {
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
