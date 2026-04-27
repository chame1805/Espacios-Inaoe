<?php
date_default_timezone_set("America/Mexico_City");
require_once '../../model/db_connection.php';

class oficinas {

    public function listOficinas() {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->query(
            "SELECT o.id_oficina, o.id_edificio, o.codigo_oficina, o.nombre_oficina, o.piso,
                o.capacidad, o.descripcion, o.responsable, o.telefono_oficina, o.activo,
                o.tiene_proyector, o.tiene_internet, o.tiene_ac, o.equipamiento_otro,
                ed.nombre_edificio, ed.clave_edificio,
                COUNT(e.id_espacio) AS total_espacios
             FROM   oficinas o
             LEFT JOIN edificios ed ON o.id_edificio = ed.id_edificio
             LEFT JOIN espacios e ON e.id_oficina = o.id_oficina AND e.activo = true
             WHERE  o.activo = true
             GROUP BY o.id_oficina, ed.nombre_edificio, ed.clave_edificio
             ORDER BY ed.nombre_edificio, o.codigo_oficina"
        );
        $data = [];
        while ($row = pg_fetch_assoc($res)) {
            $data[] = $row;
        }
        $con->closeDB();
        return $data;
    }

    public function getOficina($id) {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->queryParams(
            "SELECT o.*, ed.nombre_edificio, ed.clave_edificio
             FROM   oficinas o
             LEFT JOIN edificios ed ON o.id_edificio = ed.id_edificio
             WHERE  o.id_oficina = $1",
            [intval($id)]
        );
        $row = pg_fetch_assoc($res);
        $con->closeDB();
        return $row ?: [];
    }

    // FIX: recibe equipamiento como parámetros, ya no lee $_POST desde el modelo
    public function saveOficina($id_edificio, $codigo, $nombre, $piso, $capacidad, $descripcion, $responsable, $telefono, $proyector = false, $internet = false, $ac = false, $otros = null) {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->queryParams(
            "INSERT INTO oficinas (id_edificio, codigo_oficina, nombre_oficina, piso, capacidad, descripcion, responsable, telefono_oficina, tiene_proyector, tiene_internet, tiene_ac, equipamiento_otro)
             VALUES ($1,$2,$3,$4,$5,$6,$7,$8,$9,$10,$11,$12)
             ON CONFLICT (codigo_oficina) DO UPDATE SET
                id_edificio       = EXCLUDED.id_edificio,
                nombre_oficina    = EXCLUDED.nombre_oficina,
                piso              = EXCLUDED.piso,
                capacidad         = EXCLUDED.capacidad,
                descripcion       = EXCLUDED.descripcion,
                responsable       = EXCLUDED.responsable,
                telefono_oficina  = EXCLUDED.telefono_oficina,
                tiene_proyector   = EXCLUDED.tiene_proyector,
                tiene_internet    = EXCLUDED.tiene_internet,
                tiene_ac          = EXCLUDED.tiene_ac,
                equipamiento_otro = EXCLUDED.equipamiento_otro,
                activo            = true,
                updated_at        = CURRENT_TIMESTAMP
             RETURNING id_oficina",
            [
                intval($id_edificio),
                trim($codigo),
                trim($nombre),
                intval($piso),
                intval($capacidad),
                trim($descripcion),
                trim($responsable),
                trim($telefono),
                $proyector ? 'true' : 'false',
                $internet  ? 'true' : 'false',
                $ac        ? 'true' : 'false',
                $otros ? trim($otros) : null
            ]
        );
        if (!$res) {
            $err = $con->lastError();
            $con->closeDB();
            return ['success' => false, 'message' => $err ?: 'No se pudo crear la oficina.'];
        }
        $row = pg_fetch_assoc($res);
        $con->closeDB();
        return $row ? ['success' => true, 'id' => $row['id_oficina']] : ['success' => false, 'message' => 'No se pudo crear la oficina.'];
    }

