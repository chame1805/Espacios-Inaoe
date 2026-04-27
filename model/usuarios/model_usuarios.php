<?php
date_default_timezone_set("America/Mexico_City");

if (file_exists('./model/db_connection.php')) {
    require_once './model/db_connection.php';
} else if (file_exists('../../model/db_connection.php')) {
    require_once '../../model/db_connection.php';
} else if (file_exists('../../../model/db_connection.php')) {
    require_once '../../../model/db_connection.php';
}

class usuarios
{
    private function sendActivationEmail($correo, $nombreCompleto, $token) {
        require_once __DIR__ . '/../../services/auth_mailer.php';
        $base = $_ENV['APP_BASE_URL'] ?? getenv('APP_BASE_URL');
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
        $url = rtrim($base, '/') . '/controller/signin/controller_login.php?action=4&token=' . urlencode($token);
        $subject = 'Activa tu cuenta - Sistema INAOE';
        $html = '<p>Hola ' . htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') . ',</p>'
            . '<p>Se creó tu cuenta en el sistema. Actívala aquí:</p>'
            . '<p><a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '">Activar cuenta</a></p>'
            . '<p>El enlace vence en 24 horas.</p>';
        return auth_send_email($correo, $subject, $html);
    }

    /* ---- Listar todos los usuarios activos ---- */
    public function listUser()
    {
        $con = new DBconnection();
        $con->openDB();

        $res = $con->query("SELECT u.id_usuario, u.matricula, u.nombre_completo,
                                   u.correo_institucional, u.telefono, u.generacion,
                                   r.nombre AS rol,
                                   COALESCE(p.nombre_programa, 'N/A') AS programa,
                                   u.nivel_academico, u.fecha_ingreso, u.semestre_actual,
                                   DATE(u.fecha_registro) AS fecha_registro,
                                   u.activo
                            FROM usuarios u
                            INNER JOIN roles r ON u.id_rol = r.id_rol
                            LEFT JOIN programas_academicos p ON u.id_programa = p.id_programa
                            WHERE u.activo = true AND r.nombre = 'alumno'
                            ORDER BY u.id_usuario");
        $data = [];
        while ($row = pg_fetch_assoc($res)) {
            $data[] = $row;
        }
        $con->closeDB();
        return $data;
    }

    /* ---- Info de un usuario (para cuenta) ---- */
    public function getUserInfo($id_usuario)
    {
        $con = new DBconnection();
        $con->openDB();
        $id = intval($id_usuario);

        $res = $con->queryParams(
            "SELECT u.id_usuario, u.matricula, u.nombre_completo,
                    u.correo_institucional, u.telefono, u.generacion,
                    r.nombre AS rol,
                    CASE
                        WHEN p.nombre_programa IS NOT NULL THEN p.nombre_programa
                        WHEN u.nivel_academico IS NOT NULL THEN u.nivel_academico::text
                        ELSE 'Sin programa'
                    END AS programa,
                    DATE(u.fecha_registro) AS fecha_registro
             FROM usuarios u
             INNER JOIN roles r ON u.id_rol = r.id_rol
             LEFT JOIN programas_academicos p ON u.id_programa = p.id_programa
             WHERE u.id_usuario = $1",
            [$id]
        );
        $row = pg_fetch_assoc($res);
        $con->closeDB();
        return $row ?: [];
    }

    /* ---- Obtener datos para editar ---- */
    public function getUserInfoById($id_usuario)
    {
        $con = new DBconnection();
        $con->openDB();
        $id = intval($id_usuario);

        $res = $con->queryParams(
            "SELECT id_usuario, matricula, nombre_completo,
                    correo_institucional, telefono, generacion,
                    id_rol, id_programa
             FROM usuarios
             WHERE id_usuario = $1",
            [$id]
        );
        $row = pg_fetch_assoc($res);
        $con->closeDB();
        if ($row) {
            return ['status' => 200, 'data' => $row];
        }
        return ['status' => 404, 'data' => null];
    }

    /* ---- Cambiar contraseña (verifica actual) ---- */
    public function updatePassword($id_usuario, $currentPassword, $newPassword)
    {
        $con = new DBconnection();
        $con->openDB();
        $id = intval($id_usuario);

        $res = $con->queryParams("SELECT password_hash FROM usuarios WHERE id_usuario = $1", [$id]);
        $row = pg_fetch_assoc($res);
        if (!$row || !password_verify($currentPassword, $row['password_hash'])) {
            $con->closeDB();
            return false;
        }

        $newHash = password_hash($newPassword, PASSWORD_BCRYPT);
        $con->queryParams("UPDATE usuarios SET password_hash = $1, updated_at = NOW() WHERE id_usuario = $2",
                          [$newHash, $id]);
        $con->closeDB();
        return true;
    }

    /* ---- Cambiar contraseña (sin verificar actual, admin) ---- */
    public function updatePasswordWithoutCheck($id_usuario, $newPassword)
    {
        $con = new DBconnection();
        $con->openDB();
        $id = intval($id_usuario);

        try {
            $newHash = password_hash($newPassword, PASSWORD_BCRYPT);
            $con->queryParams("UPDATE usuarios SET password_hash = $1, updated_at = NOW() WHERE id_usuario = $2",
                              [$newHash, $id]);
            $con->closeDB();
            return ['status' => 200, 'error' => null];
        } catch (Exception $e) {
            $con->closeDB();
            return ['status' => 500, 'error' => $e->getMessage()];
        }
    }

    /* ---- Eliminar usuario (hard delete) ---- */
    public function deleteUser($id_usuario)
    {
        $con = new DBconnection();
        $con->openDB();
        $id = intval($id_usuario);

        try {
            // Liberar espacios activos del alumno
            $con->queryParams(
                "UPDATE espacios SET estado_actual = 'disponible'
                 WHERE id_espacio IN (
                     SELECT id_espacio FROM asignaciones_espacios
                     WHERE id_usuario = $1 AND estado_asignacion = 'aprobado' AND fecha_fin >= CURRENT_DATE
                 )",
                [$id]
            );

            // Desligar al usuario como aprobador/revisor en registros de otros alumnos
            $con->queryParams(
                "UPDATE asignaciones_espacios SET id_aprobado_por = NULL WHERE id_aprobado_por = $1",
                [$id]
            );
            $con->queryParams(
                "UPDATE solicitudes_espacios SET revisado_por = NULL WHERE revisado_por = $1",
                [$id]
            );

            // Eliminar sus asignaciones y solicitudes
            $con->queryParams("DELETE FROM asignaciones_espacios WHERE id_usuario = $1", [$id]);
            $con->queryParams("DELETE FROM solicitudes_espacios WHERE id_usuario = $1", [$id]);

            // Eliminar el usuario completamente
            $r = $con->queryParams("DELETE FROM usuarios WHERE id_usuario = $1", [$id]);
            $con->closeDB();
            return (pg_affected_rows($r) > 0)
                ? ['status' => 'success', 'message' => 'Usuario eliminado correctamente.']
                : ['status' => 'error',   'message' => 'Error al eliminar usuario.'];
        } catch (Exception $e) {
            $con->closeDB();
            return ['status' => 'error', 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    /* ---- Listar roles ---- */
    public function listRoles()
    {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->query("SELECT id_rol, nombre FROM roles ORDER BY id_rol");
        $data = [];
        while ($row = pg_fetch_assoc($res)) { $data[] = $row; }
        $con->closeDB();
        return $data;
    }

    /* ---- Listar programas (opcionalmente filtrados por nivel) ---- */
    public function listProgramas($nivel = null)
    {
        $con = new DBconnection();
        $con->openDB();
        $sql = "SELECT id_programa, nombre_programa FROM programas_academicos WHERE activo = true";
        if ($nivel) {
            $nivel_safe = $con->escape(strtolower(trim($nivel)));
            $sql .= " AND nivel = '$nivel_safe'";
        }
        $sql .= " ORDER BY nombre_programa";
        $res = $con->query($sql);
        $data = [];
        while ($row = pg_fetch_assoc($res)) { $data[] = $row; }
        $con->closeDB();
        return $data;
    }

    /* ---- Guardar nuevo usuario ---- */
    public function saveUser($nombre, $correo, $matricula, $id_rol, $id_programa, $telefono, $generacion, $password,
                             $nivel_academico = null, $fecha_ingreso = null, $semestre_actual = 1, $tutor_id = null)
    {
        $con = new DBconnection();
        $con->openDB();

        $hash = password_hash($password, PASSWORD_BCRYPT);
        $prog = $id_programa ? intval($id_programa) : null;
        $tutor = $tutor_id ? intval($tutor_id) : null;

        // Eliminar registros inactivos con el mismo correo o matrícula (restos de soft-delete antiguo)
        $inactRes = $con->queryParams(
            "SELECT id_usuario FROM usuarios
             WHERE (LOWER(correo_institucional) = LOWER($1) OR matricula = $2) AND activo = false",
            [$correo, $matricula]
        );
        while ($inactRow = pg_fetch_assoc($inactRes)) {
            $oldId = intval($inactRow['id_usuario']);
            $con->queryParams("UPDATE asignaciones_espacios SET id_aprobado_por = NULL WHERE id_aprobado_por = $1", [$oldId]);
            $con->queryParams("UPDATE solicitudes_espacios SET revisado_por = NULL WHERE revisado_por = $1", [$oldId]);
            $con->queryParams("DELETE FROM asignaciones_espacios WHERE id_usuario = $1", [$oldId]);
            $con->queryParams("DELETE FROM solicitudes_espacios WHERE id_usuario = $1", [$oldId]);
            $con->queryParams("DELETE FROM usuarios WHERE id_usuario = $1", [$oldId]);
        }

        // Verificar duplicados activos antes de insertar
        $dupRes = $con->queryParams(
            "SELECT correo_institucional, matricula FROM usuarios
             WHERE (LOWER(correo_institucional) = LOWER($1) OR matricula = $2) AND activo = true
             LIMIT 1",
            [$correo, $matricula]
        );
        if ($dupRes && ($dupRow = pg_fetch_assoc($dupRes))) {
            $con->closeDB();
            if (strtolower($dupRow['correo_institucional']) === strtolower($correo)) {
                return ['success' => false, 'message' => 'El correo institucional ya está registrado en el sistema.'];
            }
            return ['success' => false, 'message' => 'La matrícula ya está registrada en el sistema.'];
        }

        $res = $con->queryParams(
            "INSERT INTO usuarios (nombre_completo, correo_institucional, matricula, id_rol, id_programa,
                                   telefono, generacion, password_hash, nivel_academico, fecha_ingreso,
                                   semestre_actual, tutor_id, activo, email_verificado_at, activation_token, activation_token_expires_at, fecha_registro)
             VALUES ($1, $2, $3, $4, $5, $6, $7, $8, $9, $10, $11, $12, true, NOW(), NULL, NULL, NOW()) RETURNING id_usuario",
            [$nombre, $correo, $matricula, intval($id_rol), $prog, $telefono, $generacion, $hash,
             $nivel_academico, $fecha_ingreso, $semestre_actual, $tutor]
        );
        $row = pg_fetch_assoc($res);
        $con->closeDB();
        if (!$row) {
            return ['success' => false, 'message' => 'No se pudo crear el usuario.'];
        }
        return ['success' => true, 'id_usuario' => $row['id_usuario'], 'message' => 'Usuario creado y activo.'];
    }

    /* ---- Actualizar usuario ---- */
    public function updateUser($id_usuario, $nombre, $correo, $matricula, $id_rol, $id_programa, $telefono, $generacion,
                               $nivel_academico = null, $fecha_ingreso = null, $semestre_actual = 1, $tutor_id = null)
    {
        $con = new DBconnection();
        $con->openDB();
        $id   = intval($id_usuario);
        $prog = $id_programa ? intval($id_programa) : null;
        $tutor = $tutor_id ? intval($tutor_id) : null;

        try {
            $r = $con->queryParams(
                "UPDATE usuarios SET nombre_completo = $1, correo_institucional = $2, matricula = $3,
                        id_rol = $4, id_programa = $5, telefono = $6, generacion = $7,
                        nivel_academico = $8, fecha_ingreso = $9, semestre_actual = $10, tutor_id = $11,
                        updated_at = NOW()
                 WHERE id_usuario = $12",
                [$nombre, $correo, $matricula, intval($id_rol), $prog, $telefono, $generacion,
                 $nivel_academico, $fecha_ingreso, $semestre_actual, $tutor, $id]
            );
            $con->closeDB();
            return $r
                ? ['status' => 200, 'message' => 'Usuario actualizado correctamente']
                : ['status' => 500, 'message' => 'Fallo al actualizar usuario'];
        } catch (Exception $e) {
            $con->closeDB();
            return ['status' => 500, 'message' => 'Error: ' . $e->getMessage()];
        }
    }
}
