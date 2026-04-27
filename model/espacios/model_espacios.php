<?php
date_default_timezone_set("America/Mexico_City");
require_once '../../model/db_connection.php';

class espacios {

    private function toPgBool($value) {
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        $normalized = strtolower(trim((string)$value));
        return in_array($normalized, ['1', 'true', 't', 'on', 'yes', 'si', 'sí'], true) ? 'true' : 'false';
    }

    public function listEspacios() {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->query(
                "SELECT e.id_espacio, e.id_oficina, e.codigo_espacio, e.nombre_espacio, e.piso,
                    e.capacidad, e.tipo_espacio, e.estado_actual,
                    e.descripcion, e.activo, e.tiene_proyector, e.tiene_internet, e.tiene_ac, e.equipamiento_otro,
                    ed.nombre_edificio, o.nombre_oficina, o.codigo_oficina,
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
                  AND aa.estado_asignacion NOT IN ('cancelado', 'completado')
                ORDER BY aa.created_at DESC
                LIMIT 1
             ) a ON true
             LEFT JOIN usuarios u ON u.id_usuario = a.id_usuario
             LEFT JOIN programas_academicos p ON p.id_programa = u.id_programa
             WHERE  e.activo = true
             ORDER BY ed.nombre_edificio, e.codigo_espacio"
        );
        $data = [];
        while ($row = pg_fetch_assoc($res)) {
            $data[] = $row;
        }
        $con->closeDB();
        return $data;
    }

    public function getEspacio($id) {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->queryParams(
            "SELECT e.*, ed.nombre_edificio, o.nombre_oficina, o.codigo_oficina
             FROM   espacios e
             LEFT JOIN edificios ed ON e.id_edificio = ed.id_edificio
             LEFT JOIN oficinas o ON e.id_oficina = o.id_oficina
             WHERE  e.id_espacio = $1",
            [intval($id)]
        );
        $row = pg_fetch_assoc($res);
        $con->closeDB();
        return $row ?: [];
    }

    public function saveEspacio($id_edificio, $id_oficina, $codigo, $nombre, $piso, $capacidad,
                                $tipo, $estado, $descripcion, $numero_oficina = '',
                                $tiene_proyector = false, $tiene_ac = false, $tiene_internet = false, $equipamiento_otro = '',
                                $fecha_inicio = null,
                                $fecha_fin = null, $horario = null) {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->queryParams(
            "INSERT INTO espacios
                (id_edificio, id_oficina, codigo_espacio, nombre_espacio, piso, capacidad,
                 tipo_espacio, estado_actual, tiene_proyector, tiene_ac, tiene_internet,
                 descripcion, numero_oficina, equipamiento_otro, fecha_inicio, fecha_fin, horario)
             VALUES ($1,$2,$3,$4,$5,$6,$7,$8,$9,$10,$11,$12,$13,$14,$15,$16,$17)
             RETURNING id_espacio",
            [
                intval($id_edificio),
                intval($id_oficina),
                trim($codigo),
                mb_strtoupper(trim($nombre), 'UTF-8'),
                intval($piso),
                intval($capacidad),
                $tipo,
                $estado,
                $this->toPgBool($tiene_proyector),
                $this->toPgBool($tiene_ac),
                $this->toPgBool($tiene_internet),
                trim($descripcion),
                trim($numero_oficina),
                trim($equipamiento_otro),
                !empty($fecha_inicio) ? $fecha_inicio : null,
                !empty($fecha_fin) ? $fecha_fin : null,
                !empty($horario) ? trim($horario) : null
            ]
        );
        if ($res === false) {
            $error = $con->lastError();
            $con->closeDB();
            return ['success' => false, 'error' => $error ?: 'Error desconocido al guardar espacio'];
        }
        $row = pg_fetch_assoc($res);
        $con->closeDB();
        return $row ? ['success' => true, 'id' => $row['id_espacio']] : ['success' => false];
    }

    public function updateEspacio($id, $id_edificio, $id_oficina, $codigo, $nombre, $piso, $capacidad,
                                  $tipo, $estado, $descripcion, $numero_oficina = '',
                                  $tiene_proyector = false, $tiene_ac = false, $tiene_internet = false, $equipamiento_otro = '',
                                  $fecha_inicio = null,
                                  $fecha_fin = null, $horario = null) {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->queryParams(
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
                intval($id),
                intval($id_edificio),
                intval($id_oficina),
                trim($codigo),
                mb_strtoupper(trim($nombre), 'UTF-8'),
                intval($piso),
                intval($capacidad),
                $tipo,
                $estado,
                $this->toPgBool($tiene_proyector),
                $this->toPgBool($tiene_ac),
                $this->toPgBool($tiene_internet),
                trim($descripcion),
                trim($numero_oficina),
                trim($equipamiento_otro),
                !empty($fecha_inicio) ? $fecha_inicio : null,
                !empty($fecha_fin) ? $fecha_fin : null,
                !empty($horario) ? trim($horario) : null
            ]
        );
        if ($res === false) {
            $error = $con->lastError();
            $con->closeDB();
            return ['success' => false, 'error' => $error ?: 'Error desconocido al actualizar espacio'];
        }
        $ok = (pg_affected_rows($res) > 0);
        $con->closeDB();
        return ['success' => $ok];
    }

    public function deleteEspacio($id) {
        $con = new DBconnection();
        $con->openDB();
        $id = intval($id);

        // Cancelar asignaciones activas del espacio
        $con->queryParams(
            "UPDATE asignaciones_espacios SET estado_asignacion = 'cancelado'
             WHERE id_espacio = $1 AND estado_asignacion = 'aprobado'",
            [$id]
        );
        // Cancelar solicitudes pendientes del espacio
        $con->queryParams(
            "UPDATE solicitudes_espacios SET estado = 'cancelado'
             WHERE id_espacio_solicitado = $1 AND estado IN ('pendiente','en_revision')",
            [$id]
        );

        $res = $con->queryParams(
            "UPDATE espacios SET activo = false WHERE id_espacio = $1",
            [$id]
        );
        $ok = (pg_affected_rows($res) > 0);
        $con->closeDB();
        return ['success' => $ok];
    }

    public function statsEspacios() {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->query(
            "SELECT
                COUNT(*)                                             AS total,
                COUNT(*) FILTER (WHERE estado_actual='disponible')  AS disponibles,
                COUNT(*) FILTER (WHERE estado_actual='ocupado')     AS ocupados,
                COUNT(*) FILTER (WHERE estado_actual='reservado')   AS reservados,
                COUNT(*) FILTER (WHERE estado_actual='mantenimiento') AS mantenimiento
             FROM espacios WHERE activo = true"
        );
        $row = pg_fetch_assoc($res);
        $con->closeDB();
        return $row ?: [];
    }

    public function listEdificios() {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->query("SELECT id_edificio, nombre_edificio FROM edificios WHERE activo=true ORDER BY nombre_edificio");
        $data = [];
        while ($row = pg_fetch_assoc($res)) {
            $data[] = $row;
        }
        $con->closeDB();
        return $data;
    }

    public function listOficinas() {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->query(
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
        $con->closeDB();
        return $data;
    }

    public function listOficinasPorEdificio($id_edificio) {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->queryParams(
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
        $con->closeDB();
        return $data;
    }

    public function dashboardStats() {
        $con = new DBconnection();
        $con->openDB();

        // Total de espacios y reservas activas
        $res = $con->query(
            "SELECT
                (SELECT COUNT(*) FROM espacios WHERE activo = true)                                   AS total_espacios,
                (SELECT COUNT(*) FROM asignaciones_espacios
                  WHERE estado_asignacion = 'aprobado'
                    AND fecha_fin >= CURRENT_DATE)                                                     AS reservas_activas"
        );
        $totals = pg_fetch_assoc($res);

        // Stats por tipo (total y ocupados)
        $res2 = $con->query(
            "SELECT tipo_espacio,
                    COUNT(*)                                              AS total,
                    COUNT(*) FILTER (WHERE estado_actual = 'ocupado')    AS ocupados
             FROM espacios WHERE activo = true
             GROUP BY tipo_espacio
             ORDER BY total DESC"
        );
        $porTipo = [];
        while ($row = pg_fetch_assoc($res2)) {
            $porTipo[] = $row;
        }

        $con->closeDB();
        return [
            'totals'   => $totals,
            'por_tipo' => $porTipo,
        ];
    }

    public function listReporteAlumnos() {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->query(
            "SELECT
                u.id_usuario,
                u.nombre_completo,
                CASE WHEN a.id_asignacion IS NOT NULL THEN 'Asignado' ELSE 'No asignado' END AS estatus_asignacion,
                COALESCE(e.codigo_espacio, '')  AS espacio_codigo,
                u.matricula,
                COALESCE(p.nombre_programa, '') AS programa,
                u.nivel_academico::text         AS grado,
                u.fecha_ingreso,
                CASE
                    WHEN u.fecha_ingreso IS NOT NULL AND u.nivel_academico::text ILIKE '%maestr%'
                        THEN (u.fecha_ingreso + INTERVAL '3 years')::date
                    WHEN u.fecha_ingreso IS NOT NULL
                        THEN (u.fecha_ingreso + INTERVAL '5 years')::date
                    ELSE NULL
                END AS fecha_limite_prestamo,
                a.fecha_inicio AS fecha_asignacion_espacio,
                a.fecha_entrega_llave,
                CASE
                    WHEN u.fecha_ingreso IS NOT NULL AND u.nivel_academico::text ILIKE '%maestr%'
                        THEN ((u.fecha_ingreso + INTERVAL '3 years')::date - CURRENT_DATE)
                    WHEN u.fecha_ingreso IS NOT NULL
                        THEN ((u.fecha_ingreso + INTERVAL '5 years')::date - CURRENT_DATE)
                    ELSE NULL
                END AS dias_restantes,
                CASE WHEN COALESCE(u.periodo_ene_jul_2026, false) THEN 'Sí' ELSE 'No' END AS periodo_ene_jul_2026,
                CASE WHEN COALESCE(u.periodo_ago_dic_2026, false) THEN 'Sí' ELSE 'No' END AS periodo_ago_dic_2026,
                COALESCE(u.estatus_estudiante, 'Activo') AS estatus_estudiante
             FROM  usuarios u
             INNER JOIN roles r ON u.id_rol = r.id_rol AND r.nombre = 'alumno'
             LEFT  JOIN programas_academicos p ON p.id_programa = u.id_programa
             LEFT  JOIN LATERAL (
                 SELECT ae.id_asignacion, ae.fecha_inicio, ae.fecha_entrega_llave, ae.id_espacio
                 FROM   asignaciones_espacios ae
                 WHERE  ae.id_usuario = u.id_usuario
                   AND  ae.estado_asignacion = 'aprobado'
                   AND  ae.fecha_fin >= CURRENT_DATE
                 ORDER  BY ae.created_at DESC
                 LIMIT  1
             ) a ON true
             LEFT  JOIN espacios e ON e.id_espacio = a.id_espacio
             WHERE u.activo = true
             ORDER BY u.nombre_completo"
        );
        $data = [];
        while ($row = pg_fetch_assoc($res)) {
            $data[] = $row;
        }
        $con->closeDB();
        return $data;
    }

    public function updateReporteAlumno($id_usuario, $estatus_estudiante,
                                        $periodo_ene_jul, $periodo_ago_dic) {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->queryParams(
            "UPDATE usuarios SET
                estatus_estudiante  = $2,
                periodo_ene_jul_2026 = $3,
                periodo_ago_dic_2026 = $4
             WHERE id_usuario = $1",
            [
                intval($id_usuario),
                trim($estatus_estudiante),
                $periodo_ene_jul ? 'true' : 'false',
                $periodo_ago_dic ? 'true' : 'false'
            ]
        );
        $ok = ($res !== false && pg_affected_rows($res) >= 0);
        $con->closeDB();
        return ['success' => $ok];
    }

    public function updateFechaEntregaLlave($id_asignacion, $fecha_entrega_llave) {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->queryParams(
            "UPDATE asignaciones_espacios SET fecha_entrega_llave = $2 WHERE id_asignacion = $1",
            [
                intval($id_asignacion),
                !empty($fecha_entrega_llave) ? $fecha_entrega_llave : null
            ]
        );
        $ok = ($res !== false && pg_affected_rows($res) >= 0);
        $con->closeDB();
        return ['success' => $ok];
    }

    public function reservacionesRecientes() {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->query(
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
        $con->closeDB();
        return $data;
    }
}
?>
