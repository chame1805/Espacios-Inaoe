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
			$grado = intval($gradoEnCurso);
			$fechaIngreso = trim($ingreso);
			$programa = trim(strtolower($programa));

			if ($nombreCompleto === '' || $correo === '' || $matricula === '' || $programa === '' || $fechaIngreso === '' || $grado <= 0 || $password === '') {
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

			$permitidos = ['licenciatura', 'maestria', 'doctorado', 'especialidad'];
			if (!in_array($programa, $permitidos, true)) {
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

			$hash = password_hash($password, PASSWORD_BCRYPT);
			$ins = @$con->queryParams(
				"INSERT INTO usuarios (matricula, nombre_completo, correo_institucional, password_hash, id_rol, nivel_academico, fecha_ingreso, semestre_actual, telefono, activo, fecha_registro)
				 VALUES ($1, $2, $3, $4, $5, $6::nivel_academico, $7, $8, $9, true, NOW())
				 RETURNING id_usuario",
				[$matricula, $nombreCompleto, $correo, $hash, intval($rolRow['id_rol']), $programa, $fechaIngreso, $grado, trim($telefono)]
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