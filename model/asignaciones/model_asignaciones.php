<?php
date_default_timezone_set("America/Mexico_City");
require_once '../../model/db_connection.php';

class asignaciones {

    private function calcularFechaFinPorNivel($con, $id_usuario, $fecha_inicio) {
        if (!$fecha_inicio) {
            return null;
        }
        $res = $con->queryParams(
            "SELECT nivel_academico::text AS nivel FROM usuarios WHERE id_usuario = $1 LIMIT 1",
            [intval($id_usuario)]
        );
        $row = $res ? pg_fetch_assoc($res) : null;
        $nivel = strtolower(trim($row['nivel'] ?? ''));
        $years = ($nivel === 'maestria' || $nivel === 'maestría') ? 3 : 5;
        $ts = strtotime($fecha_inicio . ' +' . $years . ' years');
        return date('Y-m-d', $ts);
    }

    public function listAsignaciones() {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->query(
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
        $data = [];
        while ($row = pg_fetch_assoc($res)) {
            $data[] = $row;
        }
        $con->closeDB();
        return $data;
    }

    public function getAsignacion($id) {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->queryParams(
            "SELECT a.*, u.nombre_completo AS alumno, e.codigo_espacio, e.nombre_espacio
             FROM   asignaciones_espacios a
             INNER JOIN usuarios u ON a.id_usuario = u.id_usuario
             INNER JOIN espacios e ON a.id_espacio = e.id_espacio
             WHERE  a.id_asignacion = $1",
            [intval($id)]
        );
        $row = pg_fetch_assoc($res);
        $con->closeDB();
        return $row ?: [];
    }

    public function saveAsignacion($id_usuario, $id_espacio, $id_aprobado_por,
                                   $fecha_inicio, $fecha_fin, $horario_dias,
                                   $hora_inicio, $hora_fin, $observaciones) {
        $con = new DBconnection();
        $con->openDB();
		$fecha_fin = $this->calcularFechaFinPorNivel($con, $id_usuario, $fecha_inicio);
        $res = $con->queryParams(
            "INSERT INTO asignaciones_espacios
                (id_usuario, id_espacio, id_aprobado_por, fecha_inicio, fecha_fin,
                 horario_dias, hora_inicio, hora_fin, observaciones,
                 estado_asignacion, terminos_aceptados)
             VALUES ($1,$2,$3,$4,$5,$6,$7,$8,$9,'aprobado',true)
             RETURNING id_asignacion",
            [
                intval($id_usuario), intval($id_espacio), intval($id_aprobado_por),
                $fecha_inicio, $fecha_fin,
                trim($horario_dias),
                $hora_inicio ?: null,
                $hora_fin    ?: null,
                trim($observaciones)
            ]
        );
        if ($res) {
            $row = pg_fetch_assoc($res);
            // Marcar espacio como ocupado
            $con->queryParams(
                "UPDATE espacios SET estado_actual = 'ocupado' WHERE id_espacio = $1",
                [intval($id_espacio)]
            );
            $con->closeDB();
            return ['success' => true, 'id' => $row['id_asignacion']];
        }
        $con->closeDB();
        return ['success' => false];
    }

    public function updateEstado($id, $estado) {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->queryParams(
            "UPDATE asignaciones_espacios SET estado_asignacion = $2 WHERE id_asignacion = $1",
            [intval($id), $estado]
        );
        $ok = (pg_affected_rows($res) > 0);
        $con->closeDB();
        return ['success' => $ok];
    }

    public function listUsuariosAlumnos() {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->query(
              "SELECT u.id_usuario, u.nombre_completo, u.correo_institucional, u.nivel_academico::text AS nivel_academico
             FROM   usuarios u
             WHERE  u.activo = true
             ORDER BY u.nombre_completo"
        );
        $data = [];
        while ($row = pg_fetch_assoc($res)) {
            $data[] = $row;
        }
        $con->closeDB();
        return $data;
    }

    public function listEspaciosDisponibles() {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->query(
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
        $con->closeDB();
        return $data;
    }

    public function getAsignacionesPorUsuario($id_usuario) {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->queryParams(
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
        $con->closeDB();
        return $data;
    }

    public function statsAsignaciones() {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->query(
            "SELECT
                COUNT(*)                                                 AS total,
                COUNT(*) FILTER (WHERE estado_asignacion = 'aprobado'
                                   AND fecha_fin >= CURRENT_DATE)        AS activas,
                COUNT(*) FILTER (WHERE fecha_fin < CURRENT_DATE)        AS vencidas,
                COUNT(*) FILTER (WHERE estado_asignacion = 'cancelado') AS canceladas
             FROM asignaciones_espacios"
        );
        $row = pg_fetch_assoc($res);
        $con->closeDB();
        return $row ?: [];
    }
}
?>
