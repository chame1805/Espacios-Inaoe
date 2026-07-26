<?php
date_default_timezone_set("America/Mexico_City");

class home extends \Model {

    public function getStatsEspacios() {
        $res = $this->query(
            "SELECT COUNT(*) AS total,
                    COUNT(*) FILTER (WHERE estado_actual='disponible') AS disponibles,
                    COUNT(*) FILTER (WHERE estado_actual='ocupado')    AS ocupados,
                    COUNT(*) FILTER (WHERE estado_actual='reservado')  AS reservados
             FROM espacios WHERE activo=true"
        );
        $row = $res ? pg_fetch_assoc($res) : false;
        return $row ?: ['total'=>0,'disponibles'=>0,'ocupados'=>0,'reservados'=>0];
    }

    public function getStatsAsignaciones() {
        $res = $this->query(
            "SELECT COUNT(*) FILTER (WHERE estado_asignacion='aprobado' AND fecha_fin >= CURRENT_DATE) AS activas,
                    COUNT(*) FILTER (WHERE fecha_fin < CURRENT_DATE)                                   AS vencidas
             FROM asignaciones_espacios"
        );
        $row = $res ? pg_fetch_assoc($res) : false;
        return $row ?: ['activas'=>0,'vencidas'=>0];
    }

    public function getSolicitudesPendientesCount() {
        $res = $this->query(
            "SELECT COUNT(*) AS total FROM solicitudes_espacios WHERE estado IN ('pendiente','en_revision')"
        );
        $row = $res ? pg_fetch_assoc($res) : false;
        return $row ? intval($row['total']) : 0;
    }

    public function getChartDataPorTipo() {
        $res = $this->query(
            "SELECT tipo_espacio,
                    COUNT(*) AS total,
                    COUNT(*) FILTER (WHERE estado_actual='ocupado') AS ocupadas
             FROM espacios WHERE activo=true
             GROUP BY tipo_espacio ORDER BY tipo_espacio"
        );
        $data = [];
        if ($res) {
            while ($row = pg_fetch_assoc($res)) $data[] = $row;
        }
        return $data;
    }

    public function getReservacionesRecientes($limit = 5) {
        $res = $this->query(
            "SELECT e.nombre_espacio,
                    u.nombre_completo AS usuario,
                    CONCAT(TO_CHAR(a.hora_inicio,'HH24:MI'),' - ',TO_CHAR(a.hora_fin,'HH24:MI')) AS horario,
                    a.estado_asignacion
             FROM asignaciones_espacios a
             JOIN espacios e ON e.id_espacio = a.id_espacio
             JOIN usuarios u ON u.id_usuario = a.id_usuario
             ORDER BY a.created_at DESC LIMIT " . intval($limit)
        );
        $data = [];
        if ($res) {
            while ($row = pg_fetch_assoc($res)) $data[] = $row;
        }
        return $data;
    }

    public function getAlumnoInfo(int $id_usuario) {
        $res = $this->queryParams(
            "SELECT u.nombre_completo, u.correo_institucional, u.matricula,
                    u.telefono, r.nombre AS rol,
                    COALESCE(p.nombre_programa, 'Sin programa') AS programa
             FROM   usuarios u
             INNER  JOIN roles r ON u.id_rol = r.id_rol
             LEFT   JOIN programas_academicos p ON u.id_programa = p.id_programa
             WHERE  u.id_usuario = $1",
            [$id_usuario]
        );
        $row = $res ? pg_fetch_assoc($res) : false;
        return $row ?: [];
    }
}
