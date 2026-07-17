<?php
date_default_timezone_set("America/Mexico_City");
require_once '../../model/db_connection.php';

class espacios {

    private function toPgBool($value) {
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        $normalized = strtolower(trim((string)$value));
        return in_array($normalized, ['1', 'true', 't', 'on', 'yes', 'si', 'sí'], true) ? 'true' : 'false';
    }

    public function listEspacios() {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->query(
                "SELECT e.id_espacio, e.id_oficina, e.codigo_espacio, e.nombre_espacio, e.piso,
                    e.capacidad, e.tipo_espacio, e.estado_actual,
                    e.descripcion, e.activo, e.tiene_proyector, e.tiene_internet, e.tiene_ac, e.equipamiento_otro,
                    ed.nombre_edificio, o.nombre_oficina, o.codigo_oficina,
                    a.id_asignacion,
                    u.nombre_completo AS alumno_nombre,
                    u.matricula AS alumno_matricula,
                    p.nombre_programa AS alumno_programa,
                    u.nivel_academico AS alumno_grado,
                    u.fecha_ingreso AS alumno_fecha_ingreso,
                    a.fecha_inicio AS fecha_asignacion,
                    a.fecha_fin AS fecha_entrega_llave,
                    a.fecha_fin AS fecha_limite_prestamo,
                    CASE
                        WHEN a.fecha_fin IS NOT NULL THEN (a.fecha_fin - CURRENT_DATE)
                        ELSE NULL
                    END AS dias_restantes,
                    CASE
                        WHEN a.estado_asignacion = 'aprobado' AND a.fecha_fin >= CURRENT_DATE THEN 'ocupado'
                        WHEN a.estado_asignacion = 'aprobado' AND a.fecha_fin < CURRENT_DATE THEN 'disponible'
                        WHEN a.estado_asignacion IN ('pendiente','en_revision') AND a.fecha_fin >= CURRENT_DATE THEN 'reservado'
                        ELSE e.estado_actual
                    END AS estado_visual
             FROM   espacios e
             LEFT JOIN edificios ed ON e.id_edificio = ed.id_edificio
             LEFT JOIN oficinas o ON e.id_oficina = o.id_oficina
             LEFT JOIN LATERAL (
                SELECT * FROM asignaciones_espacios aa
                WHERE aa.id_espacio = e.id_espacio
                  AND aa.estado_asignacion NOT IN ('cancelado', 'completado', 'vencido')
                ORDER BY aa.created_at DESC
                LIMIT 1
             ) a ON true
             LEFT JOIN usuarios u ON u.id_usuario = a.id_usuario
             LEFT JOIN programas_academicos p ON p.id_programa = u.id_programa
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
            "SELECT e.*, ed.nombre_edificio, o.nombre_oficina, o.codigo_oficina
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

    public function saveEspacio($id_edificio, $id_oficina, $codigo, $nombre, $piso, $capacidad,
                                $tipo, $estado, $descripcion, $numero_oficina = '',
                                $tiene_proyector = false, $tiene_ac = false, $tiene_internet = false, $equipamiento_otro = '',
                                $fecha_inicio = null,
                                $fecha_fin = null, $horario = null) {
        $con = new DBconnection();
        $con->openDB();

        $capRes = $con->queryParams(
            "SELECT o.capacidad,
                    (SELECT COUNT(*) FROM espacios WHERE id_oficina = $1 AND activo = true) AS total
             FROM oficinas o WHERE o.id_oficina = $1",
            [intval($id_oficina)]
        );
        $capRow = pg_fetch_assoc($capRes);
        if ($capRow && intval($capRow['total']) >= intval($capRow['capacidad'])) {
            $con->closeDB();
            return ['success' => false, 'error' => 'La oficina ya alcanzó su capacidad máxima de ' . intval($capRow['capacidad']) . ' espacio(s).'];
        }

        // Validar nombre duplicado en la misma oficina
        $dupRes = $con->queryParams(
            "SELECT 1 FROM espacios WHERE id_oficina = \$1 AND UPPER(nombre_espacio) = UPPER(\$2) AND activo = true LIMIT 1",
            [intval($id_oficina), trim($nombre)]
        );
        if ($dupRes && pg_fetch_assoc($dupRes)) {
            $con->closeDB();
            return ['success' => false, 'error' => 'Ya existe un espacio con el nombre "' . trim($nombre) . '" en esta oficina.'];
        }

        $res = $con->queryParams(
            "INSERT INTO espacios
                (id_edificio, id_oficina, codigo_espacio, nombre_espacio, piso, capacidad,
                 tipo_espacio, estado_actual, tiene_proyector, tiene_ac, tiene_internet,
                 descripcion, numero_oficina, equipamiento_otro, fecha_inicio, fecha_fin, horario)
             VALUES ($1,$2,$3,$4,$5,$6,$7,$8,$9,$10,$11,$12,$13,$14,$15,$16,$17)
             RETURNING id_espacio",
            [
                intval($id_edificio),
                intval($id_oficina),
                trim($codigo),
                mb_strtoupper(trim($nombre), 'UTF-8'),
                intval($piso),
                intval($capacidad),
                $tipo,
                $estado,
                $this->toPgBool($tiene_proyector),
                $this->toPgBool($tiene_ac),
                $this->toPgBool($tiene_internet),
                trim($descripcion),
                trim($numero_oficina),
                trim($equipamiento_otro),
                !empty($fecha_inicio) ? $fecha_inicio : null,
                !empty($fecha_fin) ? $fecha_fin : null,
                !empty($horario) ? trim($horario) : null
            ]
        );
        if ($res === false) {
            $error = $con->lastError();
            $con->closeDB();
            return ['success' => false, 'error' => $error ?: 'Error desconocido al guardar espacio'];
        }
        $row = pg_fetch_assoc($res);
        $con->closeDB();
        return $row ? ['success' => true, 'id' => $row['id_espacio']] : ['success' => false];
    }

    public function updateEspacio($id, $id_edificio, $id_oficina, $codigo, $nombre, $piso, $capacidad,
                                  $tipo, $estado, $descripcion, $numero_oficina = '',
                                  $tiene_proyector = false, $tiene_ac = false, $tiene_internet = false, $equipamiento_otro = '',
                                  $fecha_inicio = null,
                                  $fecha_fin = null, $horario = null) {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->queryParams(
            "UPDATE espacios SET
                id_edificio    = $2,
                id_oficina     = $3,
                codigo_espacio = $4,
                nombre_espacio = $5,
                piso           = $6,
                capacidad      = $7,
                tipo_espacio   = $8,
                estado_actual  = $9,
                tiene_proyector= $10,
                tiene_ac       = $11,
                tiene_internet = $12,
                descripcion    = $13,
                numero_oficina = $14,
                equipamiento_otro = $15,
                fecha_inicio   = $16,
                fecha_fin      = $17,
                horario        = $18
             WHERE id_espacio = $1",
            [
                intval($id),
                intval($id_edificio),
                intval($id_oficina),
                trim($codigo),
                mb_strtoupper(trim($nombre), 'UTF-8'),
                intval($piso),
                intval($capacidad),
                $tipo,
                $estado,
                $this->toPgBool($tiene_proyector),
                $this->toPgBool($tiene_ac),
                $this->toPgBool($tiene_internet),
                trim($descripcion),
                trim($numero_oficina),
                trim($equipamiento_otro),
                !empty($fecha_inicio) ? $fecha_inicio : null,
                !empty($fecha_fin) ? $fecha_fin : null,
                !empty($horario) ? trim($horario) : null
            ]
        );
        if ($res === false) {
            $error = $con->lastError();
            $con->closeDB();
            return ['success' => false, 'error' => $error ?: 'Error desconocido al actualizar espacio'];
        }
        $ok = (pg_affected_rows($res) > 0);
        $con->closeDB();
        return ['success' => $ok];
    }

    public function deleteEspacio($id) {
        $con = new DBconnection();
        $con->openDB();
        $id = intval($id);

        // Cancelar asignaciones activas del espacio
        $con->queryParams(
            "UPDATE asignaciones_espacios SET estado_asignacion = 'cancelado'
             WHERE id_espacio = $1 AND estado_asignacion = 'aprobado'",
            [$id]
        );
        // Cancelar solicitudes pendientes del espacio
        $con->queryParams(
            "UPDATE solicitudes_espacios SET estado = 'cancelado'
             WHERE id_espacio_solicitado = $1 AND estado IN ('pendiente','en_revision')",
            [$id]
        );

        $res = $con->queryParams(
            "UPDATE espacios SET activo = false WHERE id_espacio = $1",
            [$id]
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

    public function listReporteAlumnos() {
        $con = new DBconnection();
        $con->openDB();
        $con->query("ALTER TABLE periodos ADD COLUMN IF NOT EXISTS activado_manualmente BOOLEAN DEFAULT FALSE");
        $res = $con->query(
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
                COALESCE(per_act.activado_manualmente, false) AS periodo_activo_activado,
                CASE WHEN COALESCE(ap_act.asistio, false) THEN '1' ELSE '0' END AS periodo_activo_asistio,
                per_prox.id              AS periodo_proximo_id,
                per_prox.nombre_periodo  AS periodo_proximo_nombre,
                per_prox.anio            AS periodo_proximo_anio,
                CASE WHEN COALESCE(ap_prox.asistio, false) THEN '1' ELSE '0' END AS periodo_proximo_asistio,
                COALESCE(per_prox.activado_manualmente, false) AS periodo_proximo_activado,
                (per_prox.fecha_fin - CURRENT_DATE) AS periodo_proximo_dias_restantes,
                COALESCE(u.estatus_estudiante, 'Activo') AS estatus_estudiante
             FROM  usuarios u
             INNER JOIN roles r ON u.id_rol = r.id_rol AND r.nombre = 'alumno'
             LEFT  JOIN programas_academicos p ON p.id_programa = u.id_programa
             LEFT  JOIN LATERAL (
                 SELECT
                     -- Fin del último periodo académico + 1 mes de gracia para desocupar la oficina.
                     (CASE
                         WHEN u.fecha_ingreso IS NULL THEN NULL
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
        $data = [];
        while ($row = pg_fetch_assoc($res)) {
            $data[] = $row;
        }
        $con->closeDB();
        return $data;
    }

    public function setAsistioPeriodo($id_usuario, $id_periodo, $asistio) {
        $id    = intval($id_usuario);
        $idPer = intval($id_periodo);
        if ($idPer <= 0) {
            return ['success' => false, 'error' => 'Periodo no válido.'];
        }

        $con = new DBconnection();
        $con->openDB();

        // Un alumno no puede quedar marcado "Sí" en el periodo activo y en el próximo a la vez.
        if ($asistio) {
            $rowPer = pg_fetch_assoc($con->queryParams(
                "SELECT activo, proximo FROM periodos WHERE id = \$1", [$idPer]
            ));
            $esActivo  = $rowPer && ($rowPer['activo']  === 't' || $rowPer['activo']  === true);
            $esProximo = $rowPer && ($rowPer['proximo'] === 't' || $rowPer['proximo'] === true);
            if ($esActivo || $esProximo) {
                $otroCampo = $esActivo ? 'proximo' : 'activo';
                $con->queryParams(
                    "UPDATE alumno_periodos SET asistio = false
                     WHERE id_usuario = \$1
                       AND id_periodo IN (SELECT id FROM periodos WHERE $otroCampo = true)",
                    [$id]
                );
            }
        }

        $asistioSql = $asistio ? 'TRUE' : 'FALSE';
        $res = $con->queryParams(
            "INSERT INTO alumno_periodos (id_usuario, id_periodo, asistio)
             VALUES (\$1, \$2, $asistioSql)
             ON CONFLICT (id_usuario, id_periodo) DO UPDATE SET asistio = EXCLUDED.asistio",
            [$id, $idPer]
        );
        if ($res === false) {
            $err = $con->lastError();
            $con->closeDB();
            return ['success' => false, 'error' => 'Error BD: ' . $err];
        }
        $con->closeDB();
        return ['success' => true];
    }

    // Marca "Sí" en el periodo (activo o próximo) para todos los alumnos que ahorita
    // mismo tienen un espacio aprobado y vigente. Es la ÚNICA forma en que un alumno
    // pasa a "Sí" en automático — aprobar una solicitud ya no lo hace por sí solo,
    // el admin tiene que dar clic aquí (o usar el toggle manual del reporte).
    public function activarPeriodoMasivo($slot) {
        $slot = $slot === 'proximo' ? 'proximo' : 'activo';

        $con = new DBconnection();
        $con->openDB();
        $con->query("ALTER TABLE periodos ADD COLUMN IF NOT EXISTS activado_manualmente BOOLEAN DEFAULT FALSE");

        $periodo = pg_fetch_assoc($con->query("SELECT id, nombre_periodo, anio, fecha_inicio, created_at FROM periodos WHERE $slot = true LIMIT 1"));
        if (!$periodo) {
            $con->closeDB();
            return ['success' => false, 'error' => 'Primero define el año de ese periodo.'];
        }

        // El periodo "próximo" solo se puede activar cuando al periodo activo le queda
        // 1 día o menos (o ya terminó) — para no marcar de más antes de tiempo.
        if ($slot === 'proximo') {
            $actRow = pg_fetch_assoc($con->query("SELECT fecha_fin FROM periodos WHERE activo = true LIMIT 1"));
            if ($actRow && $actRow['fecha_fin']) {
                $diasRestantes = (int) floor((strtotime($actRow['fecha_fin']) - strtotime(date('Y-m-d'))) / 86400);
                if ($diasRestantes > 1) {
                    $con->closeDB();
                    $fechaFinFmt = date('d/m/Y', strtotime($actRow['fecha_fin']));
                    return ['success' => false, 'error' => 'El periodo próximo se habilitará 1 día antes de que termine el periodo activo. El periodo activo termina el ' . $fechaFinFmt . ' (' . $diasRestantes . ' días restantes).'];
                }
            }
        }

        // El periodo "próximo" queda bloqueado si el activo ya se activó y aún le queda
        // tiempo (mismo bloqueo, en espejo) — se habilita otra vez cuando a ese activo le
        // quede 1 día o menos, para poder preparar ya el siguiente Agosto-Diciembre.
        if ($slot === 'proximo') {
            $actRow2 = pg_fetch_assoc($con->query("SELECT fecha_fin, activado_manualmente FROM periodos WHERE activo = true LIMIT 1"));
            if ($actRow2) {
                $yaActivado2 = $actRow2['activado_manualmente'] === 't' || $actRow2['activado_manualmente'] === true;
                $diasRestantes2 = $actRow2['fecha_fin'] ? (int) floor((strtotime($actRow2['fecha_fin']) - strtotime(date('Y-m-d'))) / 86400) : null;
                if ($yaActivado2 && ($diasRestantes2 === null || $diasRestantes2 > 1)) {
                    $con->closeDB();
                    return ['success' => false, 'error' => 'Este periodo ya se cerró: ya se activó Enero-Julio.'];
                }
            }
        }

        // El periodo "activo" queda bloqueado una vez que el próximo ya se activó — se
        // vuelve a habilitar cuando a ese próximo le quede 1 día o menos (mismo criterio
        // que el bloqueo inverso), para poder preparar ya el siguiente Enero-Julio.
        if ($slot === 'activo') {
            $proxRow = pg_fetch_assoc($con->query("SELECT fecha_fin, activado_manualmente FROM periodos WHERE proximo = true LIMIT 1"));
            if ($proxRow) {
                $yaActivado = $proxRow['activado_manualmente'] === 't' || $proxRow['activado_manualmente'] === true;
                $diasRestantes = $proxRow['fecha_fin'] ? (int) floor((strtotime($proxRow['fecha_fin']) - strtotime(date('Y-m-d'))) / 86400) : null;
                if ($yaActivado && ($diasRestantes === null || $diasRestantes > 1)) {
                    $con->closeDB();
                    return ['success' => false, 'error' => 'Este periodo ya se cerró: ya se activó Agosto-Diciembre.'];
                }
            }
        }

        $otroSlot  = $slot === 'proximo' ? 'activo' : 'proximo';
        $idPeriodo = intval($periodo['id']);

        // Al activar este periodo, el otro queda cerrado: se le quita el "Sí" a todos
        // los que lo tuvieran ahí, sin importar si renuevan o no para el nuevo.
        $con->query(
            "UPDATE alumno_periodos SET asistio = false
             WHERE id_periodo IN (SELECT id FROM periodos WHERE $otroSlot = true)"
        );

        // Recalcula desde cero este mismo periodo: si alguien quedó en "Sí" de una
        // pasada anterior pero ya no califica ahorita, se le quita también.
        $con->query(
            "UPDATE alumno_periodos SET asistio = false WHERE id_periodo = $idPeriodo"
        );

        // Elegible = tiene una solicitud APROBADA (espacio nuevo o renovación) ligada a
        // un espacio que ahorita mismo sigue aprobado y vigente, Y esa solicitud se
        // aprobó DESPUÉS de que se creó este periodo — si no, sería contar una solicitud
        // vieja de un ciclo anterior (de antes de que este periodo ni existiera) como si
        // fuera un aviso de continuar en este.
        $res = $con->queryParams(
            "INSERT INTO alumno_periodos (id_usuario, id_periodo, asistio)
             SELECT DISTINCT s.id_usuario, $idPeriodo::int, true
             FROM solicitudes_espacios s
             JOIN asignaciones_espacios a
               ON a.id_usuario = s.id_usuario AND a.id_espacio = s.id_espacio_solicitado
             WHERE s.tipo_solicitud IN ('nueva_asignacion', 'renovacion') AND s.estado = 'aprobado'
               AND COALESCE(s.fecha_revision, s.created_at) >= \$1
               AND a.estado_asignacion = 'aprobado' AND a.fecha_fin >= CURRENT_DATE
             ON CONFLICT (id_usuario, id_periodo) DO UPDATE SET asistio = true",
            [$periodo['created_at']]
        );

        // A quien tiene un espacio aprobado pero NO tiene una solicitud aprobada que lo
        // respalde para ESTE periodo (mismo criterio que el "Sí" de arriba: aprobada
        // después de que se creó este periodo) se le cancela — si no calificó para el
        // "Sí", tampoco tiene por qué seguir con el espacio. También limpia cualquier
        // asignación cuya fecha ya haya pasado, por si acaso.
        $sinRespaldo = $con->queryParams(
            "SELECT a.id_asignacion, a.id_espacio
             FROM asignaciones_espacios a
             WHERE a.estado_asignacion = 'aprobado'
               AND (
                 a.fecha_fin < CURRENT_DATE
                 OR NOT EXISTS (
                     SELECT 1 FROM solicitudes_espacios s
                     WHERE s.id_usuario = a.id_usuario AND s.id_espacio_solicitado = a.id_espacio
                       AND s.tipo_solicitud IN ('nueva_asignacion', 'renovacion') AND s.estado = 'aprobado'
                       AND COALESCE(s.fecha_revision, s.created_at) >= \$1
                 )
               )",
            [$periodo['created_at']]
        );
        $espaciosLiberar = [];
        while ($row = pg_fetch_assoc($sinRespaldo)) {
            $espaciosLiberar[] = intval($row['id_espacio']);
        }
        if (!empty($espaciosLiberar)) {
            $con->queryParams(
                "UPDATE asignaciones_espacios SET estado_asignacion = 'cancelado', updated_at = NOW()
                 WHERE estado_asignacion = 'aprobado'
                   AND (
                     fecha_fin < CURRENT_DATE
                     OR NOT EXISTS (
                         SELECT 1 FROM solicitudes_espacios s
                         WHERE s.id_usuario = asignaciones_espacios.id_usuario
                           AND s.id_espacio_solicitado = asignaciones_espacios.id_espacio
                           AND s.tipo_solicitud IN ('nueva_asignacion', 'renovacion') AND s.estado = 'aprobado'
                           AND COALESCE(s.fecha_revision, s.created_at) >= \$1
                     )
                   )",
                [$periodo['created_at']]
            );
            $con->query(
                "UPDATE solicitudes_espacios SET estado = 'vencido', updated_at = NOW()
                 WHERE estado = 'aprobado'
                   AND id_espacio_solicitado IN (" . implode(',', $espaciosLiberar) . ")"
            );
            foreach ($espaciosLiberar as $espId) {
                $con->queryParams(
                    "UPDATE espacios SET estado_actual = 'disponible' WHERE id_espacio = \$1",
                    [$espId]
                );
            }
        }
        if ($res === false) {
            $err = $con->lastError();
            $con->closeDB();
            return ['success' => false, 'error' => 'Error BD: ' . $err];
        }
        $total = pg_affected_rows($res);

        // Queda marcado como activado: mientras siga siendo este mismo periodo (mismo
        // año), la otra columna se ve bloqueada — ya se pasó a este periodo.
        $con->queryParams(
            "UPDATE periodos SET activado_manualmente = true WHERE id = \$1",
            [$idPeriodo]
        );

        $con->closeDB();
        return [
            'success' => true,
            'total'   => $total,
            'periodo' => $periodo['nombre_periodo'] . ' ' . $periodo['anio'],
        ];
    }

    public function getPeriodoActivo() {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->query("SELECT id, nombre_periodo, anio, activo FROM periodos WHERE activo = true LIMIT 1");
        $row = $res ? pg_fetch_assoc($res) : null;
        $con->closeDB();
        return $row ?: ['id' => null, 'nombre_periodo' => '', 'anio' => date('Y'), 'activo' => true];
    }

    // Sobreescribe el año de la columna "Enero-Julio" (slot=activo) o "Agosto-Diciembre"
    // (slot=proximo). El nombre queda fijo por columna; solo el año se captura a mano.
    // Un periodo que ya terminó (fecha_fin en el pasado) no se puede volver a usar.
    public function setPeriodoSlot($slot, $anio) {
        $slot   = $slot === 'proximo' ? 'proximo' : 'activo';
        $nombre = $slot === 'proximo' ? 'Agosto-Diciembre' : 'Enero-Julio';
        $anio   = intval($anio);

        if ($anio < 2020 || $anio > 2099) {
            return ['success' => false, 'error' => 'Año no válido.'];
        }

        $fecha_inicio = $nombre === 'Enero-Julio' ? "$anio-01-01" : "$anio-08-01";
        $fecha_fin    = $nombre === 'Enero-Julio' ? "$anio-07-31" : "$anio-12-31";

        $con = new DBconnection();
        $con->openDB();
        $con->query("ALTER TABLE periodos ADD COLUMN IF NOT EXISTS activado_manualmente BOOLEAN DEFAULT FALSE");

        // Enero-Julio queda bloqueado una vez que Agosto-Diciembre ya se activó, hasta
        // que a ese Agosto-Diciembre le quede 1 día o menos.
        if ($slot === 'activo') {
            $proxRow = pg_fetch_assoc($con->query("SELECT fecha_fin, activado_manualmente FROM periodos WHERE proximo = true LIMIT 1"));
            if ($proxRow) {
                $yaActivado = $proxRow['activado_manualmente'] === 't' || $proxRow['activado_manualmente'] === true;
                $diasRestantes = $proxRow['fecha_fin'] ? (int) floor((strtotime($proxRow['fecha_fin']) - strtotime(date('Y-m-d'))) / 86400) : null;
                if ($yaActivado && ($diasRestantes === null || $diasRestantes > 1)) {
                    $con->closeDB();
                    return ['success' => false, 'error' => 'Este periodo ya se cerró: ya se activó Agosto-Diciembre.'];
                }
            }
        }

        // Agosto-Diciembre queda bloqueado una vez que Enero-Julio ya se activó (mismo
        // bloqueo en espejo), hasta que a ese Enero-Julio le quede 1 día o menos.
        if ($slot === 'proximo') {
            $actRow = pg_fetch_assoc($con->query("SELECT fecha_fin, activado_manualmente FROM periodos WHERE activo = true LIMIT 1"));
            if ($actRow) {
                $yaActivado = $actRow['activado_manualmente'] === 't' || $actRow['activado_manualmente'] === true;
                $diasRestantes = $actRow['fecha_fin'] ? (int) floor((strtotime($actRow['fecha_fin']) - strtotime(date('Y-m-d'))) / 86400) : null;
                if ($yaActivado && ($diasRestantes === null || $diasRestantes > 1)) {
                    $con->closeDB();
                    return ['success' => false, 'error' => 'Este periodo ya se cerró: ya se activó Enero-Julio.'];
                }
            }
        }

        $existing = pg_fetch_assoc($con->queryParams(
            "SELECT id, $slot AS ya_es_este_slot, fecha_fin FROM periodos WHERE nombre_periodo = \$1 AND anio = \$2 LIMIT 1",
            [$nombre, $anio]
        ));

        if ($existing) {
            $yaEsEsteSlot = $existing['ya_es_este_slot'] === 't' || $existing['ya_es_este_slot'] === true;
            if (!$yaEsEsteSlot && $existing['fecha_fin'] && strtotime($existing['fecha_fin']) < strtotime(date('Y-m-d'))) {
                $con->closeDB();
                return ['success' => false, 'error' => 'Ese periodo ya terminó y no se puede volver a usar. Usa otro año.'];
            }
            $idPeriodo = intval($existing['id']);
            $con->queryParams(
                "UPDATE periodos SET fecha_inicio = \$1, fecha_fin = \$2, updated_at = NOW() WHERE id = \$3",
                [$fecha_inicio, $fecha_fin, $idPeriodo]
            );
        } else {
            $res = $con->queryParams(
                "INSERT INTO periodos (nombre_periodo, anio, activo, proximo, fecha_inicio, fecha_fin)
                 VALUES (\$1, \$2, false, false, \$3, \$4) RETURNING id",
                [$nombre, $anio, $fecha_inicio, $fecha_fin]
            );
            $row = $res ? pg_fetch_assoc($res) : null;
            if (!$row) {
                $err = $con->lastError();
                $con->closeDB();
                return ['success' => false, 'error' => 'Error BD: ' . $err];
            }
            $idPeriodo = intval($row['id']);
        }

        // Libera el slot de quien lo tuviera y lo asigna al periodo elegido.
        $con->query("UPDATE periodos SET $slot = false, updated_at = NOW() WHERE $slot = true");
        $con->queryParams("UPDATE periodos SET $slot = true, updated_at = NOW() WHERE id = \$1", [$idPeriodo]);

        $con->closeDB();
        return ['success' => true];
    }

    public function getHistorialPeriodosAlumno($id_usuario) {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->queryParams(
            "SELECT p.id, p.nombre_periodo, p.anio, p.activo, p.proximo,
                    COALESCE(ap.asistio, false) AS asistio
             FROM periodos p
             LEFT JOIN alumno_periodos ap ON ap.id_periodo = p.id AND ap.id_usuario = \$1
             ORDER BY p.anio DESC, p.id DESC",
            [intval($id_usuario)]
        );
        $data = [];
        while ($row = pg_fetch_assoc($res)) {
            $data[] = $row;
        }
        $con->closeDB();
        return $data;
    }

    public function updateReporteAlumno($id_usuario, $estatus_estudiante) {
        $id = intval($id_usuario);

        $permitidos = ['Activo', 'Semipresencial', 'Estancia', 'Trabaja modalidad remota', 'Permiso'];
        $estatus    = trim($estatus_estudiante);
        if (!in_array($estatus, $permitidos)) {
            return ['success' => false, 'error' => 'Estatus no válido.'];
        }

        $con = new DBconnection();
        $con->openDB();
        $res = $con->queryParams(
            "UPDATE usuarios SET estatus_estudiante = \$2 WHERE id_usuario = \$1",
            [$id, $estatus]
        );
        if ($res === false) {
            $err = $con->lastError();
            $con->closeDB();
            return ['success' => false, 'error' => 'Error BD: ' . $err];
        }
        $con->closeDB();

        return ['success' => true];
    }

    public function updateFechaEntregaLlave($id_asignacion, $fecha_entrega_llave) {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->queryParams(
            "UPDATE asignaciones_espacios SET fecha_entrega_llave = $2 WHERE id_asignacion = $1",
            [
                intval($id_asignacion),
                !empty($fecha_entrega_llave) ? $fecha_entrega_llave : null
            ]
        );
        $ok = ($res !== false && pg_affected_rows($res) >= 0);
        $con->closeDB();
        return ['success' => $ok];
    }

    public function updateFechaAsignacion($id_asignacion, $fecha_inicio) {
        if (empty($fecha_inicio)) {
            return ['success' => false, 'error' => 'La fecha de asignación no puede estar vacía.'];
        }
        $con = new DBconnection();
        $con->openDB();
        $res = $con->queryParams(
            "UPDATE asignaciones_espacios SET fecha_inicio = $2 WHERE id_asignacion = $1",
            [intval($id_asignacion), $fecha_inicio]
        );
        $ok = ($res !== false && pg_affected_rows($res) >= 0);
        $con->closeDB();
        return ['success' => $ok];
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
