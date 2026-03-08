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
        $res = $con->queryParams(
            "INSERT INTO edificios (nombre_edificio, clave_edificio, num_pisos, descripcion, ubicacion_referencia)
             VALUES ($1,$2,$3,$4,$5) RETURNING id_edificio",
            [trim($nombre), trim($clave), intval($pisos), trim($descripcion), trim($ubicacion)]
        );
        $row = pg_fetch_assoc($res);
        $con->closeDB();
        return $row ? ['success' => true, 'id' => $row['id_edificio']] : ['success' => false];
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
        $res = $con->queryParams(
            "UPDATE edificios SET activo = false WHERE id_edificio = $1",
            [intval($id)]
        );
        $ok = (pg_affected_rows($res) > 0);
        $con->closeDB();
        return ['success' => $ok];
    }
}
?>
