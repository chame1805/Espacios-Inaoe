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
        $base = getenv('APP_BASE_URL') ?: 'http://localhost:8085';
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
                            WHERE u.activo = true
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

    /* ---- Eliminar usuario (soft delete) ---- */
    public function deleteUser($id_usuario)
    {
        $con = new DBconnection();
        $con->openDB();
        $id = intval($id_usuario);

        try {
            $r = $con->queryParams("UPDATE usuarios SET activo = false, updated_at = NOW() WHERE id_usuario = $1", [$id]);
            $con->closeDB();
            return $r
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

    /* ---- Listar programas ---- */
    public function listProgramas()
    {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->query("SELECT id_programa, nombre_programa FROM programas_academicos WHERE activo = true ORDER BY nombre_programa");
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
