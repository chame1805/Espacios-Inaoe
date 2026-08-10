<?php
date_default_timezone_set("America/Mexico_City"); // fija la zona horaria de PHP para que coincida con la de la BD

// Modelo de acceso a datos del módulo "asignaciones": asignación directa de un espacio a un alumno por el admin.
class asignaciones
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

    // Calcula la fecha en que vence el espacio de un alumno según su nivel académico: 1 año (especialidad),
    // 3 años (maestría) o 5 años (doctorado), contados desde su fecha de ingreso.
    private function calcularFechaFinPorNivel($id_usuario) {
        $res = $this->queryParams(
            "SELECT nivel_academico::text AS nivel, fecha_ingreso FROM usuarios WHERE id_usuario = $1 LIMIT 1",
            [intval($id_usuario)]
        );
        $row = $res ? pg_fetch_assoc($res) : null;
        if (!$row || !$row['fecha_ingreso']) return null; // sin usuario o sin fecha de ingreso, no se puede calcular
        $nivel = strtolower(trim($row['nivel'] ?? '')); // nivel normalizado
        if ($nivel === 'especialidad') {
            $years = 1; // especialidad dura 1 año
        } else {
            $years = ($nivel === 'maestria' || $nivel === 'maestría') ? 3 : 5; // maestría 3 años, doctorado (default) 5 años
        }
        return date('Y-m-d', strtotime($row['fecha_ingreso'] . ' +' . $years . ' years')); // fecha de ingreso + N años
    }

    // Trae todas las asignaciones con datos del alumno, espacio, edificio y quién la aprobó; marca si ya venció.
    public function listAsignaciones() {
        $res = $this->query(
            "SELECT a.id_asignacion,
                    u.nombre_completo    AS alumno,
                    u.correo_institucional,
                    e.codigo_espacio,
                    e.nombre_espacio,
                    ed.nombre_edificio,
                    a.fecha_inicio,
                    a.fecha_fin,
                    a.horario_dias,
                    a.hora_inicio,
                    a.hora_fin,
                    a.estado_asignacion,
                    a.observaciones,
                    ap.nombre_completo   AS aprobado_por_nombre,
                    CASE WHEN a.fecha_fin < CURRENT_DATE
                         THEN true ELSE false END AS vencida
             FROM   asignaciones_espacios a
             INNER JOIN usuarios  u  ON a.id_usuario      = u.id_usuario
             INNER JOIN espacios  e  ON a.id_espacio       = e.id_espacio
             INNER JOIN edificios ed ON e.id_edificio      = ed.id_edificio
             LEFT  JOIN usuarios  ap ON a.id_aprobado_por  = ap.id_usuario
             ORDER BY a.fecha_fin DESC"
        );
        $data = []; // acumulador de filas
        while ($row = pg_fetch_assoc($res)) { // recorre el cursor fila por fila
            $data[] = $row;
        }
        return $data;
    }

    // Trae una asignación por su id, con nombre del alumno y del espacio.
    public function getAsignacion($id) {
        $res = $this->queryParams(
            "SELECT a.*, u.nombre_completo AS alumno, e.codigo_espacio, e.nombre_espacio
             FROM   asignaciones_espacios a
             INNER JOIN usuarios u ON a.id_usuario = u.id_usuario
             INNER JOIN espacios e ON a.id_espacio = e.id_espacio
             WHERE  a.id_asignacion = $1",
            [intval($id)]
        );
        $row = pg_fetch_assoc($res);
        return $row ?: []; // array vacío si no existe
    }

    // Asigna un espacio directamente a un alumno (flujo de admin, sin pasar por solicitud/aprobación):
    // crea una solicitud ya aprobada, crea la asignación activa, marca el espacio ocupado y notifica por correo.
    public function saveAsignacion($id_usuario, $id_espacio, $id_aprobado_por,
                                   $fecha_inicio, $fecha_fin, $horario_dias,
                                   $hora_inicio, $hora_fin, $observaciones, $id_periodo = null) {
        // Verificar si el alumno ya tiene una asignación activa en un espacio vigente
        $dupRes = $this->queryParams(
            "SELECT a.id_asignacion FROM asignaciones_espacios a
             INNER JOIN espacios e ON a.id_espacio = e.id_espacio
             WHERE a.id_usuario = $1 AND a.estado_asignacion = 'aprobado'
               AND a.fecha_fin >= CURRENT_DATE AND e.activo = true
             LIMIT 1",
            [intval($id_usuario)]
        );
        if ($dupRes && pg_fetch_assoc($dupRes)) { // ya tiene un espacio vigente, no se permite otro
            return ['success' => false, 'message' => 'El alumno ya tiene un espacio asignado activo.'];
        }

        // Verifica que el periodo elegido exista y esté activo o próximo.
        $periodoRes = $this->queryParams(
            "SELECT id FROM periodos WHERE id = $1 AND (activo = true OR proximo = true) LIMIT 1",
            [intval($id_periodo)]
        );
        $periodoRow = $periodoRes ? pg_fetch_assoc($periodoRes) : null;
        if (!$periodoRow) { // periodo inválido
            return ['success' => false, 'message' => 'Selecciona un periodo válido.'];
        }
        $idPeriodoValidado = intval($periodoRow['id']);

        $fecha_fin = $this->calcularFechaFinPorNivel($id_usuario); // recalcula fecha_fin real según nivel académico (sobreescribe el parámetro recibido)

        // Crear solicitud ya aprobada (asignación directa por admin)
        $solRes = $this->queryParams(
            "INSERT INTO solicitudes_espacios
                (id_usuario, id_espacio_solicitado, tipo_solicitud,
                 fecha_inicio_solicitada, fecha_fin_solicitada,
                 hora_inicio_solicitada, hora_fin_solicitada,
                 motivo, notas_adicionales, terminos_aceptados,
                 estado, revisado_por, fecha_revision)
             VALUES ($1,$2,'nueva_asignacion',$3,$4,$5,$6,$7,$8,true,
                     'aprobado',$9,NOW())
             RETURNING id_solicitud",
            [
                intval($id_usuario), intval($id_espacio), // $1, $2
                $fecha_inicio, $fecha_fin, // $3, $4
                $hora_inicio ?: null, // $5
                $hora_fin    ?: null, // $6
                'ASIGNACIÓN DIRECTA POR ADMINISTRADOR', // $7: motivo fijo, deja constancia de que fue el admin
                trim($observaciones), // $8
                intval($id_aprobado_por) // $9
            ]
        );
        if (!$solRes) { // falló la inserción de la solicitud
            return ['success' => false];
        }

        // Crear la asignación activa directamente
        $this->queryParams(
            "INSERT INTO asignaciones_espacios
                (id_usuario, id_espacio, id_aprobado_por,
                 fecha_inicio, fecha_fin, fecha_entrega_llave,
                 hora_inicio, hora_fin, terminos_aceptados, estado_asignacion)
             VALUES ($1,$2,$3,$4,$5,$4,$6,$7,true,'aprobado')",
            [
                intval($id_usuario), intval($id_espacio), intval($id_aprobado_por),
                $fecha_inicio, $fecha_fin,
                $hora_inicio ?: null,
                $hora_fin    ?: null
            ]
        );

        // Marcar espacio como ocupado directamente
        $this->queryParams(
            "UPDATE espacios SET estado_actual = 'ocupado' WHERE id_espacio = $1",
            [intval($id_espacio)]
        );

        // Asignación directa por admin: se marca el "Sí" en el periodo que el admin eligió
        // en el formulario, igual que cuando el alumno elige periodo al mandar su solicitud.
        $this->queryParams( // primero limpia el "Sí" de cualquier otro periodo activo/próximo del alumno
            "UPDATE alumno_periodos SET asistio = false
             WHERE id_usuario = \$1 AND id_periodo <> \$2
               AND id_periodo IN (SELECT id FROM periodos WHERE activo = true OR proximo = true)",
            [intval($id_usuario), $idPeriodoValidado]
        );
        $this->queryParams( // luego marca "Sí" en el periodo elegido (inserta o actualiza si ya existía la fila)
            "INSERT INTO alumno_periodos (id_usuario, id_periodo, asistio)
             VALUES (\$1, \$2, true)
             ON CONFLICT (id_usuario, id_periodo) DO UPDATE SET asistio = true",
            [intval($id_usuario), $idPeriodoValidado]
        );

        $row = pg_fetch_assoc($solRes); // fila con el id de la solicitud creada

        // Enviar correo de notificación al alumno
        $userRes = $this->queryParams(
            "SELECT u.correo_institucional, u.nombre_completo, e.nombre_espacio, e.codigo_espacio
             FROM   usuarios u, espacios e
             WHERE  u.id_usuario = $1 AND e.id_espacio = $2",
            [intval($id_usuario), intval($id_espacio)]
        );
        $userRow = pg_fetch_assoc($userRes);

        if ($userRow) { // solo intenta enviar el correo si se encontraron los datos
            require_once __DIR__ . '/../mailer.php'; // carga las funciones de envío de correo (la plantilla HTML vive ahí, no en el modelo)
            auth_send_espacio_asignado_email(
                $userRow['correo_institucional'],
                $userRow['nombre_completo'],
                $userRow['nombre_espacio'],
                $userRow['codigo_espacio'],
                $fecha_inicio,
                $fecha_fin
            ); // envía el correo (no bloquea el resultado si falla)
        }

        return ['success' => true, 'id' => $row['id_solicitud']];
    }

    // Cambia el estado de una asignación (p. ej. a 'cancelado'); si se cancela, libera el espacio,
    // cancela la solicitud aprobada asociada y le quita el "Sí" del periodo al alumno.
    public function updateEstado($id, $estado) {
        // Obtener espacio y usuario de la asignacion antes de actualizar
        $espRes = $this->queryParams(
            "SELECT id_espacio, id_usuario FROM asignaciones_espacios WHERE id_asignacion = $1",
            [intval($id)]
        );
        $espRow = pg_fetch_assoc($espRes); // datos de la asignación antes del cambio (para las acciones en cascada de abajo)

        $res = $this->queryParams(
            "UPDATE asignaciones_espacios SET estado_asignacion = $2, updated_at = NOW() WHERE id_asignacion = $1",
            [intval($id), $estado]
        );
        $ok = (pg_affected_rows($res) > 0); // true si sí se actualizó

        if ($ok && $estado === 'cancelado' && $espRow) { // solo si el nuevo estado es cancelación y la actualización tuvo éxito
            // Liberar el espacio
            $this->queryParams(
                "UPDATE espacios SET estado_actual = 'disponible' WHERE id_espacio = $1",
                [intval($espRow['id_espacio'])]
            );
            // Cancelar la solicitud aprobada asociada para que aparezca como cancelada
            $this->queryParams(
                "UPDATE solicitudes_espacios
                 SET estado = 'cancelado', fecha_revision = NOW()
                 WHERE id_usuario = $1
                   AND id_espacio_solicitado = $2
                   AND estado = 'aprobado'",
                [intval($espRow['id_usuario']), intval($espRow['id_espacio'])]
            );
            // Ya no tiene espacio: se le quita el "Sí" del periodo (activo o próximo)
            // en el reporte de alumnos, para que no quede desincronizado.
            $this->queryParams(
                "UPDATE alumno_periodos SET asistio = false
                 WHERE id_usuario = $1
                   AND id_periodo IN (SELECT id FROM periodos WHERE activo = true OR proximo = true)",
                [intval($espRow['id_usuario'])]
            );
        }

        return ['success' => $ok];
    }

    // Lista alumnos activos que actualmente NO tienen ninguna asignación aprobada y vigente (candidatos para asignar).
    public function listUsuariosAlumnos() {
        $res = $this->query(
            "SELECT u.id_usuario, u.nombre_completo, u.correo_institucional, u.matricula,
                    u.nivel_academico::text AS nivel_academico, u.fecha_ingreso
             FROM   usuarios u
             INNER JOIN roles r ON u.id_rol = r.id_rol AND r.nombre = 'alumno'
             WHERE  u.activo = true
               AND  NOT EXISTS (
                   SELECT 1 FROM asignaciones_espacios a
                   WHERE a.id_usuario = u.id_usuario
                     AND a.estado_asignacion = 'aprobado'
                     AND a.fecha_fin >= CURRENT_DATE
               )
             ORDER BY u.nombre_completo"
        );
        $data = [];
        while ($row = pg_fetch_assoc($res)) {
            $data[] = $row;
        }
        return $data;
    }

    // Lista espacios activos cuyo estado actual es 'disponible' (candidatos para asignar).
    public function listEspaciosDisponibles() {
        $res = $this->query(
            "SELECT e.id_espacio, e.codigo_espacio, e.nombre_espacio,
                    ed.nombre_edificio, e.tipo_espacio
             FROM   espacios e
             INNER JOIN edificios ed ON e.id_edificio = ed.id_edificio
             WHERE  e.activo = true AND e.estado_actual = 'disponible'
             ORDER BY ed.nombre_edificio, e.codigo_espacio"
        );
        $data = [];
        while ($row = pg_fetch_assoc($res)) {
            $data[] = $row;
        }
        return $data;
    }

    // Trae las asignaciones aprobadas de un usuario específico (para su vista "mis asignaciones").
    public function getAsignacionesPorUsuario($id_usuario) {
        $res = $this->queryParams(
            "SELECT a.id_asignacion,
                    a.id_usuario,
                    a.id_espacio,
                    e.nombre_espacio,
                    e.codigo_espacio,
                    ed.nombre_edificio,
                    a.fecha_inicio,
                    a.fecha_fin,
                    a.horario_dias,
                    a.hora_inicio,
                    a.hora_fin,
                    a.estado_asignacion,
                    a.observaciones,
                    CASE WHEN a.fecha_fin < CURRENT_DATE THEN true ELSE false END AS vencida
             FROM   asignaciones_espacios a
             INNER JOIN espacios e ON a.id_espacio = e.id_espacio
             INNER JOIN edificios ed ON e.id_edificio = ed.id_edificio
             WHERE  a.id_usuario = $1
               AND  a.estado_asignacion = 'aprobado'
             ORDER BY a.fecha_fin DESC",
            [intval($id_usuario)]
        );
        $data = [];
        while ($row = pg_fetch_assoc($res)) {
            $data[] = $row;
        }
        return $data;
    }

    // Cuenta asignaciones por estado (total, activas, vencidas, canceladas) para las tarjetas del módulo.
    public function statsAsignaciones() {
        $res = $this->query(
            "SELECT
                COUNT(*)                                                 AS total,
                COUNT(*) FILTER (WHERE estado_asignacion = 'aprobado'
                                   AND fecha_fin >= CURRENT_DATE)        AS activas,
                COUNT(*) FILTER (WHERE fecha_fin < CURRENT_DATE)        AS vencidas,
                COUNT(*) FILTER (WHERE estado_asignacion = 'cancelado') AS canceladas
             FROM asignaciones_espacios"
        );
        $row = pg_fetch_assoc($res);
        return $row ?: [];
    }
}
?>
