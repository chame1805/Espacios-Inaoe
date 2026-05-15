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
        $url     = rtrim($base, '/') . '/controller/signin/controller_login.php?action=4&token=' . urlencode($token);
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

    /* ---- Listar todos los alumnos (activos e inactivos) ---- */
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
                                   u.activo,
                                   u.email_verificado_at
                            FROM usuarios u
                            INNER JOIN roles r ON u.id_rol = r.id_rol
                            LEFT JOIN programas_academicos p ON u.id_programa = p.id_programa
                            WHERE r.nombre = 'alumno'
                            ORDER BY u.activo DESC, u.id_usuario");
        $data = [];
        while ($row = pg_fetch_assoc($res)) {
            $data[] = $row;
        }
        $con->closeDB();
        return $data;
    }

    /* ---- Activar cuenta manualmente (sin correo) ---- */
    public function activateUserByAdmin($id_usuario)
    {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->queryParams(
            "UPDATE usuarios
             SET activo                      = true,
                 email_verificado_at         = NOW(),
                 activation_token            = NULL,
                 activation_token_expires_at = NULL,
                 updated_at                  = NOW()
             WHERE id_usuario = $1",
            [intval($id_usuario)]
        );
        $ok = $res && pg_affected_rows($res) > 0;
        $con->closeDB();
        return ['success' => $ok];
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
                    id_rol, id_programa,
                    nivel_academico::text AS nivel_academico,
                    fecha_ingreso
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

    /* ---- Actualizar datos propios del usuario ---- */
    public function updateMisDatos($id_usuario, $nombre, $matricula, $correo, $telefono,
                                   $nivel_academico, $id_programa, $fecha_ingreso)
    {
        require_once __DIR__ . '/../../services/auth_mailer.php';

        $con = new DBconnection();
        $con->openDB();
        $id = intval($id_usuario);

        // Obtener correo actual
        $rowActual = pg_fetch_assoc($con->queryParams(
            "SELECT correo_institucional, nombre_completo FROM usuarios WHERE id_usuario = \$1", [$id]
        ));
        $correoActual = $rowActual['correo_institucional'] ?? '';
        $nombreUser   = trim($nombre) ?: ($rowActual['nombre_completo'] ?? '');
        $correoNuevo  = trim($correo);
        $emailCambia  = $correoNuevo && strtolower($correoNuevo) !== strtolower($correoActual);

        // Actualizar todo excepto el correo (si cambia, queda pendiente)
        $con->queryParams(
            "UPDATE usuarios
             SET nombre_completo = \$1, matricula = \$2, telefono = \$3,
                 nivel_academico = \$4, id_programa = \$5, fecha_ingreso = \$6,
                 updated_at = NOW()
             WHERE id_usuario = \$7",
            [
                trim($nombre),
                trim($matricula),
                trim($telefono),
                $nivel_academico ?: null,
                $id_programa     ?: null,
                $fecha_ingreso   ?: null,
                $id
            ]
        );

        $result = ['success' => true, 'email_pendiente' => false];

        if ($emailCambia) {
            $token   = bin2hex(random_bytes(32));
            $expiry  = date('Y-m-d H:i:s', strtotime('+24 hours'));

            $con->queryParams(
                "UPDATE usuarios
                 SET pending_email = \$1, email_change_token = \$2,
                     email_change_token_expires_at = \$3
                 WHERE id_usuario = \$4",
                [$correoNuevo, $token, $expiry, $id]
            );

            $base = $_ENV['APP_BASE_URL'] ?? getenv('APP_BASE_URL') ?? '';
            if (!$base) {
                $envFile = __DIR__ . '/../../.env';
                if (file_exists($envFile)) {
                    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                        if (strpos(trim($line), '#') === 0) continue;
                        [$k, $v] = array_pad(explode('=', $line, 2), 2, '');
                        if (trim($k) === 'APP_BASE_URL') { $base = trim($v); break; }
                    }
                }
            }
            $linkConfirmar = rtrim($base, '/') . '/controller/usuarios/controller_usuarios.php?action=confirm_email&token=' . urlencode($token);

            // Correo al nuevo email: verificación
            auth_send_email(
                $correoNuevo,
                'Confirma tu nuevo correo - Sistema INAOE',
                '<p>Hola ' . htmlspecialchars($nombreUser, ENT_QUOTES, 'UTF-8') . ',</p>'
                . '<p>Se solicitó cambiar el correo de tu cuenta en el Sistema INAOE a esta dirección.</p>'
                . '<p>Para confirmar, haz clic en el siguiente enlace:</p>'
                . '<p><a href="' . htmlspecialchars($linkConfirmar, ENT_QUOTES, 'UTF-8') . '">Confirmar nuevo correo</a></p>'
                . '<p>El enlace vence en 24 horas. Si no solicitaste este cambio, ignora este mensaje.</p>'
            );

            // Correo al email anterior: aviso de seguridad
            if ($correoActual) {
                auth_send_email(
                    $correoActual,
                    'Aviso de seguridad: cambio de correo solicitado - INAOE',
                    '<p>Hola ' . htmlspecialchars($nombreUser, ENT_QUOTES, 'UTF-8') . ',</p>'
                    . '<p>Se solicitó cambiar el correo de tu cuenta a <strong>' . htmlspecialchars($correoNuevo, ENT_QUOTES, 'UTF-8') . '</strong>.</p>'
                    . '<p>El cambio se aplicará solo si se confirma desde el nuevo correo.</p>'
                    . '<p>Si no fuiste tú, comunícate con el administrador del sistema de inmediato.</p>'
                );
            }

            $result['email_pendiente'] = true;
            $result['mensaje'] = 'Los demás datos se guardaron. Revisa <strong>' . htmlspecialchars($correoNuevo, ENT_QUOTES, 'UTF-8') . '</strong> para confirmar el cambio de correo.';
        }

        $con->closeDB();
        return $result;
    }

    /* ---- Confirmar cambio de correo por token ---- */
    public function confirmEmailChange($token)
    {
        $con = new DBconnection();
        $con->openDB();

        $res = $con->queryParams(
            "SELECT id_usuario, pending_email, email_change_token_expires_at
             FROM usuarios
             WHERE email_change_token = \$1 AND pending_email IS NOT NULL",
            [trim($token)]
        );
        $row = pg_fetch_assoc($res);

        if (!$row) {
            $con->closeDB();
            return ['success' => false, 'message' => 'Token inválido.'];
        }
        if (strtotime($row['email_change_token_expires_at']) < time()) {
            $con->closeDB();
            return ['success' => false, 'message' => 'El enlace de verificación ha vencido.'];
        }

        $con->queryParams(
            "UPDATE usuarios
             SET correo_institucional              = pending_email,
                 pending_email                    = NULL,
                 email_change_token               = NULL,
                 email_change_token_expires_at    = NULL,
                 updated_at                       = NOW()
             WHERE id_usuario = \$1",
            [intval($row['id_usuario'])]
        );
        $con->closeDB();
        return ['success' => true];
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

            // Desligar referencias FK en otras tablas
            $con->queryParams("UPDATE asignaciones_espacios SET id_aprobado_por = NULL WHERE id_aprobado_por = $1", [$id]);
            $con->queryParams("UPDATE solicitudes_espacios SET revisado_por = NULL WHERE revisado_por = $1", [$id]);
            $con->queryParams("UPDATE historial_tramites SET cambiado_por = NULL WHERE cambiado_por = $1", [$id]);
            $con->queryParams("UPDATE expedientes_grado SET id_tutor = NULL WHERE id_tutor = $1", [$id]);
            $con->queryParams("UPDATE documentos_expediente SET revisado_por = NULL WHERE revisado_por = $1", [$id]);
            $con->queryParams("UPDATE validaciones_expediente SET id_validador = NULL WHERE id_validador = $1", [$id]);

            // Eliminar registros propios del usuario
            $con->queryParams("DELETE FROM notificaciones WHERE id_usuario = $1", [$id]);
            $con->queryParams("DELETE FROM validaciones_expediente WHERE id_validador = $1", [$id]);
            $con->queryParams("DELETE FROM documentos_expediente WHERE revisado_por = $1", [$id]);
            $con->queryParams("DELETE FROM expedientes_grado WHERE id_alumno = $1", [$id]);
            $con->queryParams("DELETE FROM reportes WHERE generado_por = $1", [$id]);
            $con->queryParams("DELETE FROM asignaciones_espacios WHERE id_usuario = $1", [$id]);
            $con->queryParams("DELETE FROM solicitudes_espacios WHERE id_usuario = $1", [$id]);

            // Eliminar el usuario completamente
            $r = $con->queryParams("DELETE FROM usuarios WHERE id_usuario = $1", [$id]);
            $ok = $r && pg_affected_rows($r) > 0;
            $con->closeDB();
            return $ok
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
