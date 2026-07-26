<?php
date_default_timezone_set("America/Mexico_City");

class reporte_alumnos extends \Model {

    public function listReporteAlumnos() {
        $this->query("ALTER TABLE periodos ADD COLUMN IF NOT EXISTS habilitado BOOLEAN DEFAULT FALSE");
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
        $data = [];
        while ($row = pg_fetch_assoc($res)) {
            $data[] = $row;
        }
        return $data;
    }

    public function setAsistioPeriodo($id_usuario, $id_periodo, $asistio) {
        $id    = intval($id_usuario);
        $idPer = intval($id_periodo);
        if ($idPer <= 0) {
            return ['success' => false, 'error' => 'Periodo no válido.'];
        }

        // Un alumno no puede quedar marcado "Sí" en el periodo activo y en el próximo a la vez.
        if ($asistio) {
            $rowPer = pg_fetch_assoc($this->queryParams(
                "SELECT activo, proximo FROM periodos WHERE id = \$1", [$idPer]
            ));
            $esActivo  = $rowPer && ($rowPer['activo']  === 't' || $rowPer['activo']  === true);
            $esProximo = $rowPer && ($rowPer['proximo'] === 't' || $rowPer['proximo'] === true);
            if ($esActivo || $esProximo) {
                $otroCampo = $esActivo ? 'proximo' : 'activo';
                $this->queryParams(
                    "UPDATE alumno_periodos SET asistio = false
                     WHERE id_usuario = \$1
                       AND id_periodo IN (SELECT id FROM periodos WHERE $otroCampo = true)",
                    [$id]
                );
            }
        }

        $asistioSql = $asistio ? 'TRUE' : 'FALSE';
        $res = $this->queryParams(
            "INSERT INTO alumno_periodos (id_usuario, id_periodo, asistio)
             VALUES (\$1, \$2, $asistioSql)
             ON CONFLICT (id_usuario, id_periodo) DO UPDATE SET asistio = EXCLUDED.asistio",
            [$id, $idPer]
        );
        if ($res === false) {
            $err = $this->lastError();
            return ['success' => false, 'error' => 'Error BD: ' . $err];
        }
        return ['success' => true];
    }

    public function getPeriodoActivo() {
        $res = $this->query("SELECT id, nombre_periodo, anio, activo FROM periodos WHERE activo = true LIMIT 1");
        $row = $res ? pg_fetch_assoc($res) : null;
        return $row ?: ['id' => null, 'nombre_periodo' => '', 'anio' => date('Y'), 'activo' => true];
    }

    // Sobreescribe el año de la columna "Enero-Julio" (slot=activo) o "Agosto-Diciembre"
    // (slot=proximo). El nombre queda fijo por columna; solo el año se captura a mano.
    // Un periodo que ya terminó (fecha_fin en el pasado) no se puede volver a usar.
    // Capturar el año NO habilita el periodo para registro/renovación — eso lo hace el
    // admin aparte con el botón Activar periodo (ver setPeriodoHabilitado).
    public function setPeriodoSlot($slot, $anio) {
        $this->query("ALTER TABLE periodos ADD COLUMN IF NOT EXISTS habilitado BOOLEAN DEFAULT FALSE");
        $slot   = $slot === 'proximo' ? 'proximo' : 'activo';
        $nombre = $slot === 'proximo' ? 'Agosto-Diciembre' : 'Enero-Julio';
        $anio   = intval($anio);

        if ($anio < 2020 || $anio > 2099) {
            return ['success' => false, 'error' => 'Año no válido.'];
        }

        $fecha_inicio = $nombre === 'Enero-Julio' ? "$anio-01-01" : "$anio-08-01";
        $fecha_fin    = $nombre === 'Enero-Julio' ? "$anio-07-31" : "$anio-12-31";

        $existing = pg_fetch_assoc($this->queryParams(
            "SELECT id, $slot AS ya_es_este_slot, fecha_fin FROM periodos WHERE nombre_periodo = \$1 AND anio = \$2 LIMIT 1",
            [$nombre, $anio]
        ));

        if ($existing) {
            $yaEsEsteSlot = $existing['ya_es_este_slot'] === 't' || $existing['ya_es_este_slot'] === true;
            if (!$yaEsEsteSlot && $existing['fecha_fin'] && strtotime($existing['fecha_fin']) < strtotime(date('Y-m-d'))) {
                return ['success' => false, 'error' => 'Ese periodo ya terminó y no se puede volver a usar. Usa otro año.'];
            }
            $idPeriodo = intval($existing['id']);
            $this->queryParams(
                "UPDATE periodos SET fecha_inicio = \$1, fecha_fin = \$2, updated_at = NOW() WHERE id = \$3",
                [$fecha_inicio, $fecha_fin, $idPeriodo]
            );
        } else {
            $res = $this->queryParams(
                "INSERT INTO periodos (nombre_periodo, anio, activo, proximo, fecha_inicio, fecha_fin)
                 VALUES (\$1, \$2, false, false, \$3, \$4) RETURNING id",
                [$nombre, $anio, $fecha_inicio, $fecha_fin]
            );
            $row = $res ? pg_fetch_assoc($res) : null;
            if (!$row) {
                $err = $this->lastError();
                return ['success' => false, 'error' => 'Error BD: ' . $err];
            }
            $idPeriodo = intval($row['id']);
        }

        // Libera el slot de quien lo tuviera y lo asigna al periodo elegido.
        $this->query("UPDATE periodos SET $slot = false, updated_at = NOW() WHERE $slot = true");
        $this->queryParams("UPDATE periodos SET $slot = true, updated_at = NOW() WHERE id = \$1", [$idPeriodo]);

        return ['success' => true];
    }

