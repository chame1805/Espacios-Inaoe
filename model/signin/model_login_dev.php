<?php
	date_default_timezone_set("America/Mexico_City");
	require_once  '../../model/db_connection.php';

	class login {

		private function validatePasswordPolicy($password) {
			return preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/', $password) === 1;
		}

		private function buildActivationUrl($token) {
			$base = $_ENV['APP_BASE_URL'] ?? 'http://localhost:8000';
			return rtrim($base, '/') . '/controller/signin/controller_login.php?action=4&token=' . urlencode($token);
		}

		private function buildResetUrl($token) {
			$base = $_ENV['APP_BASE_URL'] ?? 'http://localhost:8000';
			return rtrim($base, '/') . '/index.php?reset_token=' . urlencode($token);
		}

		private function sendActivationEmail($correo, $nombreCompleto, $token) {
			// TEMPORALMENTE DESHABILITADO - Solo simular envío exitoso
			error_log("SIMULANDO envío de correo de activación a: $correo");
			error_log("URL de activación: " . $this->buildActivationUrl($token));
			return ['success' => true, 'simulated' => true];
		}

		private function sendResetEmail($correo, $nombreCompleto, $token) {
			// TEMPORALMENTE DESHABILITADO - Solo simular envío exitoso
			error_log("SIMULANDO envío de correo de reset a: $correo");
			error_log("URL de reset: " . $this->buildResetUrl($token));
			return ['success' => true, 'simulated' => true];
		}

		function loginUser($correo, $password) {
			session_start();
			$con    = new DBconnection();
			$con->openDB();
			$correo = strtolower(trim($correo));

			$res = $con->queryParams(
				"SELECT u.id_usuario, u.correo_institucional, u.nombre_completo,
				        u.password_hash, u.activo, u.email_verificado_at, r.nombre AS rol_nombre, r.id_rol
				 FROM   usuarios u
				 INNER JOIN roles r ON u.id_rol = r.id_rol
				 WHERE  LOWER(u.correo_institucional) = $1",
				[$correo]
			);

			$row = pg_fetch_assoc($res);

			if (!$row) {
				$con->closeDB();
				return json_encode(['success' => false, 'code' => 'USER_NOT_FOUND', 'message' => 'No existe una cuenta con ese correo institucional.']);
			}

			if (!password_verify($password, $row['password_hash'])) {
				$con->closeDB();
				return json_encode(['success' => false, 'code' => 'INVALID_PASSWORD', 'message' => 'La contraseña es incorrecta.']);
			}

			// TEMPORALMENTE: Activar automáticamente usuarios que no estén verificados (solo durante desarrollo)
			if (empty($row['email_verificado_at'])) {
				$con->queryParams(
					"UPDATE usuarios SET
					 email_verificado_at = NOW(),
					 activo = true,
					 updated_at = NOW()
					 WHERE id_usuario = $1",
					[intval($row['id_usuario'])]
				);
				error_log("AUTO-ACTIVANDO cuenta para desarrollo: $correo");
			}

			$_SESSION['id_usuario'] = $row['id_usuario'];
			$_SESSION['username']   = $row['correo_institucional'];
			$_SESSION['name']       = $row['nombre_completo'];
			$_SESSION['rol']        = $row['rol_nombre'];
			$_SESSION['id_rol']     = $row['id_rol'];

			$id = intval($row['id_usuario']);
			$con->query("UPDATE usuarios SET ultimo_acceso = NOW() WHERE id_usuario = $id");
			$con->closeDB();
			return json_encode(['success' => true, 'rol' => $row['rol_nombre']]);
		}

		public function registerAlumno($nombre, $apellidos, $correo, $matricula, $gradoEnCurso, $programa, $ingreso, $password, $telefono = '') {
			$con = new DBconnection();
			$con->openDB();

			$nombreCompleto = trim($nombre . ' ' . $apellidos);
			$correo         = strtolower(trim($correo));
			$matricula      = trim($matricula);
			$grado          = trim(strtolower($gradoEnCurso));
			$fechaIngreso   = trim($ingreso);
			$programa       = trim($programa);

			if ($nombreCompleto === '' || $correo === '' || $matricula === '' || $programa === '' || $fechaIngreso === '' || $grado === '' || $password === '') {
				$con->closeDB();
				return ['success' => false, 'message' => 'Faltan campos obligatorios.'];
			}

			if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
				$con->closeDB();
				return ['success' => false, 'message' => 'Correo institucional inválido.'];
			}

			if (!$this->validatePasswordPolicy($password)) {
				$con->closeDB();
				return ['success' => false, 'message' => 'La contraseña no cumple con el formato requerido (mín. 8 caracteres, 1 mayúscula, 1 minúscula, 1 número).'];
			}

			$gradosPermitidos = ['maestria', 'doctorado'];
			if (!in_array($grado, $gradosPermitidos, true)) {
				$con->closeDB();
				return ['success' => false, 'message' => 'Grado inválido.'];
			}

			$programasPermitidos = [
				'Maestría en Ciencias en la Especialidad de Astrofísica',
				'Doctorado en Ciencias en la Especialidad de Astrofísica',
				'Maestría en Ciencias en la Especialidad de Electrónica',
				'Doctorado en Ciencias en la Especialidad de Electrónica'
			];
			if (!in_array($programa, $programasPermitidos, true)) {
				$con->closeDB();
				return ['success' => false, 'message' => 'Programa inválido.'];
			}

			$dup = $con->queryParams(
				"SELECT 1 FROM usuarios WHERE LOWER(correo_institucional) = $1 OR matricula = $2 LIMIT 1",
				[$correo, $matricula]
			);
			if ($dup && pg_fetch_assoc($dup)) {
				$con->closeDB();
				return ['success' => false, 'message' => 'El correo o la matrícula ya están registrados.'];
			}

			$rolRes = $con->queryParams("SELECT id_rol FROM roles WHERE nombre = 'alumno' LIMIT 1", []);
			$rolRow = $rolRes ? pg_fetch_assoc($rolRes) : null;
			if (!$rolRow) {
				$con->closeDB();
				return ['success' => false, 'message' => 'No existe el rol alumno en el sistema.'];
			}

			$progRes = $con->queryParams(
				"SELECT id_programa FROM programas_academicos WHERE nombre_programa = $1 LIMIT 1",
				[$programa]
			);
			$progRow = $progRes ? pg_fetch_assoc($progRes) : null;
			if ($progRow) {
				$idPrograma = intval($progRow['id_programa']);
			} else {
				$insProg = $con->queryParams(
					"INSERT INTO programas_academicos (nombre_programa, nivel, activo)
					 VALUES ($1, $2::nivel_academico, true)
					 RETURNING id_programa",
					[$programa, $grado]
				);
				if (!$insProg) {
					$dbError = $con->lastError();
					$con->closeDB();
					return ['success' => false, 'message' => $dbError ?: 'No se pudo registrar el programa académico.'];
				}
				$progNew    = pg_fetch_assoc($insProg);
				$idPrograma = intval($progNew['id_programa']);
			}

			$activationToken = bin2hex(random_bytes(32));
			$hash            = password_hash($password, PASSWORD_BCRYPT);

			// MODO DESARROLLO: Registrar usuario YA VERIFICADO
			$ins = @$con->queryParams(
				"INSERT INTO usuarios
					(matricula, nombre_completo, correo_institucional, password_hash,
					 id_rol, id_programa, nivel_academico, fecha_ingreso, semestre_actual,
					 telefono, activo, fecha_registro, email_verificado_at,
					 activation_token, activation_token_expires_at)
				 VALUES ($1,$2,$3,$4,$5,$6,$7::nivel_academico,$8,$9,$10,
				         true,
				         NOW(), NOW(),
				         $11,
				         NOW() + INTERVAL '24 hours')
				 RETURNING id_usuario",
				[
					$matricula, $nombreCompleto, $correo, $hash,
					intval($rolRow['id_rol']), $idPrograma, $grado,
					$fechaIngreso, 1, trim($telefono),
					$activationToken
				]
			);

			if (!$ins) {
				$dbError = $con->lastError();
				$con->closeDB();
				return ['success' => false, 'message' => $dbError ?: 'No se pudo crear el alumno.'];
			}

			$row = pg_fetch_assoc($ins);
			$con->closeDB();

			$mailResult = $this->sendActivationEmail($correo, $nombreCompleto, $activationToken);

			return [
				'success'    => true,
				'id_usuario' => $row['id_usuario'] ?? null,
				'message'    => 'Registro exitoso. [MODO DESARROLLO: Usuario activado automáticamente - No se requiere verificación de correo]'
			];
		}

		public function activateAccount($token) {
			$con   = new DBconnection();
			$con->openDB();
			$token = trim($token);

			if ($token === '') {
				$con->closeDB();
				return ['success' => false, 'message' => 'Token inválido.'];
			}

			$res = $con->queryParams(
				"SELECT id_usuario
				 FROM usuarios
				 WHERE activation_token = $1
				   AND activation_token_expires_at >= NOW()
				 LIMIT 1",
				[$token]
			);
			$row = $res ? pg_fetch_assoc($res) : null;

			if (!$row) {
				$con->closeDB();
				return ['success' => false, 'message' => 'El enlace de activación es inválido o expiró.'];
			}

			$con->queryParams(
				"UPDATE usuarios
				 SET activo                       = true,
				     email_verificado_at          = NOW(),
				     activation_token             = NULL,
				     activation_token_expires_at  = NULL,
				     updated_at                   = NOW()
				 WHERE id_usuario = $1",
				[intval($row['id_usuario'])]
			);

			$con->closeDB();
			return ['success' => true, 'message' => 'Cuenta activada correctamente. Ya puedes iniciar sesión.'];
		}

		public function requestPasswordReset($correo) {
			$con    = new DBconnection();
			$con->openDB();
			$correo = strtolower(trim($correo));

			if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
				$con->closeDB();
				return ['success' => true, 'message' => 'Si el correo existe, recibirás instrucciones.'];
			}

			$res = $con->queryParams(
				"SELECT id_usuario, nombre_completo, correo_institucional
				 FROM usuarios
				 WHERE LOWER(correo_institucional) = $1
				 LIMIT 1",
				[$correo]
			);
			$row = $res ? pg_fetch_assoc($res) : null;

			if (!$row) {
				$con->closeDB();
				return ['success' => true, 'message' => 'Si el correo existe, recibirás instrucciones.'];
			}

			$resetToken = bin2hex(random_bytes(32));
			$con->queryParams(
				"UPDATE usuarios
				 SET reset_token             = $1,
				     reset_token_expires_at  = NOW() + INTERVAL '60 minute',
				     updated_at              = NOW()
				 WHERE id_usuario = $2",
				[$resetToken, intval($row['id_usuario'])]
			);

			$this->sendResetEmail($row['correo_institucional'], $row['nombre_completo'], $resetToken);
			$con->closeDB();
			return ['success' => true, 'message' => 'Si el correo existe, recibirás instrucciones.'];
		}

		public function resetPassword($token, $newPassword) {
			$con   = new DBconnection();
			$con->openDB();
			$token = trim($token);

			if ($token === '' || !$this->validatePasswordPolicy($newPassword)) {
				$con->closeDB();
				return ['success' => false, 'message' => 'Token o contraseña inválidos.'];
			}

			$res = $con->queryParams(
				"SELECT id_usuario
				 FROM usuarios
				 WHERE reset_token = $1
				   AND reset_token_expires_at >= NOW()
				 LIMIT 1",
				[$token]
			);
			$row = $res ? pg_fetch_assoc($res) : null;

			if (!$row) {
				$con->closeDB();
				return ['success' => false, 'message' => 'El enlace de recuperación es inválido o expiró.'];
			}

			$hash = password_hash($newPassword, PASSWORD_BCRYPT);
			$con->queryParams(
				"UPDATE usuarios
				 SET password_hash           = $1,
				     reset_token             = NULL,
				     reset_token_expires_at  = NULL,
				     updated_at              = NOW()
				 WHERE id_usuario = $2",
				[$hash, intval($row['id_usuario'])]
			);

			$con->closeDB();
			return ['success' => true, 'message' => 'Contraseña actualizada correctamente.'];
		}
	}
?>