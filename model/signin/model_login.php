<?php
	date_default_timezone_set("America/Mexico_City");
	require_once  '../../model/db_connection.php';

	class login {

		function loginUser($correo, $password){
			session_start();
			$con = new DBconnection();
			$con->openDB();
			$correo = strtolower(trim($correo));

			$res = $con->queryParams(
				"SELECT u.id_usuario, u.correo_institucional, u.nombre_completo,
				        u.password_hash, r.nombre AS rol_nombre, r.id_rol
				 FROM   usuarios u
				 INNER JOIN roles r ON u.id_rol = r.id_rol
				 WHERE  LOWER(u.correo_institucional) = $1
				   AND  u.activo = true",
				[$correo]
			);

			$row = pg_fetch_assoc($res);

			if ($row && password_verify($password, $row['password_hash'])) {
				$_SESSION['id_usuario'] = $row['id_usuario'];
				$_SESSION['username']   = $row['correo_institucional'];
				$_SESSION['name']       = $row['nombre_completo'];
				$_SESSION['rol']        = $row['rol_nombre'];
				$_SESSION['id_rol']     = $row['id_rol'];

				$id = intval($row['id_usuario']);
				$con->query("UPDATE usuarios SET ultimo_acceso = NOW() WHERE id_usuario = $id");
				$con->closeDB();
				return $row['rol_nombre'];
			} else {
				$con->closeDB();
				return "no exit";
			}
		}

		public function registerAlumno($nombre, $apellidos, $correo, $matricula, $gradoEnCurso, $programa, $ingreso, $password, $telefono = ''){
			$con = new DBconnection();
			$con->openDB();

			$nombreCompleto = trim($nombre . ' ' . $apellidos);
			$correo = strtolower(trim($correo));
			$matricula = trim($matricula);
			$grado = trim(strtolower($gradoEnCurso));
			$fechaIngreso = trim($ingreso);
			$programa = trim($programa);

			if ($nombreCompleto === '' || $correo === '' || $matricula === '' || $programa === '' || $fechaIngreso === '' || $grado === '' || $password === '') {
				$con->closeDB();
				return ['success' => false, 'message' => 'Faltan campos obligatorios.'];
			}

			if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
				$con->closeDB();
				return ['success' => false, 'message' => 'Correo institucional inválido.'];
			}

			if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/', $password)) {
				$con->closeDB();
				return ['success' => false, 'message' => 'La contraseña no cumple con el formato requerido.'];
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
				$progNew = pg_fetch_assoc($insProg);
				$idPrograma = intval($progNew['id_programa']);
			}

			$hash = password_hash($password, PASSWORD_BCRYPT);
			$ins = @$con->queryParams(
				"INSERT INTO usuarios (matricula, nombre_completo, correo_institucional, password_hash, id_rol, id_programa, nivel_academico, fecha_ingreso, semestre_actual, telefono, activo, fecha_registro)
				 VALUES ($1, $2, $3, $4, $5, $6, $7::nivel_academico, $8, $9, $10, true, NOW())
				 RETURNING id_usuario",
				[$matricula, $nombreCompleto, $correo, $hash, intval($rolRow['id_rol']), $idPrograma, $grado, $fechaIngreso, 1, trim($telefono)]
			);

			if (!$ins) {
				$dbError = $con->lastError();
				$con->closeDB();
				return ['success' => false, 'message' => $dbError ?: 'No se pudo crear el alumno.'];
			}

			$row = pg_fetch_assoc($ins);
			$con->closeDB();
			return ['success' => true, 'id_usuario' => $row['id_usuario'] ?? null];
		}
	}
?>