<?php
date_default_timezone_set("America/Mexico_City"); // fija la zona horaria de PHP para que coincida con la de la BD

// Modelo de acceso a datos del módulo "espacios": todo el SQL relacionado a la tabla espacios vive aquí.
class espacios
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

    // Normaliza distintos formatos de valor "verdadero" (bool, '1', 'true', 'on', 'si', etc.) al literal boolean de Postgres.
    private function toPgBool($value) {
        if (is_bool($value)) { // ya viene como bool de PHP
            return $value ? 'true' : 'false';
        }
        $normalized = strtolower(trim((string)$value)); // castea a string, minúsculas, sin espacios
        return in_array($normalized, ['1', 'true', 't', 'on', 'yes', 'si', 'sí'], true) ? 'true' : 'false'; // whitelist de valores "verdaderos"
    }

    // Trae todos los espacios activos con edificio, oficina, la asignación vigente (si tiene) y el estado visual calculado.
    public function listEspacios() {
        $res = $this->query(
                "SELECT e.id_espacio, e.id_oficina, e.codigo_espacio, e.nombre_espacio, e.piso,
                    e.capacidad, e.tipo_espacio, e.estado_actual,
                    e.descripcion, e.activo, e.tiene_proyector, e.tiene_internet, e.tiene_ac, e.equipamiento_otro,
                    ed.nombre_edificio, o.nombre_oficina, o.codigo_oficina,
                    a.id_asignacion,
                    u.nombre_completo AS alumno_nombre,
                    u.matricula AS alumno_matricula,
                    p.nombre_programa AS alumno_programa,
                    u.nivel_academico AS alumno_grado,
                    u.fecha_ingreso AS alumno_fecha_ingreso,
                    a.fecha_inicio AS fecha_asignacion,
                    a.fecha_fin AS fecha_entrega_llave,
                    a.fecha_fin AS fecha_limite_prestamo,
                    CASE
                        WHEN a.fecha_fin IS NOT NULL THEN (a.fecha_fin - CURRENT_DATE)
                        ELSE NULL
                    END AS dias_restantes,
                    CASE
                        WHEN a.estado_asignacion = 'aprobado' AND a.fecha_fin >= CURRENT_DATE THEN 'ocupado'
                        WHEN a.estado_asignacion = 'aprobado' AND a.fecha_fin < CURRENT_DATE THEN 'disponible'
                        WHEN a.estado_asignacion IN ('pendiente','en_revision') AND a.fecha_fin >= CURRENT_DATE THEN 'reservado'
                        ELSE e.estado_actual
                    END AS estado_visual
             FROM   espacios e
             LEFT JOIN edificios ed ON e.id_edificio = ed.id_edificio
             LEFT JOIN oficinas o ON e.id_oficina = o.id_oficina
             LEFT JOIN LATERAL (
                SELECT * FROM asignaciones_espacios aa
                WHERE aa.id_espacio = e.id_espacio
                  AND aa.estado_asignacion NOT IN ('cancelado', 'completado', 'vencido')
                ORDER BY aa.created_at DESC
                LIMIT 1
             ) a ON true
             LEFT JOIN usuarios u ON u.id_usuario = a.id_usuario
             LEFT JOIN programas_academicos p ON p.id_programa = u.id_programa
             WHERE  e.activo = true
             ORDER BY ed.nombre_edificio, e.codigo_espacio"
        );
        $data = []; // acumulador de filas
        while ($row = pg_fetch_assoc($res)) { // recorre el cursor fila por fila
            $data[] = $row;
        }
        return $data;
    }

    // Trae un espacio por su id, con el nombre de su edificio y oficina.
    public function getEspacio($id) {
        $res = $this->queryParams(
            "SELECT e.*, ed.nombre_edificio, o.nombre_oficina, o.codigo_oficina
             FROM   espacios e
             LEFT JOIN edificios ed ON e.id_edificio = ed.id_edificio
             LEFT JOIN oficinas o ON e.id_oficina = o.id_oficina
             WHERE  e.id_espacio = $1",
            [intval($id)]
        );
        $row = pg_fetch_assoc($res);
        return $row ?: []; // array vacío si no existe
    }

    // Crea un espacio nuevo dentro de una oficina, validando cupo de la oficina y nombre duplicado.
    public function saveEspacio($id_edificio, $id_oficina, $codigo, $nombre, $piso, $capacidad,
                                $tipo, $estado, $descripcion, $numero_oficina = '',
                                $tiene_proyector = false, $tiene_ac = false, $tiene_internet = false, $equipamiento_otro = '',
                                $fecha_inicio = null,
                                $fecha_fin = null, $horario = null) {
        // Trae la capacidad máxima de la oficina y cuántos espacios activos ya tiene.
        $capRes = $this->queryParams(
            "SELECT o.capacidad,
                    (SELECT COUNT(*) FROM espacios WHERE id_oficina = $1 AND activo = true) AS total
             FROM oficinas o WHERE o.id_oficina = $1",
            [intval($id_oficina)]
        );
        $capRow = pg_fetch_assoc($capRes);
        if ($capRow && intval($capRow['total']) >= intval($capRow['capacidad'])) { // la oficina ya llegó a su tope
            return ['success' => false, 'error' => 'La oficina ya alcanzó su capacidad máxima de ' . intval($capRow['capacidad']) . ' espacio(s).'];
        }

        // Validar nombre duplicado en la misma oficina
        $dupRes = $this->queryParams(
            "SELECT 1 FROM espacios WHERE id_oficina = \$1 AND UPPER(nombre_espacio) = UPPER(\$2) AND activo = true LIMIT 1",
            [intval($id_oficina), trim($nombre)]
        );
        if ($dupRes && pg_fetch_assoc($dupRes)) { // ya existe un espacio con ese nombre en la oficina
            return ['success' => false, 'error' => 'Ya existe un espacio con el nombre "' . trim($nombre) . '" en esta oficina.'];
        }

        $res = $this->queryParams(
            "INSERT INTO espacios
                (id_edificio, id_oficina, codigo_espacio, nombre_espacio, piso, capacidad,
                 tipo_espacio, estado_actual, tiene_proyector, tiene_ac, tiene_internet,
                 descripcion, numero_oficina, equipamiento_otro, fecha_inicio, fecha_fin, horario)
             VALUES ($1,$2,$3,$4,$5,$6,$7,$8,$9,$10,$11,$12,$13,$14,$15,$16,$17)
             RETURNING id_espacio",
            [
                intval($id_edificio), // $1
                intval($id_oficina), // $2
                trim($codigo), // $3
                mb_strtoupper(trim($nombre), 'UTF-8'), // $4: nombre normalizado a mayúsculas (soporta acentos/ñ)
                intval($piso), // $5
                intval($capacidad), // $6
                $tipo, // $7: ya validado contra whitelist en el controller
                $estado, // $8: ya validado contra whitelist en el controller
                $this->toPgBool($tiene_proyector), // $9
                $this->toPgBool($tiene_ac), // $10
                $this->toPgBool($tiene_internet), // $11
                trim($descripcion), // $12
                trim($numero_oficina), // $13
                trim($equipamiento_otro), // $14
                !empty($fecha_inicio) ? $fecha_inicio : null, // $15
                !empty($fecha_fin) ? $fecha_fin : null, // $16
                !empty($horario) ? trim($horario) : null // $17
            ]
        );
        if ($res === false) { // falló la inserción
            $error = $this->lastError();
            return ['success' => false, 'error' => $error ?: 'Error desconocido al guardar espacio'];
        }
        $row = pg_fetch_assoc($res); // fila con el id insertado
        return $row ? ['success' => true, 'id' => $row['id_espacio']] : ['success' => false];
    }

    // Actualiza los datos de un espacio existente por id (mismos campos que saveEspacio).
    public function updateEspacio($id, $id_edificio, $id_oficina, $codigo, $nombre, $piso, $capacidad,
                                  $tipo, $estado, $descripcion, $numero_oficina = '',
                                  $tiene_proyector = false, $tiene_ac = false, $tiene_internet = false, $equipamiento_otro = '',
                                  $fecha_inicio = null,
                                  $fecha_fin = null, $horario = null) {
        $res = $this->queryParams(
            "UPDATE espacios SET
                id_edificio    = $2,
                id_oficina     = $3,
                codigo_espacio = $4,
                nombre_espacio = $5,
                piso           = $6,
                capacidad      = $7,
                tipo_espacio   = $8,
                estado_actual  = $9,
                tiene_proyector= $10,
                tiene_ac       = $11,
                tiene_internet = $12,
                descripcion    = $13,
                numero_oficina = $14,
                equipamiento_otro = $15,
                fecha_inicio   = $16,
                fecha_fin      = $17,
                horario        = $18
             WHERE id_espacio = $1",
            [
                intval($id), // $1: espacio a actualizar
                intval($id_edificio), // $2
                intval($id_oficina), // $3
                trim($codigo), // $4
                mb_strtoupper(trim($nombre), 'UTF-8'), // $5
                intval($piso), // $6
                intval($capacidad), // $7
                $tipo, // $8
                $estado, // $9
                $this->toPgBool($tiene_proyector), // $10
                $this->toPgBool($tiene_ac), // $11
                $this->toPgBool($tiene_internet), // $12
                trim($descripcion), // $13
                trim($numero_oficina), // $14
                trim($equipamiento_otro), // $15
                !empty($fecha_inicio) ? $fecha_inicio : null, // $16
                !empty($fecha_fin) ? $fecha_fin : null, // $17
                !empty($horario) ? trim($horario) : null // $18
            ]
        );
        if ($res === false) { // falló la actualización
            $error = $this->lastError();
            return ['success' => false, 'error' => $error ?: 'Error desconocido al actualizar espacio'];
        }
        $ok = (pg_affected_rows($res) > 0); // true si sí se modificó alguna fila
        return ['success' => $ok];
    }

    // Baja lógica de un espacio: cancela sus asignaciones/solicitudes activas y lo desactiva.
    public function deleteEspacio($id) {
        $id = intval($id);

        // Cancelar asignaciones activas del espacio
        $this->queryParams(
            "UPDATE asignaciones_espacios SET estado_asignacion = 'cancelado'
             WHERE id_espacio = $1 AND estado_asignacion = 'aprobado'",
            [$id]
        );
        // Cancelar solicitudes pendientes del espacio
        $this->queryParams(
            "UPDATE solicitudes_espacios SET estado = 'cancelado'
             WHERE id_espacio_solicitado = $1 AND estado IN ('pendiente','en_revision')",
            [$id]
        );

        $res = $this->queryParams(
            "UPDATE espacios SET activo = false WHERE id_espacio = $1",
            [$id]
        );
        $ok = (pg_affected_rows($res) > 0);
        return ['success' => $ok];
    }

    // Cuenta espacios activos por estado, para las tarjetas del módulo de espacios.
    public function statsEspacios() {
        $res = $this->query(
            "SELECT
                COUNT(*)                                             AS total,
                COUNT(*) FILTER (WHERE estado_actual='disponible')  AS disponibles,
                COUNT(*) FILTER (WHERE estado_actual='ocupado')     AS ocupados,
                COUNT(*) FILTER (WHERE estado_actual='reservado')   AS reservados,
                COUNT(*) FILTER (WHERE estado_actual='mantenimiento') AS mantenimiento
             FROM espacios WHERE activo = true"
        );
        $row = pg_fetch_assoc($res);
        return $row ?: [];
    }

    // Lista edificios activos (id + nombre) para poblar el select de edificio en el formulario de espacio.
    public function listEdificios() {
        $res = $this->query("SELECT id_edificio, nombre_edificio FROM edificios WHERE activo=true ORDER BY nombre_edificio");
        $data = [];
        while ($row = pg_fetch_assoc($res)) {
            $data[] = $row;
        }
        return $data;
    }

    // Lista todas las oficinas activas con su edificio, para el select de oficina en el formulario de espacio.
    public function listOficinas() {
        $res = $this->query(
            "SELECT o.id_oficina, o.codigo_oficina, o.nombre_oficina, o.id_edificio,
                    ed.nombre_edificio
             FROM oficinas o
             LEFT JOIN edificios ed ON o.id_edificio = ed.id_edificio
             WHERE o.activo = true
             ORDER BY ed.nombre_edificio, o.codigo_oficina"
        );
        $data = [];
        while ($row = pg_fetch_assoc($res)) {
            $data[] = $row;
        }
        return $data;
    }

    // Lista las oficinas activas de un edificio específico (select dependiente de edificio).
    public function listOficinasPorEdificio($id_edificio) {
        $res = $this->queryParams(
            "SELECT id_oficina, codigo_oficina, nombre_oficina
             FROM oficinas
             WHERE id_edificio = $1 AND activo = true
             ORDER BY codigo_oficina",
            [intval($id_edificio)]
        );
        $data = [];
        while ($row = pg_fetch_assoc($res)) {
            $data[] = $row;
        }
        return $data;
    }

    // Calcula estadísticas generales para el dashboard: total de espacios, reservas activas y desglose por tipo.
    public function dashboardStats() {
        // Total de espacios y reservas activas
        $res = $this->query(
            "SELECT
                (SELECT COUNT(*) FROM espacios WHERE activo = true)                                   AS total_espacios,
                (SELECT COUNT(*) FROM asignaciones_espacios
                  WHERE estado_asignacion = 'aprobado'
                    AND fecha_fin >= CURRENT_DATE)                                                     AS reservas_activas"
        );
        $totals = pg_fetch_assoc($res); // fila única con los totales

        // Stats por tipo (total y ocupados)
        $res2 = $this->query(
            "SELECT tipo_espacio,
                    COUNT(*)                                              AS total,
                    COUNT(*) FILTER (WHERE estado_actual = 'ocupado')    AS ocupados
             FROM espacios WHERE activo = true
             GROUP BY tipo_espacio
             ORDER BY total DESC"
        );
        $porTipo = [];
        while ($row = pg_fetch_assoc($res2)) { // una fila por cada tipo_espacio
            $porTipo[] = $row;
        }

        return [
            'totals'   => $totals, // totales globales
            'por_tipo' => $porTipo, // desglose por tipo de espacio
        ];
    }

    // Trae las últimas 5 reservaciones (asignaciones) creadas, para la tabla de actividad reciente.
    public function reservacionesRecientes() {
        $res = $this->query(
            "SELECT e.nombre_espacio,
                    u.nombre_completo   AS usuario,
                    CONCAT(TO_CHAR(a.hora_inicio,'HH24:MI'), ' - ', TO_CHAR(a.hora_fin,'HH24:MI')) AS horario,
                    a.estado_asignacion AS estado
             FROM   asignaciones_espacios a
             INNER JOIN espacios  e ON e.id_espacio  = a.id_espacio
             INNER JOIN usuarios  u ON u.id_usuario  = a.id_usuario
             ORDER BY a.created_at DESC
             LIMIT 5"
        );
        $data = [];
        while ($row = pg_fetch_assoc($res)) {
            $data[] = $row;
        }
        return $data;
    }
}
?>
