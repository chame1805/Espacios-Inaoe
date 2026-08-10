<?php
date_default_timezone_set("America/Mexico_City"); // fija la zona horaria de PHP para que coincida con la de la BD

// Modelo de acceso a datos del módulo "oficinas": todo el SQL relacionado a la tabla oficinas vive aquí.
class oficinas
{
    private ?\DBconnection $connection = null; // conexión a BD, se crea perezosamente (lazy) en el primer uso

    // Abre la conexión a BD la primera vez que se necesita, y reutiliza la misma instancia después.
    private function db(): \DBconnection
    {
        if ($this->connection === null) { // todavía no se ha abierto conexión en este request
            $this->connection = new \DBconnection(); // crea el wrapper de conexión
            $this->connection->openDB(); // abre la conexión real a Postgres
        }
        return $this->connection; // regresa la conexión (nueva o ya existente)
    }

    // Atajo protegido para ejecutar SQL sin parámetros desde los métodos de esta clase.
    protected function query(string $sql)
    {
        return $this->db()->query($sql);
    }

    // Atajo protegido para ejecutar SQL parametrizado ($1, $2, ...) desde los métodos de esta clase.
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

    // Trae todas las oficinas activas, con datos del edificio y el conteo de espacios que tiene cada una.
    public function listOficinas() {
        $res = $this->query(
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
        $data = []; // acumulador de filas a devolver
        while ($row = pg_fetch_assoc($res)) { // recorre el cursor de resultados fila por fila
            $data[] = $row; // agrega la fila al array de salida
        }
        return $data; // array de oficinas (posiblemente vacío)
    }

    // Trae una oficina por su id, junto con el nombre y clave de su edificio.
    public function getOficina($id) {
        $res = $this->queryParams(
            "SELECT o.*, ed.nombre_edificio, ed.clave_edificio
             FROM   oficinas o
             LEFT JOIN edificios ed ON o.id_edificio = ed.id_edificio
             WHERE  o.id_oficina = $1",
            [intval($id)] // castea a entero antes de mandarlo como parámetro
        );
        $row = pg_fetch_assoc($res); // toma la única fila esperada (o false si no hay match)
        return $row ?: []; // array vacío si no se encontró la oficina
    }

    // Crea una oficina nueva, o si ya existe una con el mismo código (aunque esté desactivada) la reactiva/actualiza (UPSERT).
    // FIX: recibe equipamiento como parámetros, ya no lee $_POST desde el modelo
    public function saveOficina($id_edificio, $codigo, $nombre, $piso, $capacidad, $descripcion, $responsable, $telefono, $proyector = false, $internet = false, $ac = false, $otros = null) {
        $res = $this->queryParams(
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
                intval($id_edificio), // $1: edificio al que pertenece
                trim($codigo), // $2: código único de la oficina
                trim($nombre), // $3: nombre visible
                intval($piso), // $4: piso
                intval($capacidad), // $5: capacidad máxima
                trim($descripcion), // $6: descripción libre
                trim($responsable), // $7: nombre del responsable de la oficina
                trim($telefono), // $8: teléfono de contacto
                $proyector ? 'true' : 'false', // $9: tiene proyector (bool como texto para Postgres)
                $internet  ? 'true' : 'false', // $10: tiene internet
                $ac        ? 'true' : 'false', // $11: tiene aire acondicionado
                $otros ? trim($otros) : null // $12: equipamiento adicional en texto libre, o null si no se dio
            ]
        );
        if (!$res) { // la query falló (error de BD)
            $err = $this->lastError(); // recupera el mensaje de error real
            return ['success' => false, 'message' => $err ?: 'No se pudo crear la oficina.'];
        }
        $row = pg_fetch_assoc($res); // toma la fila con el id insertado/actualizado (RETURNING)
        return $row ? ['success' => true, 'id' => $row['id_oficina']] : ['success' => false, 'message' => 'No se pudo crear la oficina.'];
    }

    // Actualiza los datos de una oficina existente por id.
    // FIX: igual que saveOficina, recibe equipamiento como parámetros
    public function updateOficina($id, $id_edificio, $codigo, $nombre, $piso, $capacidad, $descripcion, $responsable, $telefono, $proyector = false, $internet = false, $ac = false, $otros = null) {
        $res = $this->queryParams(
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
                intval($id), // $1: oficina a actualizar
                intval($id_edificio), // $2
                trim($codigo), // $3
                trim($nombre), // $4
                intval($piso), // $5
                intval($capacidad), // $6
                trim($descripcion), // $7
                trim($responsable), // $8
                trim($telefono), // $9
                $proyector ? 'true' : 'false', // $10
                $internet  ? 'true' : 'false', // $11
                $ac        ? 'true' : 'false', // $12
                $otros ? trim($otros) : null // $13
            ]
        );
        $ok = (pg_affected_rows($res) > 0); // true si al menos una fila fue modificada
        return ['success' => $ok];
    }

    // Baja lógica de una oficina: la desactiva y desactiva en cascada todos sus espacios.
    public function deleteOficina($id) {
        // Desactivar todos los espacios de la oficina en cascada
        $this->queryParams(
            "UPDATE espacios SET activo = false WHERE id_oficina = $1",
            [intval($id)]
        );
        $res = $this->queryParams(
            "UPDATE oficinas SET activo = false WHERE id_oficina = $1",
            [intval($id)]
        );
        $ok = (pg_affected_rows($res) > 0); // true si la oficina existía y se desactivó
        return ['success' => $ok];
    }

    // Lista las oficinas activas de un edificio dado (para poblar selects dependientes).
    public function listOficinasPorEdificio($id_edificio) {
        $res = $this->queryParams(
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
        return $data;
    }

    // Trae todas las oficinas activas junto con cada uno de sus espacios y el estado visual calculado
    // (ocupado/disponible/reservado) según la asignación más reciente de cada espacio.
    public function listOficinasConEspacios() {
        $res = $this->query(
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
        return $data;
    }

    // Lista los espacios activos que pertenecen a una oficina específica.
    public function getEspaciosDeOficina($id_oficina) {
        $res = $this->queryParams(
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
        return $data;
    }
}
?>