    // Activa o desactiva para registro/renovación el periodo que ocupa esa columna
    // (Enero-Julio o Agosto-Diciembre). Este es el único interruptor que decide si el
    // periodo aparece como opción al solicitar/renovar espacio — ya no depende de fechas.
    // Solo un periodo puede estar activo a la vez: al activar uno, se desactiva el otro.
    public function setPeriodoHabilitado($slot, $habilitado) {
        $this->query("ALTER TABLE periodos ADD COLUMN IF NOT EXISTS habilitado BOOLEAN DEFAULT FALSE");
        $slot       = $slot === 'proximo' ? 'proximo' : 'activo';
        $otroSlot   = $slot === 'proximo' ? 'activo' : 'proximo';
        $habBool    = $habilitado ? 'TRUE' : 'FALSE';

        $res = $this->query(
            "UPDATE periodos SET habilitado = $habBool, updated_at = NOW() WHERE $slot = true RETURNING id"
        );
        $row = $res ? pg_fetch_assoc($res) : null;
        if (!$row) {
            return ['success' => false, 'error' => 'No hay un periodo configurado en esa columna. Captura el año primero.'];
        }

        if ($habilitado) {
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

    public function getHistorialPeriodosAlumno($id_usuario) {
        $res = $this->queryParams(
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
        return $data;
    }

    public function updateReporteAlumno($id_usuario, $estatus_estudiante) {
        $id = intval($id_usuario);

        $permitidos = ['Activo', 'Semipresencial', 'Estancia', 'Trabaja modalidad remota', 'Permiso', 'Baja', 'Graduado'];
        $estatus    = trim($estatus_estudiante);
        if (!in_array($estatus, $permitidos)) {
            return ['success' => false, 'error' => 'Estatus no válido.'];
        }

        $res = $this->queryParams(
            "UPDATE usuarios SET estatus_estudiante = \$2 WHERE id_usuario = \$1",
            [$id, $estatus]
        );
        if ($res === false) {
            $err = $this->lastError();
            return ['success' => false, 'error' => 'Error BD: ' . $err];
        }

        return ['success' => true];
    }

    public function updateFechaEntregaLlave($id_asignacion, $fecha_entrega_llave) {
        $res = $this->queryParams(
            "UPDATE asignaciones_espacios SET fecha_entrega_llave = $2 WHERE id_asignacion = $1",
            [
                intval($id_asignacion),
                !empty($fecha_entrega_llave) ? $fecha_entrega_llave : null
            ]
        );
        $ok = ($res !== false && pg_affected_rows($res) >= 0);
        return ['success' => $ok];
    }

    public function updateFechaAsignacion($id_asignacion, $fecha_inicio) {
        if (empty($fecha_inicio)) {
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