    // FIX: igual que saveOficina, recibe equipamiento como parámetros
    public function updateOficina($id, $id_edificio, $codigo, $nombre, $piso, $capacidad, $descripcion, $responsable, $telefono, $proyector = false, $internet = false, $ac = false, $otros = null) {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->queryParams(
            "UPDATE oficinas SET
                id_edificio       = $2,
                codigo_oficina    = $3,
                nombre_oficina    = $4,
                piso              = $5,
                capacidad         = $6,
                descripcion       = $7,
                responsable       = $8,
                telefono_oficina  = $9,
                tiene_proyector   = $10,
                tiene_internet    = $11,
                tiene_ac          = $12,
                equipamiento_otro = $13,
                updated_at        = CURRENT_TIMESTAMP
             WHERE id_oficina = $1",
            [
                intval($id),
                intval($id_edificio),
                trim($codigo),
                trim($nombre),
                intval($piso),
                intval($capacidad),
                trim($descripcion),
                trim($responsable),
                trim($telefono),
                $proyector ? 'true' : 'false',
                $internet  ? 'true' : 'false',
                $ac        ? 'true' : 'false',
                $otros ? trim($otros) : null
            ]
        );
        $ok = (pg_affected_rows($res) > 0);
        $con->closeDB();
        return ['success' => $ok];
    }

    public function deleteOficina($id) {
        $con = new DBconnection();
        $con->openDB();
        $check = $con->queryParams(
            "SELECT COUNT(*) AS total FROM espacios WHERE id_oficina = $1 AND activo = true",
            [intval($id)]
        );
        $row = pg_fetch_assoc($check);
        if ($row && intval($row['total']) > 0) {
            $con->closeDB();
            return ['success' => false, 'message' => 'No se puede eliminar la oficina porque tiene espacios activos. Elimina primero los espacios.'];
        }
        $res = $con->queryParams(
            "UPDATE oficinas SET activo = false WHERE id_oficina = $1",
            [intval($id)]
        );
        $ok = (pg_affected_rows($res) > 0);
        $con->closeDB();
        return ['success' => $ok];
    }

    public function listOficinasPorEdificio($id_edificio) {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->queryParams(
            "SELECT id_oficina, codigo_oficina, nombre_oficina, piso
             FROM   oficinas
             WHERE  id_edificio = $1 AND activo = true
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

    public function listOficinasConEspacios() {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->query(
            "SELECT
                o.id_oficina,
                o.id_edificio,
                o.codigo_oficina,
                o.nombre_oficina,
                o.piso,
                o.capacidad AS capacidad_oficina,
                ed.nombre_edificio,
                e.id_espacio,
                e.codigo_espacio,
                e.nombre_espacio,
                e.tipo_espacio,
                e.capacidad,
                e.estado_actual,
                a.id_asignacion,
                a.fecha_inicio AS asignacion_fecha_inicio,
                a.fecha_fin AS asignacion_fecha_fin,
                CONCAT(TO_CHAR(a.hora_inicio,'HH24:MI'),' - ', TO_CHAR(a.hora_fin,'HH24:MI')) AS asignacion_horario,
                a.estado_asignacion,
                u.nombre_completo AS solicitante,
                u.matricula AS matricula,
                CASE
                    WHEN a.estado_asignacion = 'aprobado'
                         AND a.fecha_fin >= CURRENT_DATE  THEN 'ocupado'
                    WHEN a.estado_asignacion = 'aprobado'
                         AND a.fecha_fin < CURRENT_DATE   THEN 'disponible'
                    WHEN a.estado_asignacion IN ('pendiente','en_revision')
                         AND a.fecha_fin >= CURRENT_DATE  THEN 'reservado'
                    ELSE e.estado_actual
                END AS estado_visual
             FROM   oficinas o
             LEFT JOIN edificios ed ON o.id_edificio = ed.id_edificio
             LEFT JOIN espacios e ON e.id_oficina = o.id_oficina AND e.activo = true
             LEFT JOIN LATERAL (
                SELECT * FROM asignaciones_espacios aa
                WHERE aa.id_espacio = e.id_espacio
                ORDER BY aa.created_at DESC
                LIMIT 1
             ) a ON true
             LEFT JOIN usuarios u ON u.id_usuario = a.id_usuario
             WHERE  o.activo = true
             ORDER BY ed.nombre_edificio, o.codigo_oficina, e.codigo_espacio"
        );
        $data = [];
        while ($row = pg_fetch_assoc($res)) {
            $data[] = $row;
        }
        $con->closeDB();
        return $data;
    }

    public function getEspaciosDeOficina($id_oficina) {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->queryParams(
            "SELECT e.id_espacio, e.codigo_espacio, e.nombre_espacio,
                    e.tipo_espacio, e.capacidad, e.estado_actual
             FROM   espacios e
             WHERE  e.id_oficina = $1 AND e.activo = true
             ORDER BY e.codigo_espacio",
            [intval($id_oficina)]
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