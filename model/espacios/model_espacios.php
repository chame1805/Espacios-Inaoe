<?php
date_default_timezone_set("America/Mexico_City");
require_once '../../model/db_connection.php';

class espacios {

    public function listEspacios() {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->query(
            "SELECT e.id_espacio, e.codigo_espacio, e.nombre_espacio, e.piso,
                    e.capacidad, e.tipo_espacio, e.estado_actual,
                    e.tiene_proyector, e.tiene_ac, e.tiene_internet,
                    e.descripcion, e.activo, e.numero_oficina,
                    ed.nombre_edificio
             FROM   espacios e
             LEFT JOIN edificios ed ON e.id_edificio = ed.id_edificio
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
            "SELECT e.*, ed.nombre_edificio, o.codigo_oficina, o.nombre_oficina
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

    public function saveEspacio($id_edificio, $codigo, $nombre, $piso, $capacidad,
                                $tipo, $estado, $proyector, $ac, $internet, $descripcion,
                                $numero_oficina = null, $equipamiento_otro = null, $fecha_inicio = null,
                                $fecha_fin = null, $horario = null) {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->queryParams(
            "INSERT INTO espacios
                (id_edificio, codigo_espacio, nombre_espacio, piso, capacidad,
                 tipo_espacio, estado_actual, tiene_proyector, tiene_ac, tiene_internet,
                 descripcion, numero_oficina, equipamiento_otro, fecha_inicio, fecha_fin, horario)
             VALUES ($1,$2,$3,$4,$5,$6,$7,$8,$9,$10,$11,$12,$13,$14,$15,$16)
             RETURNING id_espacio",
            [
                intval($id_edificio),
                trim($codigo),
                trim($nombre),
                intval($piso),
                intval($capacidad),
                $tipo,
                $estado,
                ($proyector == '1' || $proyector === true) ? 'true' : 'false',
                ($ac       == '1' || $ac       === true) ? 'true' : 'false',
                ($internet == '1' || $internet === true) ? 'true' : 'false',
                trim($descripcion),
                !empty($numero_oficina) ? trim($numero_oficina) : null,
                !empty($equipamiento_otro) ? trim($equipamiento_otro) : null,
                !empty($fecha_inicio) ? $fecha_inicio : null,
                !empty($fecha_fin) ? $fecha_fin : null,
                !empty($horario) ? trim($horario) : null
            ]
        );
        $row = pg_fetch_assoc($res);
        $con->closeDB();
        return $row ? ['success' => true, 'id' => $row['id_espacio']] : ['success' => false];
    }

    public function updateEspacio($id, $id_edificio, $codigo, $nombre, $piso, $capacidad,
                                  $tipo, $estado, $proyector, $ac, $internet, $descripcion,
                                  $numero_oficina = null, $equipamiento_otro = null, $fecha_inicio = null,
                                  $fecha_fin = null, $horario = null) {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->queryParams(
            "UPDATE espacios SET
                id_edificio    = $2,
                codigo_espacio = $3,
                nombre_espacio = $4,
                piso           = $5,
                capacidad      = $6,
                tipo_espacio   = $7,
                estado_actual  = $8,
                tiene_proyector= $9,
                tiene_ac       = $10,
                tiene_internet = $11,
                descripcion    = $12,
                numero_oficina = $13,
                equipamiento_otro = $14,
                fecha_inicio   = $15,
                fecha_fin      = $16,
                horario        = $17
             WHERE id_espacio = $1",
            [
                intval($id),
                intval($id_edificio),
                trim($codigo),
                trim($nombre),
                intval($piso),
                intval($capacidad),
                $tipo,
                $estado,
                ($proyector == '1' || $proyector === true) ? 'true' : 'false',
                ($ac        == '1' || $ac        === true) ? 'true' : 'false',
                ($internet  == '1' || $internet  === true) ? 'true' : 'false',
                trim($descripcion),
                !empty($numero_oficina) ? trim($numero_oficina) : null,
                !empty($equipamiento_otro) ? trim($equipamiento_otro) : null,
                !empty($fecha_inicio) ? $fecha_inicio : null,
                !empty($fecha_fin) ? $fecha_fin : null,
                !empty($horario) ? trim($horario) : null
            ]
        );
        $ok = (pg_affected_rows($res) > 0);
        $con->closeDB();
        return ['success' => $ok];
    }

    public function deleteEspacio($id) {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->queryParams(
            "UPDATE espacios SET activo = false WHERE id_espacio = $1",
            [intval($id)]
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
