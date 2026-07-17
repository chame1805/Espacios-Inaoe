<?php
	date_default_timezone_set("America/Mexico_City");
	require_once  '../../model/db_connection.php';

	class login {

		private function validatePasswordPolicy($password) {
			return preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/', $password) === 1;
		}

		private function getAppBaseUrl() {
			if (!empty($_ENV['APP_BASE_URL'])) return $_ENV['APP_BASE_URL'];
			if (getenv('APP_BASE_URL')) return getenv('APP_BASE_URL');
			// Cargar .env si aún no se ha cargado
			$envFile = __DIR__ . '/../../.env';
			if (file_exists($envFile)) {
				foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
					if (strpos(trim($line), '#') === 0) continue;
					[$key, $val] = array_pad(explode('=', $line, 2), 2, '');
					if (trim($key) === 'APP_BASE_URL') return trim($val);
				}
			}
			return '';
		}

		private function buildActivationUrl($token) {
			$base = $this->getAppBaseUrl();
			return rtrim($base, '/') . '/controller/signin/controller_login.php?action=4&token=' . urlencode($token);
		}

		private function buildResetUrl($token) {
			$base = $this->getAppBaseUrl();
			return rtrim($base, '/') . '/index.php?reset_token=' . urlencode($token);
		}

		private function sendActivationEmail($correo, $nombreCompleto, $token) {
			require_once __DIR__ . '/../../services/auth_mailer.php';
			$url     = $this->buildActivationUrl($token);
			$nombre  = htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8');
			$urlSafe = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
			$subject = 'Activa tu cuenta — Sistema INAOE';
			$html = '
			<div style="font-family:Arial,sans-serif;max-width:520px;margin:0 auto;border:1px solid #e0e0e0;border-radius:10px;overflow:hidden;">
				<div style="background:#691C32;padding:24px;text-align:center;">
					<h2 style="color:#fff;margin:0;font-size:20px;">Sistema INAOE — Espacios</h2>
				</div>
				<div style="padding:28px 32px;">
					<p style="font-size:15px;color:#333;margin-bottom:6px;">Hola, <strong>' . $nombre . '</strong></p>
					<p style="font-size:15px;color:#333;">Tu cuenta ha sido creada en el sistema de administración de espacios del INAOE. Para comenzar a usarla debes activarla.</p>
					<div style="background:#f8f9fa;border-left:4px solid #691C32;border-radius:6px;padding:16px 20px;margin:24px 0;text-align:center;">
						<p style="margin:0 0 14px;font-size:13px;color:#555;">Haz clic en el botón para activar tu cuenta</p>
						<a href="' . $urlSafe . '" style="display:inline-block;background:#691C32;color:#fff;text-decoration:none;
						   padding:12px 36px;border-radius:6px;font-size:15px;font-weight:700;letter-spacing:.03em;">
							Activar mi cuenta
						</a>
					</div>
					<div style="background:#fff3cd;border-radius:6px;padding:14px 18px;margin:16px 0;">
						<p style="margin:0;font-size:13px;color:#856404;">
							<strong>&#9888; Importante:</strong> Este enlace vence en <strong>24 horas</strong>.
							Si no solicitaste esta cuenta, ignora este mensaje.
						</p>
					</div>
					<p style="font-size:13px;color:#999;margin-top:24px;">Este es un mensaje automático, por favor no respondas a este correo.</p>
				</div>
				<div style="background:#f0f0f0;padding:14px;text-align:center;">
					<p style="margin:0;font-size:12px;color:#888;">INAOE — Instituto Nacional de Astrofísica, Óptica y Electrónica</p>
				</div>
			</div>';
			return auth_send_email($correo, $subject, $html);
		}

		private function sendResetEmail($correo, $nombreCompleto, $token) {
			require_once __DIR__ . '/../../services/auth_mailer.php';
			$url     = $this->buildResetUrl($token);
			$nombre  = htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8');
			$urlSafe = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
			$subject = 'Recuperación de contraseña — Sistema INAOE';
			$html = '
			<div style="font-family:Arial,sans-serif;max-width:520px;margin:0 auto;border:1px solid #e0e0e0;border-radius:10px;overflow:hidden;">
				<div style="background:#1a1a2e;padding:24px;text-align:center;">
					<h2 style="color:#fff;margin:0;font-size:20px;">Sistema INAOE — Espacios</h2>
				</div>
				<div style="padding:28px 32px;">
					<p style="font-size:15px;color:#333;margin-bottom:6px;">Hola, <strong>' . $nombre . '</strong></p>
					<p style="font-size:15px;color:#333;">Recibimos una solicitud para restablecer la contraseña de tu cuenta.</p>
					<div style="background:#f8f9fa;border-left:4px solid #1a1a2e;border-radius:6px;padding:16px 20px;margin:24px 0;text-align:center;">
						<p style="margin:0 0 14px;font-size:13px;color:#555;">Haz clic en el botón para crear una nueva contraseña</p>
						<a href="' . $urlSafe . '" style="display:inline-block;background:#1a1a2e;color:#fff;text-decoration:none;
						   padding:12px 36px;border-radius:6px;font-size:15px;font-weight:700;letter-spacing:.03em;">
							Restablecer contraseña
						</a>
					</div>
					<div style="background:#f8d7da;border-radius:6px;padding:14px 18px;margin:16px 0;">
						<p style="margin:0;font-size:13px;color:#721c24;">
							<strong>&#9888; Importante:</strong> Este enlace vence en <strong>60 minutos</strong>.
							Si no solicitaste este cambio, ignora este mensaje — tu contraseña no será modificada.
						</p>
					</div>
					<p style="font-size:13px;color:#999;margin-top:24px;">Este es un mensaje automático, por favor no respondas a este correo.</p>
				</div>
				<div style="background:#f0f0f0;padding:14px;text-align:center;">
					<p style="margin:0;font-size:12px;color:#888;">INAOE — Instituto Nacional de Astrofísica, Óptica y Electrónica</p>
				</div>
			</div>';
			return auth_send_email($correo, $subject, $html);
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

			if (empty($row['email_verificado_at'])) {
				$con->closeDB();
				return json_encode(['success' => false, 'code' => 'EMAIL_NOT_VERIFIED', 'message' => 'Debes verificar tu correo institucional antes de iniciar sesión. Revisa tu bandeja de entrada.']);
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
			$telefono       = trim($telefono);

			if ($nombreCompleto === '' || $correo === '' || $matricula === '' || $programa === '' || $fechaIngreso === '' || $grado === '' || $password === '' || $telefono === '') {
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

			$gradosPermitidos = ['maestria', 'doctorado', 'especialidad'];
			if (!in_array($grado, $gradosPermitidos, true)) {
				$con->closeDB();
				return ['success' => false, 'message' => 'Grado inválido.'];
			}

			// Validar que el programa exista en BD y corresponda al grado seleccionado
			$progValidRes = $con->queryParams(
				"SELECT id_programa FROM programas_academicos WHERE nombre_programa = \$1 AND nivel = \$2::nivel_academico AND activo = true LIMIT 1",
				[$programa, $grado]
			);
			if (!$progValidRes || !pg_fetch_assoc($progValidRes)) {
				$con->closeDB();
				return ['success' => false, 'message' => 'El programa seleccionado no corresponde al grado indicado.'];
			}

			// Eliminar usuarios inactivos con el mismo correo o matrícula (restos de soft-delete)
			$inactRes = $con->queryParams(
				"SELECT id_usuario FROM usuarios
				 WHERE (LOWER(correo_institucional) = \$1 OR matricula = \$2) AND activo = false",
				[$correo, $matricula]
			);
			while ($inactRow = $inactRes ? pg_fetch_assoc($inactRes) : null) {
				$oldId = intval($inactRow['id_usuario']);
				$con->queryParams("UPDATE asignaciones_espacios SET id_aprobado_por = NULL WHERE id_aprobado_por = \$1", [$oldId]);
				$con->queryParams("UPDATE solicitudes_espacios SET revisado_por = NULL WHERE revisado_por = \$1", [$oldId]);
				$con->queryParams("DELETE FROM asignaciones_espacios WHERE id_usuario = \$1", [$oldId]);
				$con->queryParams("DELETE FROM solicitudes_espacios WHERE id_usuario = \$1", [$oldId]);
				$con->queryParams("DELETE FROM usuarios WHERE id_usuario = \$1", [$oldId]);
			}

			$dup = $con->queryParams(
				"SELECT 1 FROM usuarios
				 WHERE (LOWER(correo_institucional) = $1 OR matricula = $2)
				   AND (activo = true OR activation_token_expires_at >= NOW())
				 LIMIT 1",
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

			$ins = @$con->queryParams(
				"INSERT INTO usuarios
					(matricula, nombre_completo, correo_institucional, password_hash,
					 id_rol, id_programa, nivel_academico, fecha_ingreso, semestre_actual,
					 telefono, activo, fecha_registro,
					 activation_token, activation_token_expires_at)
				 VALUES ($1,$2,$3,$4,$5,$6,$7::nivel_academico,$8,$9,$10,
				         false,
				         NOW(),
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

			// Verificar correctamente el resultado del envío de correo
			if (!$mailResult || !isset($mailResult['success']) || $mailResult['success'] !== true) {
				$errorMsg = isset($mailResult['message']) ? $mailResult['message'] : 'Error desconocido al enviar correo';
				error_log("Error al enviar correo de activación a $correo: $errorMsg");
				return [
					'success'    => true,
					'id_usuario' => $row['id_usuario'] ?? null,
					'message'    => 'Cuenta creada, pero no se pudo enviar el correo de activación. Error: ' . $errorMsg
				];
			}

			return [
				'success'    => true,
				'id_usuario' => $row['id_usuario'] ?? null,
				'message'    => 'Registro exitoso. Revisa tu correo institucional para activar tu cuenta.'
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

			// Buscar por token sin filtrar por activo ni expiración todavía
			// (Gmail puede pre-escanear el link y activar la cuenta antes que el usuario)
			$res = $con->queryParams(
				"SELECT id_usuario, activo, email_verificado_at, activation_token_expires_at
				 FROM usuarios
				 WHERE activation_token = $1
				 LIMIT 1",
				[$token]
			);
			$row = $res ? pg_fetch_assoc($res) : null;

			if (!$row) {
				$con->closeDB();
				return ['success' => false, 'message' => 'El enlace de activación es inválido o expiró.'];
			}

			// Si ya está activo (Gmail escaneó el link primero), asegurar que email_verificado_at esté seteado
			// Comparar con '=== true' o con el string 't' porque pg_fetch_assoc devuelve strings
			$yaActivo = ($row['activo'] === true || $row['activo'] === 't');
			if ($yaActivo) {
				if (empty($row['email_verificado_at'])) {
					$con->queryParams(
						"UPDATE usuarios SET email_verificado_at = NOW(), updated_at = NOW() WHERE id_usuario = $1",
						[intval($row['id_usuario'])]
					);
				}
				$con->closeDB();
				return ['success' => true, 'message' => 'Tu cuenta ya está activa. Puedes iniciar sesión.'];
			}

			// Verificar que el token no haya expirado
			if (!$row['activation_token_expires_at'] || strtotime($row['activation_token_expires_at']) < time()) {
				$con->closeDB();
				return ['success' => false, 'message' => 'El enlace de activación expiró.'];
			}

			// Activar la cuenta; mantener el token por 7 días para que clics repetidos
			// del usuario también devuelvan éxito (activo=true lo maneja el bloque de arriba)
			$con->queryParams(
				"UPDATE usuarios
				 SET activo                       = true,
				     email_verificado_at          = NOW(),
				     activation_token_expires_at  = NOW() + INTERVAL '7 days',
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
