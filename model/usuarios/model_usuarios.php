<?php
date_default_timezone_set("America/Mexico_City"); // fija la zona horaria de PHP para que coincida con la de la BD

// Modelo de acceso a datos del módulo "usuarios": administración de cuentas de alumnos (CRUD, cambio
// de contraseña, cambio de correo con verificación, activación manual por admin).
class usuarios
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

    /* ---- Listar todos los alumnos (activos e inactivos) ---- */
    public function listUser()
    {
        $res = $this->query("SELECT u.id_usuario, u.matricula, u.nombre_completo,
                                   u.correo_institucional, u.telefono,
                                   r.nombre AS rol,
                                   COALESCE(p.nombre_programa, 'N/A') AS programa,
                                   u.nivel_academico, u.fecha_ingreso,
                                   DATE(u.fecha_registro) AS fecha_registro,
                                   u.activo,
                                   u.email_verificado_at
                            FROM usuarios u
                            INNER JOIN roles r ON u.id_rol = r.id_rol
                            LEFT JOIN programas_academicos p ON u.id_programa = p.id_programa
                            WHERE r.nombre = 'alumno'
                            ORDER BY u.activo DESC, u.id_usuario");
        $data = []; // acumulador de filas
        while ($row = pg_fetch_assoc($res)) { // recorre el cursor fila por fila
            $data[] = $row;
        }
        return $data;
    }

    /* ---- Activar cuenta manualmente (sin correo) ---- */
    public function activateUserByAdmin($id_usuario)
    {
        $res = $this->queryParams(
            "UPDATE usuarios
             SET activo                      = true,
                 email_verificado_at         = NOW(),
                 activation_token            = NULL,
                 activation_token_expires_at = NULL,
                 updated_at                  = NOW()
             WHERE id_usuario = $1",
            [intval($id_usuario)]
        );
        $ok = $res && pg_affected_rows($res) > 0; // true si sí se activó una fila
        return ['success' => $ok];
    }

    /* ---- Info de un usuario (para cuenta) ---- */
    public function getUserInfo($id_usuario)
    {
        $id = intval($id_usuario);

        $res = $this->queryParams(
            "SELECT u.id_usuario, u.matricula, u.nombre_completo,
                    u.correo_institucional, u.telefono,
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
        return $row ?: []; // array vacío si no existe
    }

    /* ---- Obtener datos para editar ---- */
    public function getUserInfoById($id_usuario)
    {
        $id = intval($id_usuario);

        $res = $this->queryParams(
            "SELECT id_usuario, matricula, nombre_completo,
                    correo_institucional, telefono,
                    id_rol, id_programa,
                    nivel_academico::text AS nivel_academico,
                    fecha_ingreso
             FROM usuarios
             WHERE id_usuario = $1",
            [$id]
        );
        $row = pg_fetch_assoc($res);
        if ($row) { // usuario encontrado
            return ['status' => 200, 'data' => $row];
        }
        return ['status' => 404, 'data' => null]; // no existe ese id
    }

    /* ---- Cambiar contraseña (verifica actual) ---- */
    public function updatePassword($id_usuario, $currentPassword, $newPassword)
    {
        $id = intval($id_usuario);

        $res = $this->queryParams("SELECT password_hash FROM usuarios WHERE id_usuario = $1", [$id]);
        $row = pg_fetch_assoc($res);
        if (!$row || !password_verify($currentPassword, $row['password_hash'])) { // no existe el usuario, o la contraseña actual no coincide
            return false;
        }

        $newHash = password_hash($newPassword, PASSWORD_BCRYPT); // hash seguro de la nueva contraseña
        $this->queryParams("UPDATE usuarios SET password_hash = $1, updated_at = NOW() WHERE id_usuario = $2",
                          [$newHash, $id]);
        return true;
    }

    /* ---- Actualizar datos propios del usuario ---- */
    // Actualiza el perfil del propio alumno; si cambia el correo, no lo aplica de inmediato: manda un
    // token de verificación al correo nuevo y un aviso de seguridad al correo anterior.
    public function updateMisDatos($id_usuario, $nombre, $matricula, $correo, $telefono,
                                   $nivel_academico, $id_programa, $fecha_ingreso)
    {
        require_once __DIR__ . '/../mailer.php'; // funciones de envío de correo

        $id = intval($id_usuario);

        // Obtener correo actual
        $rowActual = pg_fetch_assoc($this->queryParams(
            "SELECT correo_institucional, nombre_completo FROM usuarios WHERE id_usuario = \$1", [$id]
        ));
        $correoActual = $rowActual['correo_institucional'] ?? ''; // correo que tenía antes del cambio
        $nombreUser   = trim($nombre) ?: ($rowActual['nombre_completo'] ?? ''); // nombre nuevo, o el actual si vino vacío
        $correoNuevo  = trim($correo); // correo que se está pidiendo
        $emailCambia  = $correoNuevo && strtolower($correoNuevo) !== strtolower($correoActual); // true solo si de verdad cambió

        // Actualizar todo excepto el correo (si cambia, queda pendiente)
        $this->queryParams(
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

        $result = ['success' => true, 'email_pendiente' => false]; // respuesta base; se completa abajo si el correo cambió

        if ($emailCambia) { // el usuario pidió cambiar su correo institucional
            $token   = bin2hex(random_bytes(32)); // token para confirmar el cambio de correo
            $expiry  = date('Y-m-d H:i:s', strtotime('+24 hours')); // vence en 24 horas

            $this->queryParams( // guarda el correo nuevo como "pendiente" hasta que se confirme
                "UPDATE usuarios
                 SET pending_email = \$1, email_change_token = \$2,
                     email_change_token_expires_at = \$3
                 WHERE id_usuario = \$4",
                [$correoNuevo, $token, $expiry, $id]
            );

            // Correo al nuevo email: verificación (la plantilla HTML vive en model/mailer.php)
            auth_send_confirmacion_correo_email($correoNuevo, $nombreUser, $token);

            // Correo al email anterior: aviso de seguridad
            if ($correoActual) { // solo si el usuario ya tenía un correo previo registrado
                auth_send_aviso_cambio_correo_email($correoActual, $nombreUser, $correoNuevo);
            }

            $result['email_pendiente'] = true; // avisa al frontend que el correo aún no se aplicó
            $result['correo_pendiente'] = $correoNuevo; // dato crudo; el formato/resaltado lo decide la vista
            $result['mensaje'] = 'Los demás datos se guardaron. Revisa ' . $correoNuevo . ' para confirmar el cambio de correo.';
        }

        return $result;
    }

    /* ---- Confirmar cambio de correo por token ---- */
    // Aplica el cambio de correo pendiente si el token es válido y no ha vencido.
    public function confirmEmailChange($token)
    {
        $res = $this->queryParams(
            "SELECT id_usuario, pending_email, email_change_token_expires_at
             FROM usuarios
             WHERE email_change_token = \$1 AND pending_email IS NOT NULL",
            [trim($token)]
        );
        $row = pg_fetch_assoc($res);

        if (!$row) { // no existe ningún cambio pendiente con ese token
            return ['success' => false, 'message' => 'Token inválido.'];
        }
        if (strtotime($row['email_change_token_expires_at']) < time()) { // el token ya venció
            return ['success' => false, 'message' => 'El enlace de verificación ha vencido.'];
        }

        $this->queryParams( // aplica el correo pendiente como el correo definitivo y limpia los campos temporales
            "UPDATE usuarios
             SET correo_institucional              = pending_email,
                 pending_email                    = NULL,
                 email_change_token               = NULL,
                 email_change_token_expires_at    = NULL,
                 updated_at                       = NOW()
             WHERE id_usuario = \$1",
            [intval($row['id_usuario'])]
        );
        return ['success' => true];
    }

    /* ---- Cambiar contraseña (sin verificar actual, admin) ---- */
    public function updatePasswordWithoutCheck($id_usuario, $newPassword)
    {
        $id = intval($id_usuario);

        try {
            $newHash = password_hash($newPassword, PASSWORD_BCRYPT); // hash de la nueva contraseña
            $this->queryParams("UPDATE usuarios SET password_hash = $1, updated_at = NOW() WHERE id_usuario = $2",
                              [$newHash, $id]);
            return ['status' => 200, 'error' => null];
        } catch (Exception $e) { // captura cualquier error inesperado de BD
            return ['status' => 500, 'error' => $e->getMessage()];
        }
    }

    /* ---- Eliminar usuario (hard delete) ---- */
    // Borra un usuario por completo: libera sus espacios activos, desliga referencias FK en otras
    // tablas (para no dejarlas huérfanas) y borra sus propios registros antes del usuario mismo.
    public function deleteUser($id_usuario)
    {
        $id = intval($id_usuario);

        try {
            // Liberar espacios activos del alumno
            $this->queryParams(
                "UPDATE espacios SET estado_actual = 'disponible'
                 WHERE id_espacio IN (
                     SELECT id_espacio FROM asignaciones_espacios
                     WHERE id_usuario = $1 AND estado_asignacion = 'aprobado' AND fecha_fin >= CURRENT_DATE
                 )",
                [$id]
            );

            // Desligar referencias FK en otras tablas
            $this->queryParams("UPDATE asignaciones_espacios SET id_aprobado_por = NULL WHERE id_aprobado_por = $1", [$id]); // quita al usuario como "aprobador" de otras asignaciones
            $this->queryParams("UPDATE solicitudes_espacios SET revisado_por = NULL WHERE revisado_por = $1", [$id]); // quita al usuario como "revisor" de otras solicitudes

            // Eliminar registros propios del usuario
            $this->queryParams("DELETE FROM asignaciones_espacios WHERE id_usuario = $1", [$id]);
            $this->queryParams("DELETE FROM solicitudes_espacios WHERE id_usuario = $1", [$id]);

            // Eliminar el usuario completamente
            $r = $this->queryParams("DELETE FROM usuarios WHERE id_usuario = $1", [$id]);
            $ok = $r && pg_affected_rows($r) > 0;
            return $ok
                ? ['status' => 'success', 'message' => 'Usuario eliminado correctamente.']
                : ['status' => 'error',   'message' => 'Error al eliminar usuario.'];
        } catch (Exception $e) { // captura cualquier error inesperado durante el borrado en cascada
            return ['status' => 'error', 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    /* ---- Listar roles ---- */
    public function listRoles()
    {
        $res = $this->query("SELECT id_rol, nombre FROM roles ORDER BY id_rol");
        $data = [];
        while ($row = pg_fetch_assoc($res)) { $data[] = $row; }
        return $data;
    }

    /* ---- Listar programas (opcionalmente filtrados por nivel) ---- */
    public function listProgramas($nivel = null)
    {
        $sql = "SELECT id_programa, nombre_programa FROM programas_academicos WHERE activo = true";
        if ($nivel) { // si se pidió filtrar por nivel académico
            $nivel_safe = $this->escape(strtolower(trim($nivel))); // escapado manual porque se concatena directo (no hay placeholder aquí)
            $sql .= " AND nivel = '$nivel_safe'";
        }
        $sql .= " ORDER BY nombre_programa";
        $res = $this->query($sql);
        $data = [];
        while ($row = pg_fetch_assoc($res)) { $data[] = $row; }
        return $data;
    }

    /* ---- Guardar nuevo usuario ---- */
    // Crea un usuario nuevo desde el panel de admin: ya activo y con correo verificado (a diferencia
    // del autorregistro, que exige activación por correo).
    public function saveUser($nombre, $correo, $matricula, $id_rol, $id_programa, $telefono, $password,
                             $nivel_academico = null, $fecha_ingreso = null)
    {
        $hash = password_hash($password, PASSWORD_BCRYPT); // hash seguro de la contraseña
        $prog = $id_programa ? intval($id_programa) : null; // programa opcional

        // Eliminar registros inactivos con el mismo correo o matrícula (restos de soft-delete antiguo)
        $inactRes = $this->queryParams(
            "SELECT id_usuario FROM usuarios
             WHERE (LOWER(correo_institucional) = LOWER($1) OR matricula = $2) AND activo = false",
            [$correo, $matricula]
        );
        while ($inactRow = pg_fetch_assoc($inactRes)) { // por cada cuenta inactiva encontrada con ese correo/matrícula
            $oldId = intval($inactRow['id_usuario']);
            $this->queryParams("UPDATE asignaciones_espacios SET id_aprobado_por = NULL WHERE id_aprobado_por = $1", [$oldId]);
            $this->queryParams("UPDATE solicitudes_espacios SET revisado_por = NULL WHERE revisado_por = $1", [$oldId]);
            $this->queryParams("DELETE FROM asignaciones_espacios WHERE id_usuario = $1", [$oldId]);
            $this->queryParams("DELETE FROM solicitudes_espacios WHERE id_usuario = $1", [$oldId]);
            $this->queryParams("DELETE FROM usuarios WHERE id_usuario = $1", [$oldId]); // libera el correo/matrícula para el nuevo usuario
        }

        // Verificar duplicados activos antes de insertar
        $dupRes = $this->queryParams(
            "SELECT correo_institucional, matricula FROM usuarios
             WHERE (LOWER(correo_institucional) = LOWER($1) OR matricula = $2) AND activo = true
             LIMIT 1",
            [$correo, $matricula]
        );
        if ($dupRes && ($dupRow = pg_fetch_assoc($dupRes))) { // ya existe una cuenta activa con ese correo o matrícula
            if (strtolower($dupRow['correo_institucional']) === strtolower($correo)) { // identifica cuál de los dos campos es el duplicado
                return ['success' => false, 'message' => 'El correo institucional ya está registrado en el sistema.'];
            }
            return ['success' => false, 'message' => 'La matrícula ya está registrada en el sistema.'];
        }

        $res = $this->queryParams(
            "INSERT INTO usuarios (nombre_completo, correo_institucional, matricula, id_rol, id_programa,
                                   telefono, password_hash, nivel_academico, fecha_ingreso,
                                   activo, email_verificado_at, activation_token, activation_token_expires_at, fecha_registro)
             VALUES ($1, $2, $3, $4, $5, $6, $7, $8, $9, true, NOW(), NULL, NULL, NOW()) RETURNING id_usuario",
            [$nombre, $correo, $matricula, intval($id_rol), $prog, $telefono, $hash,
             $nivel_academico, $fecha_ingreso]
        );
        $row = pg_fetch_assoc($res);
        if (!$row) { // falló la inserción
            return ['success' => false, 'message' => 'No se pudo crear el usuario.'];
        }
        return ['success' => true, 'id_usuario' => $row['id_usuario'], 'message' => 'Usuario creado y activo.'];
    }

    /* ---- Actualizar usuario ---- */
    public function updateUser($id_usuario, $nombre, $correo, $matricula, $id_rol, $id_programa, $telefono,
                               $nivel_academico = null, $fecha_ingreso = null)
    {
        $id   = intval($id_usuario);
        $prog = $id_programa ? intval($id_programa) : null;

        try {
            $r = $this->queryParams(
                "UPDATE usuarios SET nombre_completo = $1, correo_institucional = $2, matricula = $3,
                        id_rol = $4, id_programa = $5, telefono = $6,
                        nivel_academico = $7, fecha_ingreso = $8,
                        updated_at = NOW()
                 WHERE id_usuario = $9",
                [$nombre, $correo, $matricula, intval($id_rol), $prog, $telefono,
                 $nivel_academico, $fecha_ingreso, $id]
            );
            return $r
                ? ['status' => 200, 'message' => 'Usuario actualizado correctamente']
                : ['status' => 500, 'message' => 'Fallo al actualizar usuario'];
        } catch (Exception $e) { // captura cualquier error inesperado de BD
            return ['status' => 500, 'message' => 'Error: ' . $e->getMessage()];
        }
    }
}
