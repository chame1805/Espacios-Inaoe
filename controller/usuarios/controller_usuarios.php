<?php
session_start();
require_once '../../model/usuarios/model_usuarios.php';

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
        $this->usuarios = new usuarios();
        echo json_encode($this->usuarios->getUserInfoById($_POST['id_usuario']));
    }

    public function updatePassword()
    {
        $this->usuarios = new usuarios();
        $ok = $this->usuarios->updatePassword($_POST["id_usuario"], $_POST["currentPassword"], $_POST["newPassword"]);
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

if (isset($_GET['action']) && $_GET['action'] === 'confirm_email') {
    session_start();
    $obj = new usuariosController();
    $obj->confirmEmailChange();
    return;
}

$obj = new usuariosController();

if (isset($_GET["action"])) {
    if (intval($_GET["action"]) === 11) {
        $obj->getMyInfo();
        return;
    }
}

if (isset($_POST["action"])) {
    switch (intval($_POST["action"])) {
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
