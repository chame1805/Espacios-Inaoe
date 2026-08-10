<?php
ini_set('display_errors', '1'); // en este controller SÍ se muestran errores (a diferencia de los demás)
ini_set('log_errors', '1'); // además de mostrarlos, los registra en archivo
ini_set('error_log', '/tmp/php_errors.log'); // ruta del log de errores
error_reporting(E_ALL); // reporta absolutamente todos los niveles de error
    require_once __DIR__ . '/../../bootstrap.php'; // autoload + variables de entorno
    require_once __DIR__ . '/../../model/signin/model_login.php'; // clase de acceso a datos de login/registro

    // Controlador HTTP del módulo de login: autenticación, logout, registro de alumno, activación y recuperación de contraseña.
    class loginController{
    	private $login; // instancia del modelo de login

    	// Lista blanca de grados académicos permitidos en el registro.
    	private $gradosValidos = ['maestria', 'doctorado', 'especialidad'];

    	public function __construct(){
        	$this->login = new login(); // ✅ FIX: era $this->challenges
    	}

    	// Comprueba que la contraseña tenga al menos 8 caracteres, 1 mayúscula, 1 minúscula y 1 número. No toca la BD.
    	private function validarPasswordPolicy(string $password): bool {
    		return preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/', $password) === 1; // 1 = hubo coincidencia
    	}

    	// Valida el formato de los datos del registro de un alumno nuevo: campos requeridos,
    	// formato de correo, política de contraseña y whitelist de grado. No toca la BD.
    	private function validarRegistro(array $post): array {
    		$errores = []; // acumulador de errores por campo

    		$nombre    = trim($post['nombre'] ?? ''); // nombre completo del alumno (el formulario usa un solo campo)
    		$correo    = trim($post['correo'] ?? ''); // correo institucional
    		$matricula = trim($post['matricula'] ?? ''); // matrícula del alumno
    		$grado     = strtolower(trim($post['grado_en_curso'] ?? '')); // grado normalizado a minúsculas
    		$programa  = trim($post['programa'] ?? ''); // programa académico
    		$ingreso   = trim($post['ingreso'] ?? ''); // fecha de ingreso
    		$password  = (string)($post['password'] ?? ''); // contraseña elegida, forzada a string
    		$telefono  = trim($post['telefono'] ?? ''); // teléfono de contacto

    		if ($nombre === '')    $errores['nombre']    = 'El nombre completo es obligatorio.'; // nombre vacío
    		if ($matricula === '') $errores['matricula'] = 'La matrícula es obligatoria.'; // matrícula vacía
    		if ($programa === '')  $errores['programa']  = 'Selecciona un programa.'; // programa vacío
    		if ($ingreso === '')   $errores['ingreso']   = 'La fecha de ingreso es obligatoria.'; // fecha vacía
    		if ($telefono === '')  $errores['telefono']  = 'El teléfono es obligatorio.'; // teléfono vacío

    		if ($correo === '') { // correo no proporcionado
    			$errores['correo'] = 'El correo institucional es obligatorio.';
    		} elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) { // correo con formato inválido
    			$errores['correo'] = 'Correo institucional inválido.';
    		}

    		if (!in_array($grado, $this->gradosValidos, true)) { // grado fuera de la whitelist
    			$errores['grado_en_curso'] = 'Grado inválido.';
    		}

    		if (!$this->validarPasswordPolicy($password)) { // contraseña no cumple la política
    			$errores['password'] = 'La contraseña no cumple con el formato requerido (mín. 8 caracteres, 1 mayúscula, 1 minúscula, 1 número).';
    		}

    		return $errores; // array vacío = formulario válido
    	}

    	// action=1: valida CSRF y credenciales, abre sesión si son correctas.
    	public function loginUser(){
    		\Auth::bootstrap(); // asegura que la sesión esté iniciada antes de leer/escribir en ella
    		if (!\Auth::verifyCsrf($_POST['csrf_token'] ?? null)) { // el token CSRF no coincide con el de la sesión
    			echo json_encode(['success' => false, 'code' => 'CSRF_INVALID', 'message' => 'Sesión expirada, recarga la página e intenta de nuevo.']);
    			return;
    		}
    		$this->login = new login();
	      	$data = $this->login->loginUser($_POST["username"], $_POST["password"]); // ya viene serializado como JSON string
	      	echo $data;
		}

		// GET action=4: activa la cuenta a partir del token del correo, y redirige con el resultado.
		public function activateAccount(){
			$this->login = new login();
			$result = $this->login->activateAccount($_GET['token'] ?? '');

			$base = app_base_url();

			if ($result['success']) { // redirige a la pantalla de login con el estado en la URL (no responde JSON, es un link que se abre en el navegador)
				header('Location: ' . $base . '/index.php?activation=success');
			} else {
				header('Location: ' . $base . '/index.php?activation=error');
			}
			exit;
		}

		// action=5: genera y envía el link de recuperación de contraseña (respuesta genérica por seguridad).
		public function requestPasswordReset(){
			$this->login = new login();
			$result = $this->login->requestPasswordReset($_POST['correo'] ?? '');
			echo json_encode($result);
		}

		// action=6: valida la nueva contraseña contra la política y la aplica si el token es válido.
		public function resetPassword(){
			$newPassword = $_POST['new_password'] ?? '';
			if (!$this->validarPasswordPolicy($newPassword)) { // no cumple mínimos de seguridad
				echo json_encode([
					'success' => false,
					'message' => 'La contraseña no cumple con el formato requerido (mín. 8 caracteres, 1 mayúscula, 1 minúscula, 1 número).',
					'errores' => ['new_password' => 'Formato inválido.']
				]);
				return;
			}
			$this->login = new login();
			$result = $this->login->resetPassword($_POST['token'] ?? '', $newPassword);
			echo json_encode($result);
		}

		// action=2: cierra la sesión actual borrando la cookie y destruyendo los datos de sesión en el servidor.
		public function logOut(){
			$_SESSION = array(); // vacía el array de sesión en memoria

			if (ini_get("session.use_cookies")) { // si PHP maneja la sesión vía cookie (caso normal)
				$params = session_get_cookie_params(); // parámetros actuales de la cookie de sesión
				setcookie(session_name(), '', time() - 42000, // expira la cookie mandando una fecha en el pasado
					$params["path"], $params["domain"],
					$params["secure"], $params["httponly"]
				);
			}

    		if (session_status() === PHP_SESSION_ACTIVE) { // solo destruye si de verdad hay una sesión activa
    			session_destroy();
    		}
		}

		// Valida el token de Google reCAPTCHA contra la API de Google antes de permitir el registro.
		private function verifyCaptcha($token){
			$secret = env_get('RECAPTCHA_SECRET_KEY', ''); // clave secreta del sitio, desde .env
			if ($secret === '' || $token === '') { // sin secreto configurado o sin token del cliente, no se puede validar
				return false;
			}

			$ch = curl_init('https://www.google.com/recaptcha/api/siteverify'); // endpoint de verificación de Google
			curl_setopt($ch, CURLOPT_POST, true); // petición POST
			curl_setopt($ch, CURLOPT_POSTFIELDS, ['secret' => $secret, 'response' => $token]); // datos requeridos por la API
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true); // que curl_exec regrese el body en vez de imprimirlo
			curl_setopt($ch, CURLOPT_TIMEOUT, 10); // máximo 10 segundos de espera
			$response = curl_exec($ch); // ejecuta la petición HTTP

			$data = $response ? json_decode($response, true) : null; // decodifica el JSON de respuesta (o null si falló la petición)
			return $data && !empty($data['success']); // true solo si Google confirmó que el captcha es válido
		}

		// action=3: valida captcha y datos, y registra a un alumno nuevo.
		public function registerAlumno(){
			if (!$this->verifyCaptcha($_POST['captcha'] ?? '')) { // el captcha no pasó la verificación con Google
				echo json_encode(['success' => false, 'message' => 'Verificación de "no soy un robot" inválida o expirada. Inténtalo de nuevo.']);
				return;
			}

			$errores = $this->validarRegistro($_POST);
			if (!empty($errores)) { // hay errores de validación, no llega al modelo
				echo json_encode(['success' => false, 'message' => reset($errores), 'errores' => $errores]);
				return;
			}

			$this->login = new login();
			$result = $this->login->registerAlumno(
				$_POST['nombre'] ?? '',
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

    $obj = new loginController(); // instancia el controller

	if (isset($_POST["action"])){ // enrutamiento manual por número de acción (estilo if/else en vez de switch en este archivo)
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

	if (isset($_GET['action']) && intval($_GET['action']) === 4) { // la activación de cuenta llega por GET (es un link de correo)
		$obj->activateAccount();
	}
?>