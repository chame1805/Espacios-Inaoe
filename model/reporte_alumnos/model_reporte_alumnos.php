<?php
date_default_timezone_set("America/Mexico_City"); // fija la zona horaria de PHP para que coincida con la de la BD

// Modelo de acceso a datos del módulo "reporte de alumnos": vista consolidada de cada alumno con su
// espacio, límite académico y estado de asistencia en los dos periodos (activo y próximo).
class reporte_alumnos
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

    // Trae la tabla completa del reporte: cada alumno con su espacio (si tiene), fecha límite académica
    // calculada según su nivel, y su asistencia ("Sí"/"No") en el periodo activo y en el próximo.
    public function listReporteAlumnos() {
        $this->query("ALTER TABLE periodos ADD COLUMN IF NOT EXISTS habilitado BOOLEAN DEFAULT FALSE"); // migración perezosa: agrega la columna si aún no existe (idempotente)
        $res = $this->query(
            "SELECT
                u.id_usuario,
                u.nombre_completo,
                CASE WHEN a.id_asignacion IS NOT NULL THEN 'Asignado' ELSE 'No asignado' END AS estatus_asignacion,
                COALESCE(e.codigo_espacio, '')  AS espacio_codigo,
                u.matricula,
                COALESCE(p.nombre_programa, '') AS programa,
                u.nivel_academico::text         AS grado,
                u.fecha_ingreso,
                lim.fecha_limite_academico,
                (lim.fecha_limite_academico - CURRENT_DATE) AS dias_restantes_limite,
                a.id_asignacion,
                a.fecha_inicio AS fecha_asignacion_espacio,
                a.fecha_entrega_llave,
                per_act.id               AS periodo_activo_id,
                per_act.nombre_periodo   AS periodo_activo_nombre,
                per_act.anio             AS periodo_activo_anio,
                (per_act.fecha_fin - CURRENT_DATE) AS periodo_activo_dias_restantes,
                COALESCE(per_act.habilitado, false)  AS periodo_activo_habilitado,
                CASE WHEN COALESCE(ap_act.asistio, false) THEN '1' ELSE '0' END AS periodo_activo_asistio,
                per_prox.id              AS periodo_proximo_id,
                per_prox.nombre_periodo  AS periodo_proximo_nombre,
                per_prox.anio            AS periodo_proximo_anio,
                CASE WHEN COALESCE(ap_prox.asistio, false) THEN '1' ELSE '0' END AS periodo_proximo_asistio,
                (per_prox.fecha_fin - CURRENT_DATE) AS periodo_proximo_dias_restantes,
                COALESCE(per_prox.habilitado, false) AS periodo_proximo_habilitado,
                COALESCE(u.estatus_estudiante, 'Activo') AS estatus_estudiante
             FROM  usuarios u
             INNER JOIN roles r ON u.id_rol = r.id_rol AND r.nombre = 'alumno'
             LEFT  JOIN programas_academicos p ON p.id_programa = u.id_programa
             LEFT  JOIN LATERAL (
                 SELECT
                     -- Fin del último periodo académico + 1 mes de gracia para desocupar la oficina.
                     (CASE
                         WHEN u.fecha_ingreso IS NULL THEN NULL
                         -- Especialidad = 2 periodos (1 año)
                         WHEN u.nivel_academico::text ILIKE '%especialidad%' THEN
                             CASE
                                 WHEN EXTRACT(MONTH FROM u.fecha_ingreso) <= 7
                                     THEN MAKE_DATE(EXTRACT(YEAR FROM u.fecha_ingreso)::int, 12, 31)
                                 ELSE
                                     MAKE_DATE(EXTRACT(YEAR FROM u.fecha_ingreso)::int + 1, 7, 31)
                             END
                         -- Maestría = 7 periodos
                         WHEN u.nivel_academico::text ILIKE '%maestr%' THEN
                             CASE
                                 WHEN EXTRACT(MONTH FROM u.fecha_ingreso) <= 7
                                     THEN MAKE_DATE(EXTRACT(YEAR FROM u.fecha_ingreso)::int + 3, 7, 31)
                                 ELSE
                                     MAKE_DATE(EXTRACT(YEAR FROM u.fecha_ingreso)::int + 3, 12, 31)
                             END
                         -- Doctorado = 10 periodos
                         ELSE
                             CASE
                                 WHEN EXTRACT(MONTH FROM u.fecha_ingreso) <= 7
                                     THEN MAKE_DATE(EXTRACT(YEAR FROM u.fecha_ingreso)::int + 4, 12, 31)
                                 ELSE
                                     MAKE_DATE(EXTRACT(YEAR FROM u.fecha_ingreso)::int + 5, 7, 31)
                             END
                     END + INTERVAL '1 month')::date AS fecha_limite_academico
             ) lim ON true
             LEFT  JOIN LATERAL (
                 SELECT ae.id_asignacion, ae.fecha_inicio, ae.fecha_entrega_llave, ae.id_espacio, ae.fecha_fin
                 FROM   asignaciones_espacios ae
                 WHERE  ae.id_usuario = u.id_usuario
                   AND  ae.estado_asignacion = 'aprobado'
                   AND  ae.fecha_fin >= CURRENT_DATE
                 ORDER  BY ae.created_at DESC
                 LIMIT  1
             ) a ON true
             LEFT  JOIN espacios e ON e.id_espacio = a.id_espacio
             -- Columna Enero-Julio = slot activo, columna Agosto-Diciembre = slot próximo.
             -- El año de cada una lo captura el admin a mano (ver setPeriodoSlot).
             LEFT  JOIN periodos per_act  ON per_act.activo  = true
             LEFT  JOIN periodos per_prox ON per_prox.proximo = true
             LEFT  JOIN alumno_periodos ap_act  ON ap_act.id_usuario  = u.id_usuario AND ap_act.id_periodo  = per_act.id
             LEFT  JOIN alumno_periodos ap_prox ON ap_prox.id_usuario = u.id_usuario AND ap_prox.id_periodo = per_prox.id
             WHERE u.activo = true
             ORDER BY u.nombre_completo"
        );
        $data = []; // acumulador de filas
        while ($row = pg_fetch_assoc($res)) { // recorre el cursor fila por fila
            $data[] = $row;
        }
        return $data;
    }

    // Marca (o desmarca) si un alumno asistió/ocupó espacio en un periodo dado. Un alumno no puede
    // quedar marcado "Sí" simultáneamente en el periodo activo y en el próximo.
    public function setAsistioPeriodo($id_usuario, $id_periodo, $asistio) {
        $id    = intval($id_usuario);
        $idPer = intval($id_periodo);
        if ($idPer <= 0) { // periodo inválido
            return ['success' => false, 'error' => 'Periodo no válido.'];
        }

        // Un alumno no puede quedar marcado "Sí" en el periodo activo y en el próximo a la vez.
        if ($asistio) { // solo aplica esta regla cuando se está marcando "Sí" (no al desmarcar)
            $rowPer = pg_fetch_assoc($this->queryParams(
                "SELECT activo, proximo FROM periodos WHERE id = \$1", [$idPer]
            ));
            $esActivo  = $rowPer && ($rowPer['activo']  === 't' || $rowPer['activo']  === true); // normaliza el bool de Postgres
            $esProximo = $rowPer && ($rowPer['proximo'] === 't' || $rowPer['proximo'] === true);
            if ($esActivo || $esProximo) { // el periodo elegido es uno de los dos slots vigentes
                $otroCampo = $esActivo ? 'proximo' : 'activo'; // el slot contrario, para limpiar su "Sí" si lo tenía
                $this->queryParams(
                    "UPDATE alumno_periodos SET asistio = false
                     WHERE id_usuario = \$1
                       AND id_periodo IN (SELECT id FROM periodos WHERE $otroCampo = true)",
                    [$id]
                );
            }
        }

        $asistioSql = $asistio ? 'TRUE' : 'FALSE'; // literal boolean para insertar directo en el SQL
        $res = $this->queryParams(
            "INSERT INTO alumno_periodos (id_usuario, id_periodo, asistio)
             VALUES (\$1, \$2, $asistioSql)
             ON CONFLICT (id_usuario, id_periodo) DO UPDATE SET asistio = EXCLUDED.asistio",
            [$id, $idPer]
        );
        if ($res === false) { // falló el insert/update
            $err = $this->lastError();
            return ['success' => false, 'error' => 'Error BD: ' . $err];
        }
        return ['success' => true];
    }

    // Trae el periodo marcado como "activo" (columna Enero-Julio); si no hay ninguno, devuelve valores por defecto.
    public function getPeriodoActivo() {
        $res = $this->query("SELECT id, nombre_periodo, anio, activo FROM periodos WHERE activo = true LIMIT 1");
        $row = $res ? pg_fetch_assoc($res) : null;
        return $row ?: ['id' => null, 'nombre_periodo' => '', 'anio' => date('Y'), 'activo' => true]; // valores por defecto si no hay periodo activo
    }

    // Sobreescribe el año de la columna "Enero-Julio" (slot=activo) o "Agosto-Diciembre"
    // (slot=proximo). El nombre queda fijo por columna; solo el año se captura a mano.
    // Un periodo que ya terminó (fecha_fin en el pasado) no se puede volver a usar.
    // Capturar el año NO habilita el periodo para registro/renovación — eso lo hace el
    // admin aparte con el botón Activar periodo (ver setPeriodoHabilitado).
    public function setPeriodoSlot($slot, $anio) {
        $this->query("ALTER TABLE periodos ADD COLUMN IF NOT EXISTS habilitado BOOLEAN DEFAULT FALSE"); // migración perezosa
        $slot   = $slot === 'proximo' ? 'proximo' : 'activo'; // solo dos valores válidos, cualquier otra cosa cae en 'activo'
        $nombre = $slot === 'proximo' ? 'Agosto-Diciembre' : 'Enero-Julio'; // nombre fijo según el slot
        // El rango de año ya se validó en el controller.
        $anio   = intval($anio);

        $fecha_inicio = $nombre === 'Enero-Julio' ? "$anio-01-01" : "$anio-08-01"; // rango de fechas del periodo según el slot
        $fecha_fin    = $nombre === 'Enero-Julio' ? "$anio-07-31" : "$anio-12-31";

        $existing = pg_fetch_assoc($this->queryParams( // busca si ya existe un periodo con ese nombre+año
            "SELECT id, $slot AS ya_es_este_slot, fecha_fin FROM periodos WHERE nombre_periodo = \$1 AND anio = \$2 LIMIT 1",
            [$nombre, $anio]
        ));

        if ($existing) { // ya existía un periodo con ese nombre y año
            $yaEsEsteSlot = $existing['ya_es_este_slot'] === 't' || $existing['ya_es_este_slot'] === true;
            if (!$yaEsEsteSlot && $existing['fecha_fin'] && strtotime($existing['fecha_fin']) < strtotime(date('Y-m-d'))) { // ya terminó y no era el slot actual
                return ['success' => false, 'error' => 'Ese periodo ya terminó y no se puede volver a usar. Usa otro año.'];
            }
            $idPeriodo = intval($existing['id']);
            $this->queryParams( // actualiza las fechas del periodo existente
                "UPDATE periodos SET fecha_inicio = \$1, fecha_fin = \$2, updated_at = NOW() WHERE id = \$3",
                [$fecha_inicio, $fecha_fin, $idPeriodo]
            );
        } else { // no existía, se crea un periodo nuevo (todavía sin marcar como activo/próximo)
            $res = $this->queryParams(
                "INSERT INTO periodos (nombre_periodo, anio, activo, proximo, fecha_inicio, fecha_fin)
                 VALUES (\$1, \$2, false, false, \$3, \$4) RETURNING id",
                [$nombre, $anio, $fecha_inicio, $fecha_fin]
            );
            $row = $res ? pg_fetch_assoc($res) : null;
            if (!$row) { // falló la inserción
                $err = $this->lastError();
                return ['success' => false, 'error' => 'Error BD: ' . $err];
            }
            $idPeriodo = intval($row['id']);
        }

        // Libera el slot de quien lo tuviera y lo asigna al periodo elegido.
        $this->query("UPDATE periodos SET $slot = false, updated_at = NOW() WHERE $slot = true"); // quita el flag del periodo que antes ocupaba ese slot
        $this->queryParams("UPDATE periodos SET $slot = true, updated_at = NOW() WHERE id = \$1", [$idPeriodo]); // pone el flag en el periodo elegido

        return ['success' => true];
    }

    // Activa o desactiva para registro/renovación el periodo que ocupa esa columna
    // (Enero-Julio o Agosto-Diciembre). Este es el único interruptor que decide si el
    // periodo aparece como opción al solicitar/renovar espacio — ya no depende de fechas.
    // Solo un periodo puede estar activo a la vez: al activar uno, se desactiva el otro.
    public function setPeriodoHabilitado($slot, $habilitado) {
        $this->query("ALTER TABLE periodos ADD COLUMN IF NOT EXISTS habilitado BOOLEAN DEFAULT FALSE"); // migración perezosa
        $slot       = $slot === 'proximo' ? 'proximo' : 'activo';
        $otroSlot   = $slot === 'proximo' ? 'activo' : 'proximo'; // el slot contrario
        $habBool    = $habilitado ? 'TRUE' : 'FALSE';

        $res = $this->query(
            "UPDATE periodos SET habilitado = $habBool, updated_at = NOW() WHERE $slot = true RETURNING id"
        );
        $row = $res ? pg_fetch_assoc($res) : null;
        if (!$row) { // no hay ningún periodo en ese slot todavía
            return ['success' => false, 'error' => 'No hay un periodo configurado en esa columna. Captura el año primero.'];
        }

        if ($habilitado) { // al activar un slot, desactiva el otro para que solo uno esté habilitado
            $this->query(
                "UPDATE periodos SET habilitado = FALSE, updated_at = NOW() WHERE $otroSlot = true AND habilitado = true"
            );
        }

        return ['success' => true];
    }

    // Borra el periodo asignado a ese slot (columna Enero-Julio o Agosto-Diciembre).
    // La FK de alumno_periodos tiene ON DELETE CASCADE, así que también borra la
    // asistencia ya registrada de los alumnos en ese periodo.
    public function eliminarPeriodoSlot($slot) {
        $slot = $slot === 'proximo' ? 'proximo' : 'activo';

        $this->query("DELETE FROM periodos WHERE $slot = true");
        return ['success' => true];
    }

    // Actualiza el estatus de un alumno (Activo, Baja, Graduado, etc.).
    public function updateReporteAlumno($id_usuario, $estatus_estudiante) {
        // El estatus ya se validó contra la whitelist en el controller.
        $id      = intval($id_usuario);
        $estatus = trim($estatus_estudiante);

        $res = $this->queryParams(
            "UPDATE usuarios SET estatus_estudiante = \$2 WHERE id_usuario = \$1",
            [$id, $estatus]
        );
        if ($res === false) { // falló el update
            $err = $this->lastError();
            return ['success' => false, 'error' => 'Error BD: ' . $err];
        }

        return ['success' => true];
    }

    // Actualiza a mano la fecha en que el alumno entregó la llave de su espacio.
    public function updateFechaEntregaLlave($id_asignacion, $fecha_entrega_llave) {
        $res = $this->queryParams(
            "UPDATE asignaciones_espacios SET fecha_entrega_llave = $2 WHERE id_asignacion = $1",
            [
                intval($id_asignacion),
                !empty($fecha_entrega_llave) ? $fecha_entrega_llave : null // permite limpiar la fecha mandando vacío
            ]
        );
        $ok = ($res !== false && pg_affected_rows($res) >= 0); // >= 0 porque el update puede "afectar 0 filas" sin ser un error
        return ['success' => $ok];
    }

    // Actualiza a mano la fecha de inicio de una asignación.
    public function updateFechaAsignacion($id_asignacion, $fecha_inicio) {
        if (empty($fecha_inicio)) { // esta fecha sí es obligatoria, a diferencia de fecha_entrega_llave
            return ['success' => false, 'error' => 'La fecha de asignación no puede estar vacía.'];
        }
        $res = $this->queryParams(
            "UPDATE asignaciones_espacios SET fecha_inicio = $2 WHERE id_asignacion = $1",
            [intval($id_asignacion), $fecha_inicio]
        );
        $ok = ($res !== false && pg_affected_rows($res) >= 0);
        return ['success' => $ok];
    }
}
