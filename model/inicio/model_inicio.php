<?php
date_default_timezone_set("America/Mexico_City"); // fija la zona horaria de PHP para que coincida con la de la BD

// Modelo de acceso a datos de la pantalla de inicio/dashboard: estadísticas agregadas para las tarjetas y gráficas.
class inicio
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

    // Cuenta espacios activos por estado (total, disponibles, ocupados, reservados) para las tarjetas del dashboard.
    public function getStatsEspacios() {
        $res = $this->query(
            "SELECT COUNT(*) AS total,
                    COUNT(*) FILTER (WHERE estado_actual='disponible') AS disponibles,
                    COUNT(*) FILTER (WHERE estado_actual='ocupado')    AS ocupados,
                    COUNT(*) FILTER (WHERE estado_actual='reservado')  AS reservados
             FROM espacios WHERE activo=true"
        );
        $row = $res ? pg_fetch_assoc($res) : false; // solo intenta leer la fila si la query no falló
        return $row ?: ['total'=>0,'disponibles'=>0,'ocupados'=>0,'reservados'=>0]; // valores en cero si algo falló
    }

    // Cuenta asignaciones activas (vigentes) y vencidas para el resumen del dashboard.
    public function getStatsAsignaciones() {
        $res = $this->query(
            "SELECT COUNT(*) FILTER (WHERE estado_asignacion='aprobado' AND fecha_fin >= CURRENT_DATE) AS activas,
                    COUNT(*) FILTER (WHERE fecha_fin < CURRENT_DATE)                                   AS vencidas
             FROM asignaciones_espacios"
        );
        $row = $res ? pg_fetch_assoc($res) : false;
        return $row ?: ['activas'=>0,'vencidas'=>0];
    }

    // Cuenta cuántas solicitudes están pendientes o en revisión (para el badge de notificaciones).
    public function getSolicitudesPendientesCount() {
        $res = $this->query(
            "SELECT COUNT(*) AS total FROM solicitudes_espacios WHERE estado IN ('pendiente','en_revision')"
        );
        $row = $res ? pg_fetch_assoc($res) : false;
        return $row ? intval($row['total']) : 0; // 0 si la query falló o no hay filas
    }

    // Trae el conteo de espacios (total y ocupados) agrupado por tipo, para la gráfica de barras del dashboard.
    public function getChartDataPorTipo() {
        $res = $this->query(
            "SELECT tipo_espacio,
                    COUNT(*) AS total,
                    COUNT(*) FILTER (WHERE estado_actual='ocupado') AS ocupadas
             FROM espacios WHERE activo=true
             GROUP BY tipo_espacio ORDER BY tipo_espacio"
        );
        $data = [];
        if ($res) { // solo recorre el cursor si la query fue exitosa
            while ($row = pg_fetch_assoc($res)) $data[] = $row;
        }
        return $data;
    }

    // Trae las últimas $limit asignaciones creadas, para la tabla de "actividad reciente" del dashboard.
    public function getReservacionesRecientes($limit = 5) {
        $res = $this->query(
            "SELECT e.nombre_espacio,
                    u.nombre_completo AS usuario,
                    CONCAT(TO_CHAR(a.hora_inicio,'HH24:MI'),' - ',TO_CHAR(a.hora_fin,'HH24:MI')) AS horario,
                    a.estado_asignacion
             FROM asignaciones_espacios a
             JOIN espacios e ON e.id_espacio = a.id_espacio
             JOIN usuarios u ON u.id_usuario = a.id_usuario
             ORDER BY a.created_at DESC LIMIT " . intval($limit) // intval() aquí evita inyección SQL al concatenar directo
        );
        $data = [];
        if ($res) {
            while ($row = pg_fetch_assoc($res)) $data[] = $row;
        }
        return $data;
    }

    // Trae los datos básicos de un alumno/usuario (nombre, correo, matrícula, rol, programa) para su tarjeta de perfil.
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
        return $row ?: []; // array vacío si no se encontró el usuario
    }
}
