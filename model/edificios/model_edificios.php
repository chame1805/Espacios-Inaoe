<?php
date_default_timezone_set("America/Mexico_City");
require_once '../../model/db_connection.php';

class edificios {

    public function listEdificios() {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->query(
            "SELECT ed.id_edificio, ed.nombre_edificio, ed.clave_edificio,
                    ed.num_pisos, ed.descripcion, ed.ubicacion_referencia, ed.activo,
                    COUNT(e.id_espacio) AS total_espacios
             FROM   edificios ed
             LEFT JOIN espacios e ON e.id_edificio = ed.id_edificio AND e.activo = true
             WHERE  ed.activo = true
             GROUP BY ed.id_edificio
             ORDER BY ed.nombre_edificio"
        );
        $data = [];
        while ($row = pg_fetch_assoc($res)) {
            $data[] = $row;
        }
        $con->closeDB();
        return $data;
    }

    public function getEdificio($id) {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->queryParams(
            "SELECT * FROM edificios WHERE id_edificio = $1",
            [intval($id)]
        );
        $row = pg_fetch_assoc($res);
        $con->closeDB();
        return $row ?: [];
    }

    public function saveEdificio($nombre, $clave, $pisos, $descripcion, $ubicacion) {
        $con = new DBconnection();
        $con->openDB();

        $nombre = trim($nombre);
        $clave = trim($clave);

        $existsByName = $con->queryParams(
            "SELECT id_edificio, activo, clave_edificio
             FROM edificios
             WHERE LOWER(nombre_edificio) = LOWER($1)
             LIMIT 1",
            [$nombre]
        );
        $rowByName = $existsByName ? pg_fetch_assoc($existsByName) : null;

        if ($rowByName) {
            if ($rowByName['activo'] === 't') {
                $con->closeDB();
                return ['success' => false, 'message' => 'Ya existe un edificio activo con ese nombre.'];
            }

            $resReactivate = $con->queryParams(
                "UPDATE edificios
                 SET activo = true,
                     nombre_edificio = $2,
                     clave_edificio = $3,
                     num_pisos = $4,
                     descripcion = $5,
                     ubicacion_referencia = $6
                 WHERE id_edificio = $1",
                [intval($rowByName['id_edificio']), $nombre, $clave, intval($pisos), trim($descripcion), trim($ubicacion)]
            );
            $ok = $resReactivate && pg_affected_rows($resReactivate) > 0;
            $con->closeDB();
            return $ok
                ? ['success' => true, 'id' => $rowByName['id_edificio'], 'message' => 'Edificio reactivado correctamente.']
                : ['success' => false, 'message' => 'No se pudo reactivar el edificio.'];
        }

        $res = $con->queryParams(
            "INSERT INTO edificios (nombre_edificio, clave_edificio, num_pisos, descripcion, ubicacion_referencia)
             VALUES ($1,$2,$3,$4,$5) RETURNING id_edificio",
            [$nombre, $clave, intval($pisos), trim($descripcion), trim($ubicacion)]
        );
        if (!$res) {
            $err = $con->lastError();
            $con->closeDB();
            return ['success' => false, 'message' => $err ?: 'No se pudo crear el edificio.'];
        }
        $row = pg_fetch_assoc($res);
        $con->closeDB();
        return $row ? ['success' => true, 'id' => $row['id_edificio']] : ['success' => false, 'message' => 'No se pudo crear el edificio.'];
    }

    public function updateEdificio($id, $nombre, $clave, $pisos, $descripcion, $ubicacion) {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->queryParams(
            "UPDATE edificios SET
                nombre_edificio      = $2,
                clave_edificio       = $3,
                num_pisos            = $4,
                descripcion          = $5,
                ubicacion_referencia = $6
             WHERE id_edificio = $1",
            [intval($id), trim($nombre), trim($clave), intval($pisos), trim($descripcion), trim($ubicacion)]
        );
        $ok = (pg_affected_rows($res) > 0);
        $con->closeDB();
        return ['success' => $ok];
    }

    public function deleteEdificio($id) {
        $con = new DBconnection();
        $con->openDB();
        $check = $con->queryParams(
            "SELECT COUNT(*) AS total FROM oficinas WHERE id_edificio = $1 AND activo = true",
            [intval($id)]
        );
        $row = pg_fetch_assoc($check);
        if ($row && intval($row['total']) > 0) {
            $con->closeDB();
            return ['success' => false, 'message' => 'No se puede eliminar el edificio porque tiene oficinas activas. Elimina primero las oficinas.'];
        }
        $res = $con->queryParams(
            "UPDATE edificios SET activo = false WHERE id_edificio = $1",
            [intval($id)]
        );
        $ok = (pg_affected_rows($res) > 0);
        $con->closeDB();
        return ['success' => $ok];
    }

    public function listEdificiosConEspacios() {
        $con = new DBconnection();
        $con->openDB();
        $res = @$con->query(
            "SELECT
                ed.id_edificio,
                ed.nombre_edificio,
                ed.clave_edificio,
                ed.num_pisos,
                e.id_espacio,
                e.codigo_espacio,
                e.nombre_espacio,
                e.tipo_espacio,
                e.capacidad,
                e.estado_actual,
                COALESCE(o.codigo_oficina || ' - ' || o.nombre_oficina, e.numero_oficina) AS numero_oficina,
                e.fecha_inicio,
                e.fecha_fin,
                e.horario,
                a.id_asignacion,
                u.nombre_completo                                               AS solicitante,
                u.matricula                                                     AS matricula,
                p.nombre_programa                                               AS programa_alumno,
                u.nivel_academico                                               AS grado_en_curso,
                a.fecha_inicio AS asignacion_fecha_inicio,
                a.fecha_fin AS asignacion_fecha_fin,
                CONCAT(TO_CHAR(a.hora_inicio,'HH24:MI'),' - ',
                       TO_CHAR(a.hora_fin,  'HH24:MI'))                        AS asignacion_horario,
                a.estado_asignacion,
                CASE
                    WHEN a.estado_asignacion = 'aprobado'
                         AND a.fecha_fin >= CURRENT_DATE  THEN 'ocupado'
                    WHEN a.estado_asignacion = 'aprobado'
                         AND a.fecha_fin < CURRENT_DATE   THEN 'disponible'
                    WHEN a.estado_asignacion IN ('pendiente','en_revision')
                         AND a.fecha_fin >= CURRENT_DATE  THEN 'reservado'
                    ELSE e.estado_actual
                END                                                             AS estado_visual
             FROM   edificios ed
             LEFT JOIN espacios e
                    ON e.id_edificio = ed.id_edificio AND e.activo = true
                  LEFT JOIN oficinas o ON o.id_oficina = e.id_oficina
             LEFT JOIN LATERAL (
                    SELECT * FROM asignaciones_espacios aa
                    WHERE  aa.id_espacio = e.id_espacio
                    ORDER  BY aa.created_at DESC
                    LIMIT  1
             ) a ON true
             LEFT JOIN usuarios u ON u.id_usuario = a.id_usuario
               LEFT JOIN programas_academicos p ON p.id_programa = u.id_programa
             WHERE  ed.activo = true
             ORDER  BY ed.nombre_edificio, e.codigo_espacio"
        );
        if (!$res) {
            $err = $con->lastError();
            $con->closeDB();
            return ['error' => $err ?: 'Error al consultar edificios.'];
        }
        $data = [];
        while ($row = pg_fetch_assoc($res)) {
            $data[] = $row;
        }
        $con->closeDB();
        return $data;
    }
}
?>
