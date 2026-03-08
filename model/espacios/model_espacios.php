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
                    e.descripcion, e.activo,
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
            "SELECT e.*, ed.nombre_edificio
             FROM   espacios e
             LEFT JOIN edificios ed ON e.id_edificio = ed.id_edificio
             WHERE  e.id_espacio = $1",
            [intval($id)]
        );
        $row = pg_fetch_assoc($res);
        $con->closeDB();
        return $row ?: [];
    }

    public function saveEspacio($id_edificio, $codigo, $nombre, $piso, $capacidad,
                                $tipo, $estado, $proyector, $ac, $internet, $descripcion) {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->queryParams(
            "INSERT INTO espacios
                (id_edificio, codigo_espacio, nombre_espacio, piso, capacidad,
                 tipo_espacio, estado_actual, tiene_proyector, tiene_ac, tiene_internet, descripcion)
             VALUES ($1,$2,$3,$4,$5,$6,$7,$8,$9,$10,$11)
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
                trim($descripcion)
            ]
        );
        $row = pg_fetch_assoc($res);
        $con->closeDB();
        return $row ? ['success' => true, 'id' => $row['id_espacio']] : ['success' => false];
    }

    public function updateEspacio($id, $id_edificio, $codigo, $nombre, $piso, $capacidad,
                                  $tipo, $estado, $proyector, $ac, $internet, $descripcion) {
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
                descripcion    = $12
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
                trim($descripcion)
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
}
?>
