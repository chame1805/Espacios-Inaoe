<?php
	date_default_timezone_set("America/Mexico_City"); // fija la zona horaria de PHP para que coincida con la de la BD

	// Modelo de acceso a datos del módulo de login/registro: autenticación, registro de alumnos,
	// activación de cuenta y recuperación de contraseña.
	class login
	{
		private ?\DBconnection $connection = null; // conexión a BD, se crea perezosamente en el primer uso

		// Abre la conexión a BD la primera vez que se necesita, y reutiliza la misma instancia después.
		private function db(): \DBconnection
		{
			if ($this->connection === null) {
				$this->connection = new \DBconnection();
				$this->connection->openDB();
			}
			return $this->connection;
		}

		// Atajo protegido para ejecutar SQL sin parámetros.
		protected function query(string $sql)
		{
			return $this->db()->query($sql);
		}

		// Atajo protegido para ejecutar SQL parametrizado ($1, $2, ...).
		protected function queryParams(string $sql, array $params)
		{
			return $this->db()->queryParams($sql, $params);
		}

		// Atajo protegido para escapar un string antes de interpolarlo a mano en SQL.
		protected function escape(string $value): string
		{
			return $this->db()->escape($value);
		}

		// Atajo protegido para leer el último error de Postgres.
		protected function lastError(): string
		{
			return $this->db()->lastError();
		}

		private const RATE_LIMIT_MAX_INTENTOS  = 5;  // intentos fallidos permitidos antes de bloquear
		private const RATE_LIMIT_VENTANA_MIN   = 15; // minutos de ventana en que se cuentan los intentos
		private const RATE_LIMIT_BLOQUEO_MIN   = 15; // minutos que dura el bloqueo una vez alcanzado el máximo

		// Devuelve minutos restantes de bloqueo, o null si no está bloqueado.
		private function minutosBloqueoRestante(string $identificador): ?int {
			$res = $this->queryParams(
				"SELECT bloqueado_hasta FROM intentos_login WHERE identificador = $1",
				[$identificador]
			);
			$row = $res ? pg_fetch_assoc($res) : null;
			if ($row && $row['bloqueado_hasta']) { // hay un registro con fecha de bloqueo
				$restante = strtotime($row['bloqueado_hasta']) - time(); // segundos que faltan para que expire el bloqueo
				if ($restante > 0) { // todavía sigue bloqueado
					return (int) ceil($restante / 60); // redondea hacia arriba a minutos completos
				}
			}
			return null; // no está bloqueado
		}

		// Suma un intento fallido de login para ese identificador (correo); si llega al máximo, bloquea.
		private function registrarIntentoFallido(string $identificador): void {
			$ahora = time(); // timestamp actual
			$res = $this->queryParams(
				"SELECT intentos, ultimo_intento FROM intentos_login WHERE identificador = $1",
				[$identificador]
			);
			$row = $res ? pg_fetch_assoc($res) : null;

			$ventanaVencida = !$row || strtotime($row['ultimo_intento']) < ($ahora - self::RATE_LIMIT_VENTANA_MIN * 60); // no hay registro previo, o el último intento fue hace más de la ventana permitida
			$intentos = $ventanaVencida ? 1 : intval($row['intentos']) + 1; // si la ventana venció, reinicia el conteo; si no, suma uno
			$bloqueadoHasta = $intentos >= self::RATE_LIMIT_MAX_INTENTOS // si ya llegó al máximo de intentos
				? date('Y-m-d H:i:s', $ahora + self::RATE_LIMIT_BLOQUEO_MIN * 60) // fecha hasta la que queda bloqueado
				: null; // si no, sigue sin bloqueo

			if (!$row) { // primer intento fallido para este identificador
				$this->queryParams(
					"INSERT INTO intentos_login (identificador, intentos, bloqueado_hasta) VALUES ($1, $2, $3)",
					[$identificador, $intentos, $bloqueadoHasta]
				);
			} else { // ya existía un registro, se actualiza
				$primerIntentoSql = $ventanaVencida ? 'NOW()' : 'primer_intento'; // si la ventana venció, reinicia también "primer_intento"
				$this->queryParams(
					"UPDATE intentos_login
					 SET intentos = $2,
					     primer_intento = {$primerIntentoSql},
					     ultimo_intento = NOW(),
					     bloqueado_hasta = $3
					 WHERE identificador = $1",
					[$identificador, $intentos, $bloqueadoHasta]
				);
			}
		}

		// Borra el registro de intentos fallidos de ese identificador (se llama tras un login exitoso).
		private function reiniciarIntentos(string $identificador): void {
			$this->queryParams("DELETE FROM intentos_login WHERE identificador = $1", [$identificador]);
		}

		// Valida credenciales y, si son correctas, abre la sesión del usuario. Aplica rate limiting
		// contra fuerza bruta y exige que el correo ya haya sido verificado.
		function loginUser($correo, $password) {
			$correo = strtolower(trim($correo)); // normaliza el correo (minúsculas, sin espacios)

			$minutosRestantes = $this->minutosBloqueoRestante($correo);
			if ($minutosRestantes !== null) { // el identificador está bloqueado por demasiados intentos fallidos
				return json_encode(['success' => false, 'code' => 'RATE_LIMITED', 'message' => "Demasiados intentos fallidos. Intenta de nuevo en $minutosRestantes minuto(s)."]);
			}

			$res = $this->queryParams(
				"SELECT u.id_usuario, u.correo_institucional, u.nombre_completo,
				        u.password_hash, u.activo, u.email_verificado_at, r.nombre AS rol_nombre, r.id_rol
				 FROM   usuarios u
				 INNER JOIN roles r ON u.id_rol = r.id_rol
				 WHERE  LOWER(u.correo_institucional) = $1",
				[$correo]
			);

			$row = pg_fetch_assoc($res); // usuario encontrado (o false)

			if (!$row) { // no existe ninguna cuenta con ese correo
				$this->registrarIntentoFallido($correo);
				return json_encode(['success' => false, 'code' => 'USER_NOT_FOUND', 'message' => 'No existe una cuenta con ese correo institucional.']);
			}

			if (!password_verify($password, $row['password_hash'])) { // la contraseña no coincide con el hash guardado
				$this->registrarIntentoFallido($correo);
				return json_encode(['success' => false, 'code' => 'INVALID_PASSWORD', 'message' => 'La contraseña es incorrecta.']);
			}

			if (empty($row['email_verificado_at'])) { // la cuenta existe pero nunca activó su correo
				return json_encode(['success' => false, 'code' => 'EMAIL_NOT_VERIFIED', 'message' => 'Debes verificar tu correo institucional antes de iniciar sesión. Revisa tu bandeja de entrada.']);
			}

			$this->reiniciarIntentos($correo); // login exitoso, limpia el contador de intentos fallidos

			$_SESSION['id_usuario'] = $row['id_usuario']; // guarda el id del usuario en la sesión
			$_SESSION['username']   = $row['correo_institucional']; // guarda el correo (usado por Auth::requireLogin)
			$_SESSION['name']       = $row['nombre_completo']; // nombre para mostrar en la UI
			$_SESSION['rol']        = $row['rol_nombre']; // rol (admin/alumno) usado por Auth::requireRole
			$_SESSION['id_rol']     = $row['id_rol']; // id numérico del rol

			$id = intval($row['id_usuario']);
			$this->query("UPDATE usuarios SET ultimo_acceso = NOW() WHERE id_usuario = $id"); // registra la fecha del último acceso
			return json_encode(['success' => true, 'rol' => $row['rol_nombre']]);
		}

		// Registra a un alumno nuevo: valida el programa contra el grado, limpia cuentas inactivas
		// duplicadas, verifica que no exista ya el correo/matrícula, crea el registro del programa si
		// hace falta, inserta el usuario inactivo con token de activación y envía el correo de activación.
		public function registerAlumno($nombre, $correo, $matricula, $gradoEnCurso, $programa, $ingreso, $password, $telefono = '') {
			// Los campos requeridos, formato de correo, política de contraseña y grado
			// válido ya se validaron en el controller antes de llegar aquí.
			$nombreCompleto = trim($nombre); // el formulario captura el nombre completo en un solo campo
			$correo         = strtolower(trim($correo)); // correo normalizado
			$matricula      = trim($matricula);
			$grado          = trim(strtolower($gradoEnCurso)); // grado normalizado a minúsculas
			$fechaIngreso   = trim($ingreso);
			$programa       = trim($programa);
			$telefono       = trim($telefono);

			// Validar que el programa exista en BD y corresponda al grado seleccionado
			$progValidRes = $this->queryParams(
				"SELECT id_programa FROM programas_academicos WHERE nombre_programa = \$1 AND nivel = \$2::nivel_academico AND activo = true LIMIT 1",
				[$programa, $grado]
			);
			if (!$progValidRes || !pg_fetch_assoc($progValidRes)) { // no existe esa combinación programa+nivel
				return ['success' => false, 'message' => 'El programa seleccionado no corresponde al grado indicado.'];
			}

			// Eliminar usuarios inactivos con el mismo correo o matrícula (restos de soft-delete)
			$inactRes = $this->queryParams(
				"SELECT id_usuario FROM usuarios
				 WHERE (LOWER(correo_institucional) = \$1 OR matricula = \$2) AND activo = false",
				[$correo, $matricula]
			);
			while ($inactRow = $inactRes ? pg_fetch_assoc($inactRes) : null) { // por cada cuenta inactiva encontrada
				$oldId = intval($inactRow['id_usuario']);
				$this->queryParams("UPDATE asignaciones_espacios SET id_aprobado_por = NULL WHERE id_aprobado_por = \$1", [$oldId]); // desliga FK antes de borrar
				$this->queryParams("UPDATE solicitudes_espacios SET revisado_por = NULL WHERE revisado_por = \$1", [$oldId]); // desliga FK antes de borrar
				$this->queryParams("DELETE FROM asignaciones_espacios WHERE id_usuario = \$1", [$oldId]); // borra sus asignaciones
				$this->queryParams("DELETE FROM solicitudes_espacios WHERE id_usuario = \$1", [$oldId]); // borra sus solicitudes
				$this->queryParams("DELETE FROM usuarios WHERE id_usuario = \$1", [$oldId]); // borra el usuario inactivo, libera el correo/matrícula
			}

			// Verifica que no exista ya una cuenta activa (o con token de activación vigente) con ese correo/matrícula.
			$dup = $this->queryParams(
				"SELECT 1 FROM usuarios
				 WHERE (LOWER(correo_institucional) = $1 OR matricula = $2)
				   AND (activo = true OR activation_token_expires_at >= NOW())
				 LIMIT 1",
				[$correo, $matricula]
			);
			if ($dup && pg_fetch_assoc($dup)) { // ya existe una cuenta con ese correo o matrícula
				return ['success' => false, 'message' => 'El correo o la matrícula ya están registrados.'];
			}

			$rolRes = $this->queryParams("SELECT id_rol FROM roles WHERE nombre = 'alumno' LIMIT 1", []); // busca el id del rol "alumno"
			$rolRow = $rolRes ? pg_fetch_assoc($rolRes) : null;
			if (!$rolRow) { // el rol alumno no existe en la BD (config faltante)
				return ['success' => false, 'message' => 'No existe el rol alumno en el sistema.'];
			}

			$progRes = $this->queryParams( // busca si el programa académico ya existe
				"SELECT id_programa FROM programas_academicos WHERE nombre_programa = $1 LIMIT 1",
				[$programa]
			);
			$progRow = $progRes ? pg_fetch_assoc($progRes) : null;
			if ($progRow) { // el programa ya existía
				$idPrograma = intval($progRow['id_programa']);
			} else { // no existía, se crea sobre la marcha
				$insProg = $this->queryParams(
					"INSERT INTO programas_academicos (nombre_programa, nivel, activo)
					 VALUES ($1, $2::nivel_academico, true)
					 RETURNING id_programa",
					[$programa, $grado]
				);
				if (!$insProg) { // falló la creación del programa
					$dbError = $this->lastError();
					return ['success' => false, 'message' => $dbError ?: 'No se pudo registrar el programa académico.'];
				}
				$progNew    = pg_fetch_assoc($insProg);
				$idPrograma = intval($progNew['id_programa']);
			}


			$activationToken = bin2hex(random_bytes(32)); // token aleatorio para el link de activación
			$hash            = password_hash($password, PASSWORD_BCRYPT); // hash seguro de la contraseña

			$ins = @$this->queryParams( // @ suprime el warning si la query falla; el error se maneja explícitamente abajo
				"INSERT INTO usuarios
					(matricula, nombre_completo, correo_institucional, password_hash,
					 id_rol, id_programa, nivel_academico, fecha_ingreso,
					 telefono, activo, fecha_registro,
					 activation_token, activation_token_expires_at)
				 VALUES ($1,$2,$3,$4,$5,$6,$7::nivel_academico,$8,$9,
				         false,
				         NOW(),
				         $10,
				         NOW() + INTERVAL '24 hours')
				 RETURNING id_usuario",
				[
					$matricula, $nombreCompleto, $correo, $hash,
					intval($rolRow['id_rol']), $idPrograma, $grado,
					$fechaIngreso, trim($telefono),
					$activationToken
				]
			);

			if (!$ins) { // falló la inserción del usuario
				$dbError = $this->lastError();
				return ['success' => false, 'message' => $dbError ?: 'No se pudo crear el alumno.'];
			}

			$row = pg_fetch_assoc($ins); // fila con el id del usuario recién creado

			require_once __DIR__ . '/../mailer.php';
			$mailResult = auth_send_activation_email($correo, $nombreCompleto, $activationToken); // envía el correo con el link de activación

			// Verificar correctamente el resultado del envío de correo
			if (!$mailResult || !isset($mailResult['success']) || $mailResult['success'] !== true) { // el correo no se pudo enviar
				$errorMsg = isset($mailResult['message']) ? $mailResult['message'] : 'Error desconocido al enviar correo';
				error_log("Error al enviar correo de activación a $correo: $errorMsg"); // log del error para diagnóstico
				return [ // el registro sí se creó, pero se avisa que el correo falló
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

		// Activa la cuenta de un alumno a partir del token que recibió por correo.
		public function activateAccount($token) {
			$token = trim($token);

			if ($token === '') { // sin token no hay nada que activar
				return ['success' => false, 'message' => 'Token inválido.'];
			}

			// Buscar por token sin filtrar por activo ni expiración todavía
			// (Gmail puede pre-escanear el link y activar la cuenta antes que el usuario)
			$res = $this->queryParams(
				"SELECT id_usuario, activo, email_verificado_at, activation_token_expires_at
				 FROM usuarios
				 WHERE activation_token = $1
				 LIMIT 1",
				[$token]
			);
			$row = $res ? pg_fetch_assoc($res) : null;

			if (!$row) { // no existe ningún usuario con ese token
				return ['success' => false, 'message' => 'El enlace de activación es inválido o expiró.'];
			}

			// Si ya está activo (Gmail escaneó el link primero), asegurar que email_verificado_at esté seteado
			// Comparar con '=== true' o con el string 't' porque pg_fetch_assoc devuelve strings
			$yaActivo = ($row['activo'] === true || $row['activo'] === 't');
			if ($yaActivo) { // la cuenta ya estaba activa
				if (empty($row['email_verificado_at'])) { // pero por algún motivo no tenía marcada la verificación
					$this->queryParams(
						"UPDATE usuarios SET email_verificado_at = NOW(), updated_at = NOW() WHERE id_usuario = $1",
						[intval($row['id_usuario'])]
					);
				}
				return ['success' => true, 'message' => 'Tu cuenta ya está activa. Puedes iniciar sesión.'];
			}

			// Verificar que el token no haya expirado
			if (!$row['activation_token_expires_at'] || strtotime($row['activation_token_expires_at']) < time()) { // token vencido
				return ['success' => false, 'message' => 'El enlace de activación expiró.'];
			}

			// Activar la cuenta; mantener el token por 7 días para que clics repetidos
			// del usuario también devuelvan éxito (activo=true lo maneja el bloque de arriba)
			$this->queryParams(
				"UPDATE usuarios
				 SET activo                       = true,
				     email_verificado_at          = NOW(),
				     activation_token_expires_at  = NOW() + INTERVAL '7 days',
				     updated_at                   = NOW()
				 WHERE id_usuario = $1",
				[intval($row['id_usuario'])]
			);

			return ['success' => true, 'message' => 'Cuenta activada correctamente. Ya puedes iniciar sesión.'];
		}

		// Genera un token de recuperación de contraseña y envía el correo con el link, si el correo existe.
		// Siempre responde el mismo mensaje genérico para no revelar si el correo está o no registrado.
		public function requestPasswordReset($correo) {
			$correo = strtolower(trim($correo));

			if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) { // formato de correo inválido
				return ['success' => true, 'message' => 'Si el correo existe, recibirás instrucciones.']; // mismo mensaje que si no existiera, por seguridad
			}

			$res = $this->queryParams(
				"SELECT id_usuario, nombre_completo, correo_institucional
				 FROM usuarios
				 WHERE LOWER(correo_institucional) = $1
				 LIMIT 1",
				[$correo]
			);
			$row = $res ? pg_fetch_assoc($res) : null;

			if (!$row) { // no existe esa cuenta
				return ['success' => true, 'message' => 'Si el correo existe, recibirás instrucciones.']; // no revela que no existe
			}

			$resetToken = bin2hex(random_bytes(32)); // token aleatorio para el link de reset
			$this->queryParams(
				"UPDATE usuarios
				 SET reset_token             = $1,
				     reset_token_expires_at  = NOW() + INTERVAL '60 minute',
				     updated_at              = NOW()
				 WHERE id_usuario = $2",
				[$resetToken, intval($row['id_usuario'])]
			);

			require_once __DIR__ . '/../mailer.php';
			auth_send_reset_email($row['correo_institucional'], $row['nombre_completo'], $resetToken); // envía el correo con el link de reset
			return ['success' => true, 'message' => 'Si el correo existe, recibirás instrucciones.'];
		}

		// Cambia la contraseña de un usuario a partir de un token de recuperación válido y no vencido.
		public function resetPassword($token, $newPassword) {
			// La política de contraseña ya se validó en el controller.
			$token = trim($token);

			if ($token === '') { // sin token no hay nada que restablecer
				return ['success' => false, 'message' => 'Token o contraseña inválidos.'];
			}

			$res = $this->queryParams(
				"SELECT id_usuario
				 FROM usuarios
				 WHERE reset_token = $1
				   AND reset_token_expires_at >= NOW()
				 LIMIT 1",
				[$token]
			);
			$row = $res ? pg_fetch_assoc($res) : null;

			if (!$row) { // token inválido o ya vencido
				return ['success' => false, 'message' => 'El enlace de recuperación es inválido o expiró.'];
			}

			$hash = password_hash($newPassword, PASSWORD_BCRYPT); // hash de la nueva contraseña
			$this->queryParams(
				"UPDATE usuarios
				 SET password_hash           = $1,
				     reset_token             = NULL,
				     reset_token_expires_at  = NULL,
				     updated_at              = NOW()
				 WHERE id_usuario = $2",
				[$hash, intval($row['id_usuario'])]
			);

			return ['success' => true, 'message' => 'Contraseña actualizada correctamente.'];
		}
	}
?>
