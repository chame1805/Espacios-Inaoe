<?php
	date_default_timezone_set("America/Mexico_City");
	require_once  '../../model/db_connection.php';

	class login {

		function loginUser($correo, $password){
			session_start();
			$con = new DBconnection();
			$con->openDB();

			$res = $con->queryParams(
				"SELECT u.id_usuario, u.correo_institucional, u.nombre_completo,
				        u.password_hash, r.nombre AS rol_nombre, r.id_rol
				 FROM   usuarios u
				 INNER JOIN roles r ON u.id_rol = r.id_rol
				 WHERE  u.correo_institucional = $1
				   AND  u.activo = true",
				[trim($correo)]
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
	}
?>