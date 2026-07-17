<?php
ini_set('display_errors', '1');
ini_set('log_errors', '1');
ini_set('error_log', '/tmp/php_errors.log');
error_reporting(E_ALL);
    require_once '../../vendor/autoload.php';
    Dotenv\Dotenv::createImmutable(dirname(__DIR__, 2))->safeLoad();
    require_once '../../model/signin/model_login.php';

    class loginController{
    	private $login;

    	public function __construct(){
        	$this->login = new login(); // ✅ FIX: era $this->challenges
    	}

    	public function loginUser(){
    		$this->login = new login();
	      	$data = $this->login->loginUser($_POST["username"], $_POST["password"]);
	      	echo $data;
		}

		public function activateAccount(){
			$this->login = new login();
			$result = $this->login->activateAccount($_GET['token'] ?? '');

			$base = $_ENV['APP_BASE_URL'] ?? getenv('APP_BASE_URL') ?? '';
			if (!$base) {
				$envFile = __DIR__ . '/../../.env';
				if (file_exists($envFile)) {
					foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
						if (strpos(trim($line), '#') === 0) continue;
						[$key, $val] = array_pad(explode('=', $line, 2), 2, '');
						if (trim($key) === 'APP_BASE_URL') { $base = trim($val); break; }
					}
				}
			}
			$base = rtrim($base, '/');

			if ($result['success']) {
				header('Location: ' . $base . '/index.php?activation=success');
			} else {
				header('Location: ' . $base . '/index.php?activation=error');
			}
			exit;
		}

		public function requestPasswordReset(){
			$this->login = new login();
			$result = $this->login->requestPasswordReset($_POST['correo'] ?? '');
			echo json_encode($result);
		}

		public function resetPassword(){
			$this->login = new login();
			$result = $this->login->resetPassword($_POST['token'] ?? '', $_POST['new_password'] ?? '');
			echo json_encode($result);
		}

		public function logOut(){
			$_SESSION = array();
			if (ini_get("session.use_cookies")) {
				$params = session_get_cookie_params();
				setcookie(session_name(), '', time() - 42000,
					$params["path"], $params["domain"],
					$params["secure"], $params["httponly"]
				);
			}

    		if (session_status() === PHP_SESSION_ACTIVE) {
    			session_destroy();
    		}
		}

		private function verifyCaptcha($token){
			$secret = $_ENV['RECAPTCHA_SECRET_KEY'] ?? getenv('RECAPTCHA_SECRET_KEY') ?: '';
			if ($secret === '' || $token === '') {
				return false;
			}

			$ch = curl_init('https://www.google.com/recaptcha/api/siteverify');
			curl_setopt($ch, CURLOPT_POST, true);
			curl_setopt($ch, CURLOPT_POSTFIELDS, ['secret' => $secret, 'response' => $token]);
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_TIMEOUT, 10);
			$response = curl_exec($ch);

			$data = $response ? json_decode($response, true) : null;
			return $data && !empty($data['success']);
		}

		public function registerAlumno(){
			if (!$this->verifyCaptcha($_POST['captcha'] ?? '')) {
				echo json_encode(['success' => false, 'message' => 'Verificación de "no soy un robot" inválida o expirada. Inténtalo de nuevo.']);
				return;
			}

			$this->login = new login();
			$result = $this->login->registerAlumno(
				$_POST['nombre'] ?? '',
				$_POST['apellidos'] ?? '',
				$_POST['correo'] ?? '',
				$_POST['matricula'] ?? '',
				$_POST['grado_en_curso'] ?? 0,
				$_POST['programa'] ?? '',
				$_POST['ingreso'] ?? '',
				$_POST['password'] ?? '',
				$_POST['telefono'] ?? ''
			);
			echo json_encode($result);
		}
    }

    $obj = new loginController();

	if (isset($_POST["action"])){
	    if ($_POST["action"]==1){
	     	$obj->loginUser();
	    }else if ($_POST["action"]==2){
	     	$obj->logOut();
	    }else if ($_POST["action"]==3){
	    	$obj->registerAlumno();
	    }else if ($_POST["action"]==5){
	    	$obj->requestPasswordReset();
	    }else if ($_POST["action"]==6){
	    	$obj->resetPassword();
	    }
	}

	if (isset($_GET['action']) && intval($_GET['action']) === 4) {
		$obj->activateAccount();
	}
?>