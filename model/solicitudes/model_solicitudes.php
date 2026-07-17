<?php
date_default_timezone_set("America/Mexico_City");
require_once '../../model/db_connection.php';

class solicitudes {

    private function getPeriodoActivoInfo($con) {
        // Si hay un periodo próximo, úsalo para renovaciones (el alumno renueva para el siguiente)
        // Si no, usa el activo actual
        $res = $con->query(
            "SELECT id, nombre_periodo, anio, fecha_inicio, fecha_fin, proximo
             FROM periodos
             WHERE activo = true OR proximo = true
             ORDER BY proximo DESC
             LIMIT 1"
        );
        $row = $res ? pg_fetch_assoc($res) : null;
        if (!$row) return null;
        return [
            'id'             => intval($row['id']),
            'nombre_periodo' => $row['nombre_periodo'],
            'anio'           => intval($row['anio']),
            'fecha_inicio'   => $row['fecha_inicio'],
            'fecha_fin'      => $row['fecha_fin'],
            'es_proximo'     => $row['proximo'] === 't',
        ];
    }

    private function calcularFechaLimiteAcademico($fechaIngreso, $nivel) {
        if (!$fechaIngreso) return null;
        $isMaestria = strpos(strtolower($nivel), 'maestr') !== false;
        $month = (int) date('m', strtotime($fechaIngreso));
        $year  = (int) date('Y', strtotime($fechaIngreso));
        if ($isMaestria) {
            // 7 periodos: si empieza Ene-Jul, el 7° termina Jul 31 del año+3
            // si empieza Ago-Dic, el 7° termina Dic 31 del año+3
            return $month <= 7 ? ($year + 3) . '-07-31' : ($year + 3) . '-12-31';
        } else {
            // 10 periodos: si empieza Ene-Jul, el 10° termina Dic 31 del año+4
            // si empieza Ago-Dic, el 10° termina Jul 31 del año+5
            return $month <= 7 ? ($year + 4) . '-12-31' : ($year + 5) . '-07-31';
        }
    }

	public function getNivelAcademicoUsuario($id_usuario) {
		$con = new DBconnection();
		$con->openDB();
		$res = $con->queryParams(
			"SELECT nivel_academico::text AS nivel, fecha_ingreso FROM usuarios WHERE id_usuario = $1 LIMIT 1",
			[intval($id_usuario)]
		);
		$row = $res ? pg_fetch_assoc($res) : null;
        $nivel        = strtolower(trim($row['nivel'] ?? ''));
        $fechaIngreso = $row['fecha_ingreso'] ?? null;
        $maxPeriodos  = (strpos($nivel, 'maestr') !== false) ? 7 : 10;
        $fechaLimite  = $this->calcularFechaLimiteAcademico($fechaIngreso, $nivel);

        $periodo = $this->getPeriodoActivoInfo($con);

        // Fecha de fin del periodo activo actual (no el próximo) — para validar ventana de renovación
        $actRes = $con->query("SELECT fecha_fin FROM periodos WHERE activo = true LIMIT 1");
        $actRow = $actRes ? pg_fetch_assoc($actRes) : null;
        $fechaFinActivo = $actRow ? $actRow['fecha_fin'] : null;

		$con->closeDB();

		return [
            'nivel'              => $nivel,
            'fecha_ingreso'      => $fechaIngreso,
            'fecha_limite'       => $fechaLimite,
            'max_periodos'       => $maxPeriodos,
            'periodo_activo'     => $periodo ? ($periodo['nombre_periodo'] . ' ' . $periodo['anio']) : null,
            'fecha_inicio_periodo' => $periodo ? $periodo['fecha_inicio'] : null,
            'fecha_fin_periodo'    => $periodo ? $periodo['fecha_fin']    : null,
            'fecha_fin_activo'     => $fechaFinActivo,
            'periodo_es_proximo'   => $periodo ? ($periodo['es_proximo'] ?? false) : false,
            '_debug_id_usuario'    => $id_usuario,
        ];
	}


    public function limpiarAsignacionesVencidas() {
        $con = new DBconnection();
        $con->openDB();

        // Paso 1: desactivar periodos vencidos PRIMERO — el último día (fecha_fin) todavía
        // cuenta como válido (es la ventana de renovación), por eso es "<" y no "<=": recién
        // al día siguiente de fecha_fin se considera vencido.
        $con->query(
            "UPDATE periodos SET activo = false, proximo = false, updated_at = NOW()
             WHERE activo = true AND fecha_fin < CURRENT_DATE"
        );

        // Paso 2: obtener asignaciones cuya propia fecha_fin ya pasó (no el mismo día,
        // el día después). Tener un espacio nunca depende de que exista un periodo, así
        // que la falta de periodo NO vence nada por sí sola.
        $res = $con->query(
            "SELECT a.id_asignacion, a.id_espacio, a.id_usuario
             FROM asignaciones_espacios a
             WHERE a.estado_asignacion = 'aprobado'
               AND a.fecha_fin < CURRENT_DATE"
        );
        $espacios  = [];
        $usuarios  = [];
        while ($row = pg_fetch_assoc($res)) {
            $espacios[] = intval($row['id_espacio']);
            $usuarios[] = intval($row['id_usuario']);
        }

        if (!empty($espacios)) {
            // Paso 3: marcar asignaciones como vencidas
            $con->query(
                "UPDATE asignaciones_espacios
                 SET estado_asignacion = 'vencido', updated_at = NOW()
                 WHERE estado_asignacion = 'aprobado'
                   AND fecha_fin < CURRENT_DATE"
            );
            // Paso 4: marcar las solicitudes aprobadas de esos espacios como vencidas
            $con->query(
                "UPDATE solicitudes_espacios
                 SET estado = 'vencido', updated_at = NOW()
                 WHERE estado = 'aprobado'
                   AND id_espacio_solicitado IN (
                       SELECT id_espacio FROM asignaciones_espacios
                       WHERE estado_asignacion = 'vencido'
                         AND updated_at >= NOW() - INTERVAL '5 seconds'
                   )"
            );
            // Paso 5: liberar espacios
            foreach ($espacios as $espId) {
                $con->queryParams(
                    "UPDATE espacios SET estado_actual = 'disponible' WHERE id_espacio = \$1",
                    [$espId]
                );
            }
            // Paso 6: ya no tienen espacio, se les quita el "Sí" del periodo.
            foreach (array_unique($usuarios) as $idUsr) {
                $con->queryParams(
                    "UPDATE alumno_periodos SET asistio = false
                     WHERE id_usuario = \$1
                       AND id_periodo IN (SELECT id FROM periodos WHERE activo = true OR proximo = true)",
                    [$idUsr]
                );
            }
        }

        $con->closeDB();
    }

    public function getAvisosRenovacion($id_usuario) {
        $con = new DBconnection();
        $con->openDB();
        // Crear columna de control si no existe (idempotente)
        $con->query(
            "ALTER TABLE asignaciones_espacios
             ADD COLUMN IF NOT EXISTS notif_prox_enviada BOOLEAN DEFAULT FALSE"
        );
        // Asignaciones que vencen hoy o mañana y aún no se notificaron
        $res = $con->queryParams(
            "SELECT a.id_asignacion, a.fecha_fin,
                    u.correo_institucional, u.nombre_completo,
                    e.nombre_espacio, e.codigo_espacio,
                    ed.nombre_edificio, o.nombre_oficina
             FROM   asignaciones_espacios a
             JOIN   usuarios u  ON u.id_usuario  = a.id_usuario
             JOIN   espacios e  ON e.id_espacio  = a.id_espacio
             LEFT JOIN edificios ed ON ed.id_edificio = e.id_edificio
             LEFT JOIN oficinas  o  ON o.id_oficina   = e.id_oficina
             WHERE  a.id_usuario = \$1
               AND  a.estado_asignacion = 'aprobado'
               AND  a.fecha_fin IN (CURRENT_DATE, CURRENT_DATE + INTERVAL '1 day')
               AND  (a.notif_prox_enviada IS NULL OR a.notif_prox_enviada = false)",
            [intval($id_usuario)]
        );
        $avisos = [];
        while ($row = pg_fetch_assoc($res)) {
            $avisos[] = $row;
            // Marcar como enviada para no repetir
            $con->queryParams(
                "UPDATE asignaciones_espacios SET notif_prox_enviada = true WHERE id_asignacion = \$1",
                [intval($row['id_asignacion'])]
            );
        }
        $con->closeDB();
        return $avisos;
    }

    // Revisa si el periodo activo termina hoy o mañana y notifica a todos los alumnos con espacio asignado.
    // Se ejecuta en cada carga de página como respaldo al cron.
    public function getAvisosRenovacionGlobal() {
        $con = new DBconnection();
        $con->openDB();

        // Columna de control en periodos para no enviar duplicados
        $con->query(
            "ALTER TABLE periodos
             ADD COLUMN IF NOT EXISTS aviso_fin_enviado BOOLEAN DEFAULT FALSE"
        );

        // Buscar periodo activo que termina hoy o mañana y aún no se notificó
        $resPeriodo = $con->query(
            "SELECT id, nombre_periodo, anio, fecha_fin
             FROM   periodos
             WHERE  activo = true
               AND  fecha_fin IN (CURRENT_DATE, CURRENT_DATE + INTERVAL '1 day')
               AND  (aviso_fin_enviado IS NULL OR aviso_fin_enviado = false)
             LIMIT 1"
        );
        $periodo = $resPeriodo ? pg_fetch_assoc($resPeriodo) : null;

        if (!$periodo) {
            $con->closeDB();
            return [];
        }

        // Marcar el periodo como notificado de inmediato para evitar duplicados
        $con->queryParams(
            "UPDATE periodos SET aviso_fin_enviado = true WHERE id = \$1",
            [intval($periodo['id'])]
        );

        // Obtener todos los alumnos con espacio activo
        $res = $con->query(
            "SELECT u.correo_institucional, u.nombre_completo,
                    e.nombre_espacio, e.codigo_espacio,
                    ed.nombre_edificio, o.nombre_oficina
             FROM   asignaciones_espacios a
             JOIN   usuarios u  ON u.id_usuario = a.id_usuario
             JOIN   espacios e  ON e.id_espacio  = a.id_espacio
             LEFT JOIN edificios ed ON ed.id_edificio = e.id_edificio
             LEFT JOIN oficinas  o  ON o.id_oficina   = e.id_oficina
             WHERE  a.estado_asignacion = 'aprobado'
               AND  a.fecha_fin >= CURRENT_DATE"
        );

        $avisos = [];
        while ($row = pg_fetch_assoc($res)) {
            $row['fecha_fin']      = $periodo['fecha_fin'];
            $row['nombre_periodo'] = $periodo['nombre_periodo'] . ' ' . $periodo['anio'];
            $avisos[] = $row;
        }

        $con->closeDB();
        return $avisos;
    }

    private function calcularFechaFinPorNivel($con, $id_usuario) {
        $periodo = $this->getPeriodoActivoInfo($con);
        if ($periodo) {
            return $periodo['fecha_fin'];
        }
        // Sin periodo activo: fallback al límite académico
        $res = $con->queryParams(
            "SELECT nivel_academico::text AS nivel, fecha_ingreso FROM usuarios WHERE id_usuario = $1 LIMIT 1",
            [intval($id_usuario)]
        );
        $row = $res ? pg_fetch_assoc($res) : null;
        if (!$row || !$row['fecha_ingreso']) return null;
        $nivel = strtolower(trim($row['nivel'] ?? ''));
        $years = ($nivel === 'maestria' || $nivel === 'maestría') ? 3 : 5;
        return date('Y-m-d', strtotime($row['fecha_ingreso'] . ' +' . $years . ' years'));
    }

    public function listSolicitudes($id_usuario = 0, $rol = '') {
        $con = new DBconnection();
        $con->openDB();
        $baseSelect = "SELECT s.id_solicitud,
                        s.tipo_solicitud,
                        s.estado,
                        s.fecha_inicio_solicitada,
                        s.fecha_fin_solicitada,
                        CONCAT(TO_CHAR(s.hora_inicio_solicitada,'HH24:MI'),' - ',
                               TO_CHAR(s.hora_fin_solicitada,'HH24:MI'))  AS horario,
                        s.motivo,
                        s.notas_adicionales,
                        s.created_at                                       AS fecha_solicitud,
                        u.nombre_completo                                  AS solicitante,
                        u.correo_institucional,
                        e.nombre_espacio,
                        e.codigo_espacio,
                        ed.nombre_edificio,
                        o.nombre_oficina,
                        r.nombre_completo                                  AS revisado_por_nombre,
                        s.comentarios_admin
                 FROM   solicitudes_espacios s
                 LEFT JOIN usuarios u   ON u.id_usuario  = s.id_usuario
                 LEFT JOIN espacios e   ON e.id_espacio  = s.id_espacio_solicitado
                 LEFT JOIN edificios ed ON ed.id_edificio = e.id_edificio
                 LEFT JOIN oficinas o   ON o.id_oficina  = e.id_oficina
                 LEFT JOIN usuarios r   ON r.id_usuario  = s.revisado_por";

        if ($rol === 'alumno') {
            $res = $con->queryParams(
                $baseSelect . " WHERE s.id_usuario = \$1 ORDER BY s.created_at DESC",
                [intval($id_usuario)]
            );
        } else {
            $res = $con->query($baseSelect . " ORDER BY s.created_at DESC");
        }
        $data = [];
        while ($row = pg_fetch_assoc($res)) {
            $data[] = $row;
        }
        $con->closeDB();
        return $data;
    }

    public function saveSolicitud($id_usuario, $id_espacio, $id_asignacion_origen,
                                   $tipo, $fecha_inicio, $fecha_fin,
                                   $hora_inicio, $hora_fin, $motivo, $notas) {
        $con = new DBconnection();
        $con->openDB();

        // Una solicitud de espacio nuevo no depende de que haya un periodo registrado.
        // La renovación sí: solo se puede mandar cuando falten 2 días o menos para que
        // termine el periodo activo (o si ese periodo ya terminó por completo).
        if ($tipo === 'renovacion') {
            $actRes = $con->query("SELECT fecha_fin FROM periodos WHERE activo = true LIMIT 1");
            $actRow = $actRes ? pg_fetch_assoc($actRes) : null;
            if ($actRow && $actRow['fecha_fin']) {
                $diasRestantes = (int) floor((strtotime($actRow['fecha_fin']) - strtotime(date('Y-m-d'))) / 86400);
                if ($diasRestantes > 2) {
                    $con->closeDB();
                    $fechaFinFmt = date('d/m/Y', strtotime($actRow['fecha_fin']));
                    return ['success' => false, 'message' => 'La renovación solo está disponible cuando falten 2 días o menos para que termine el periodo. El periodo actual termina el ' . $fechaFinFmt . '.'];
                }
            }
        }

        // Validar límite académico por periodos (Maestría=6, Doctorado=10)
        if (in_array($tipo, ['nueva_asignacion', 'renovacion'])) {
            $userRes = $con->queryParams(
                "SELECT nivel_academico::text AS nivel, fecha_ingreso FROM usuarios WHERE id_usuario = \$1 LIMIT 1",
                [intval($id_usuario)]
            );
            $userRow = $userRes ? pg_fetch_assoc($userRes) : null;
            if ($userRow && $userRow['fecha_ingreso']) {
                $nivel       = strtolower(trim($userRow['nivel'] ?? ''));
                $maxPeriodos = (strpos($nivel, 'maestr') !== false) ? 7 : 10;
                $fechaLimite = $this->calcularFechaLimiteAcademico($userRow['fecha_ingreso'], $nivel);
                $nivelLabel  = $maxPeriodos === 7 ? 'Maestría (7 periodos)' : 'Doctorado (10 periodos)';
                if ($fechaLimite && $fechaLimite < date('Y-m-d')) {
                    $con->closeDB();
                    return ['success' => false, 'message' => "Tu límite académico de $nivelLabel venció el $fechaLimite. Ya no puedes solicitar ni renovar espacios."];
                }
            }
        }


        // Bloquear nueva solicitud si el alumno ya tiene espacio asignado activo
        if ($tipo === 'nueva_asignacion') {
            $dupAsig = $con->queryParams(
                "SELECT a.id_asignacion FROM asignaciones_espacios a
                 INNER JOIN espacios e ON a.id_espacio = e.id_espacio
                 WHERE a.id_usuario = $1 AND a.estado_asignacion = 'aprobado'
                   AND a.fecha_fin >= CURRENT_DATE AND e.activo = true
                 LIMIT 1",
                [intval($id_usuario)]
            );
            if ($dupAsig && pg_fetch_assoc($dupAsig)) {
                $con->closeDB();
                return ['success' => false, 'message' => 'Ya tienes un espacio asignado activo. No puedes solicitar otro.'];
            }

            // Bloquear si ya existe una solicitud pendiente para el mismo espacio del mismo usuario
            $dupSol = $con->queryParams(
                "SELECT id_solicitud FROM solicitudes_espacios
                 WHERE id_usuario = $1
                   AND id_espacio_solicitado = $2
                   AND tipo_solicitud = 'nueva_asignacion'
                   AND estado IN ('pendiente', 'en_revision')
                 LIMIT 1",
                [intval($id_usuario), intval($id_espacio)]
            );
            if ($dupSol && pg_fetch_assoc($dupSol)) {
                $con->closeDB();
                return ['success' => false, 'message' => 'Ya tienes una solicitud pendiente para ese espacio. Espera a que sea aprobada o rechazada.'];
            }
        }

        // Bloquear renovación duplicada para la misma asignación
        if ($tipo === 'renovacion' && $id_asignacion_origen) {
            $dupRenov = $con->queryParams(
                "SELECT id_solicitud FROM solicitudes_espacios
                 WHERE id_usuario = \$1
                   AND id_asignacion_origen = \$2
                   AND tipo_solicitud = 'renovacion'
                   AND estado IN ('pendiente', 'en_revision')
                 LIMIT 1",
                [intval($id_usuario), intval($id_asignacion_origen)]
            );
            if ($dupRenov && pg_fetch_assoc($dupRenov)) {
                $con->closeDB();
                return ['success' => false, 'message' => 'Ya tienes una solicitud de renovación pendiente para ese espacio. Espera a que sea procesada.'];
            }
        }

        // Bloquear cancelación duplicada para la misma asignación
        if ($tipo === 'cancelacion' && $id_asignacion_origen) {
            $dupCan = $con->queryParams(
                "SELECT id_solicitud FROM solicitudes_espacios
                 WHERE id_usuario = \$1
                   AND id_asignacion_origen = \$2
                   AND tipo_solicitud = 'cancelacion'
                   AND estado IN ('pendiente', 'en_revision')
                 LIMIT 1",
                [intval($id_usuario), intval($id_asignacion_origen)]
            );
            if ($dupCan && pg_fetch_assoc($dupCan)) {
                $con->closeDB();
                return ['success' => false, 'message' => 'Ya tienes una solicitud de cancelación pendiente para ese espacio. Espera a que sea procesada.'];
            }
        }

		if ($tipo === 'nueva_asignacion' || $tipo === 'renovacion') {
			$fecha_fin = $this->calcularFechaFinPorNivel($con, $id_usuario);
		}
        $res = $con->queryParams(
            "INSERT INTO solicitudes_espacios
                (id_usuario, id_espacio_solicitado, id_asignacion_origen,
                 tipo_solicitud, fecha_inicio_solicitada, fecha_fin_solicitada,
                 hora_inicio_solicitada, hora_fin_solicitada,
                 motivo, notas_adicionales, terminos_aceptados)
             VALUES ($1,$2,$3,$4,$5,$6,$7,$8,$9,$10,true)
             RETURNING id_solicitud",
            [
                intval($id_usuario),
                $id_espacio    ? intval($id_espacio)         : null,
                $id_asignacion_origen ? intval($id_asignacion_origen) : null,
                $tipo,
                $fecha_inicio ?: null,
                $fecha_fin    ?: null,
                $hora_inicio  ?: null,
                $hora_fin     ?: null,
                mb_strtoupper(trim($motivo ?? ''), 'UTF-8'),
                trim($notas   ?? '')
            ]
        );
        if ($res) {
            $row = pg_fetch_assoc($res);

            // Obtener datos para el correo (se envía en el controlador, después de responder al browser)
            $infoRes = $con->queryParams(
                "SELECT u.correo_institucional, u.nombre_completo,
                        e.nombre_espacio, e.codigo_espacio,
                        ed.nombre_edificio, o.nombre_oficina
                 FROM   usuarios u
                 LEFT JOIN espacios e   ON e.id_espacio   = $2
                 LEFT JOIN edificios ed ON ed.id_edificio = e.id_edificio
                 LEFT JOIN oficinas o   ON o.id_oficina   = e.id_oficina
                 WHERE  u.id_usuario = $1",
                [intval($id_usuario), $id_espacio ? intval($id_espacio) : 0]
            );
            $info = pg_fetch_assoc($infoRes) ?: [];

            $con->closeDB();
            return [
                'success'    => true,
                'id'         => $row['id_solicitud'],
                'email_data' => [
                    'correo'    => $info['correo_institucional'] ?? '',
                    'nombre'    => $info['nombre_completo']      ?? '',
                    'espacio'   => $info['nombre_espacio']       ?? '',
                    'codigo'    => $info['codigo_espacio']       ?? '',
                    'edificio'  => $info['nombre_edificio']      ?? '',
                    'oficina'   => $info['nombre_oficina']       ?? '',
                    'tipo'      => $tipo,
                ],
            ];
        }
        $con->closeDB();
        return ['success' => false];
    }

    public function perteneceAlUsuario($id_solicitud, $id_usuario, $estado_requerido) {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->queryParams(
            "SELECT 1 FROM solicitudes_espacios
             WHERE id_solicitud = \$1 AND id_usuario = \$2 AND estado = \$3",
            [intval($id_solicitud), intval($id_usuario), $estado_requerido]
        );
        $ok = ($res && pg_num_rows($res) > 0);
        $con->closeDB();
        return $ok;
    }

    public function updateEstado($id, $estado, $revisado_por, $comentarios) {
        $con = new DBconnection();
        $con->openDB();

        // Obtener datos de la solicitud antes de actualizar (incluyendo estado actual)
        $solRes = $con->queryParams(
            "SELECT tipo_solicitud, id_espacio_solicitado, id_asignacion_origen,
                    fecha_inicio_solicitada, fecha_fin_solicitada,
                    hora_inicio_solicitada, hora_fin_solicitada, id_usuario, estado
             FROM   solicitudes_espacios WHERE id_solicitud = $1",
            [intval($id)]
        );
        $sol = pg_fetch_assoc($solRes);
        $estadoAnterior = $sol['estado'] ?? '';
        $tipoSolicitud  = $sol['tipo_solicitud'] ?? '';

        // Aprobar una cancelación significa procesarla: el estado final de la solicitud es 'cancelado'
        $estadoFinal = $estado;
        if ($estado === 'aprobado' && $tipoSolicitud === 'cancelacion') {
            $estadoFinal = 'cancelado';
        }

        // Actualizar estado de la solicitud
        $res = $con->queryParams(
            "UPDATE solicitudes_espacios
             SET estado           = $2,
                 revisado_por     = $3,
                 comentarios_admin= $4,
                 fecha_revision   = NOW()
             WHERE id_solicitud   = $1",
            [intval($id), $estadoFinal, intval($revisado_por), trim($comentarios ?? '')]
        );
        $ok = (pg_affected_rows($res) > 0);

        if ($ok && $sol) {
            $tipo      = $sol['tipo_solicitud'];
            $idEspacio = intval($sol['id_espacio_solicitado']);
            $idAsig    = intval($sol['id_asignacion_origen']);
            $idUsuario = intval($sol['id_usuario']);

            if ($estado === 'aprobado') {
                if ($tipo === 'nueva_asignacion' && $idEspacio) {
                    // Crear asignación y marcar espacio como ocupado
                    $con->queryParams(
                        "INSERT INTO asignaciones_espacios
                            (id_usuario, id_espacio, id_aprobado_por,
                             fecha_inicio, fecha_fin,
                             hora_inicio, hora_fin, terminos_aceptados)
                         VALUES ($1,$2,$3,$4,$5,$6,$7,true)",
                        [
                            $idUsuario, $idEspacio, intval($revisado_por),
                            $sol['fecha_inicio_solicitada'],
                            $sol['fecha_fin_solicitada'],
                            $sol['hora_inicio_solicitada'] ?: null,
                            $sol['hora_fin_solicitada']    ?: null
                        ]
                    );
                    $con->queryParams(
                        "UPDATE espacios SET estado_actual = 'ocupado' WHERE id_espacio = $1",
                        [$idEspacio]
                    );

                    // Si el periodo activo ya está corriendo, este alumno también queda
                    // en "Sí" ahí mismo — no tiene sentido esperar a que el admin vuelva
                    // a darle "Activar periodo" (esa fue una acción puntual del pasado).
                    // Un espacio nuevo siempre es del periodo ACTIVO, nunca del próximo.
                    $perActivo = pg_fetch_assoc($con->query("SELECT id FROM periodos WHERE activo = true LIMIT 1"));
                    if ($perActivo) {
                        $con->queryParams(
                            "UPDATE alumno_periodos SET asistio = false
                             WHERE id_usuario = \$1 AND id_periodo <> \$2
                               AND id_periodo IN (SELECT id FROM periodos WHERE activo = true OR proximo = true)",
                            [$idUsuario, $perActivo['id']]
                        );
                        $con->queryParams(
                            "INSERT INTO alumno_periodos (id_usuario, id_periodo, asistio)
                             VALUES (\$1, \$2, true)
                             ON CONFLICT (id_usuario, id_periodo) DO UPDATE SET asistio = true",
                            [$idUsuario, $perActivo['id']]
                        );
                    }

                    // Cancelar las demás solicitudes pendientes del mismo alumno
                    $con->queryParams(
                        "UPDATE solicitudes_espacios
                         SET estado            = 'cancelado',
                             comentarios_admin  = 'Cancelada automáticamente: se aprobó otra solicitud del alumno.',
                             fecha_revision     = NOW()
                         WHERE id_usuario      = $1
                           AND id_solicitud   != $2
                           AND tipo_solicitud  = 'nueva_asignacion'
                           AND estado         IN ('pendiente', 'en_revision')",
                        [$idUsuario, intval($id)]
                    );
                    // Cancelar solicitudes pendientes de OTROS alumnos para el mismo espacio
                    $con->queryParams(
                        "UPDATE solicitudes_espacios
                         SET estado            = 'cancelado',
                             comentarios_admin  = 'Cancelada automáticamente: el espacio fue asignado a otro alumno.',
                             fecha_revision     = NOW()
                         WHERE id_espacio_solicitado = $1
                           AND id_solicitud         != $2
                           AND tipo_solicitud        = 'nueva_asignacion'
                           AND estado               IN ('pendiente', 'en_revision')",
                        [$idEspacio, intval($id)]
                    );
                } elseif ($tipo === 'renovacion' && $idAsig) {
                    // Extender fecha_fin y resetear flag de notificación para el nuevo periodo
                    $con->queryParams(
                        "UPDATE asignaciones_espacios
                         SET fecha_fin = \$2, estado_asignacion = 'aprobado',
                             notif_prox_enviada = false, updated_at = NOW()
                         WHERE id_asignacion = \$1",
                        [$idAsig, $sol['fecha_fin_solicitada']]
                    );
                    // Si la asignación estaba vencida, reactivar el espacio
                    $espRenovRes = $con->queryParams(
                        "SELECT id_espacio FROM asignaciones_espacios WHERE id_asignacion = \$1",
                        [$idAsig]
                    );
                    $espRenovRow = pg_fetch_assoc($espRenovRes);
                    if ($espRenovRow) {
                        $con->queryParams(
                            "UPDATE espacios SET estado_actual = 'ocupado' WHERE id_espacio = \$1",
                            [intval($espRenovRow['id_espacio'])]
                        );
                        // Marcar la solicitud original de nueva_asignacion como vencida
                        $con->queryParams(
                            "UPDATE solicitudes_espacios
                             SET estado = 'vencido', updated_at = NOW(),
                                 comentarios_admin = 'Reemplazada por renovación aprobada.'
                             WHERE id_usuario = \$1
                               AND id_espacio_solicitado = \$2
                               AND tipo_solicitud = 'nueva_asignacion'
                               AND estado = 'aprobado'",
                            [$idUsuario, intval($espRenovRow['id_espacio'])]
                        );
                        // Cancelar renovaciones anteriores aprobadas del mismo usuario y espacio
                        $con->queryParams(
                            "UPDATE solicitudes_espacios
                             SET estado = 'cancelado', updated_at = NOW(),
                                 comentarios_admin = 'Cancelada automáticamente: reemplazada por una nueva renovación aprobada.'
                             WHERE id_usuario = \$1
                               AND id_espacio_solicitado = \$2
                               AND tipo_solicitud = 'renovacion'
                               AND estado = 'aprobado'
                               AND id_solicitud != \$3",
                            [$idUsuario, intval($espRenovRow['id_espacio']), intval($id)]
                        );
                    }
                } elseif ($tipo === 'cancelacion' && $idAsig) {
                    // Cancelar la asignación y liberar el espacio
                    $con->queryParams(
                        "UPDATE asignaciones_espacios
                         SET estado_asignacion = 'cancelado', updated_at = NOW()
                         WHERE id_asignacion = $1",
                        [$idAsig]
                    );
                    // Obtener el espacio de la asignación para liberarlo
                    $espRes = $con->queryParams(
                        "SELECT id_espacio FROM asignaciones_espacios WHERE id_asignacion = $1",
                        [$idAsig]
                    );
                    $espRow = pg_fetch_assoc($espRes);
                    if ($espRow) {
                        $con->queryParams(
                            "UPDATE espacios SET estado_actual = 'disponible' WHERE id_espacio = $1",
                            [intval($espRow['id_espacio'])]
                        );
                        // Cancelar la solicitud original de nueva_asignacion aprobada
                        $con->queryParams(
                            "UPDATE solicitudes_espacios
                             SET estado = 'cancelado', updated_at = NOW(),
                                 comentarios_admin = 'Cancelada por solicitud de cancelación aprobada.'
                             WHERE id_usuario             = \$1
                               AND id_espacio_solicitado  = \$2
                               AND tipo_solicitud          = 'nueva_asignacion'
                               AND estado                  = 'aprobado'",
                            [$idUsuario, intval($espRow['id_espacio'])]
                        );
                        // Cancelar todas las renovaciones pendientes o aprobadas del mismo espacio
                        $con->queryParams(
                            "UPDATE solicitudes_espacios
                             SET estado = 'cancelado', updated_at = NOW(),
                                 comentarios_admin = 'Cancelada automáticamente: el espacio fue cancelado.'
                             WHERE id_usuario            = \$1
                               AND id_espacio_solicitado = \$2
                               AND tipo_solicitud        = 'renovacion'
                               AND estado               IN ('pendiente', 'en_revision', 'aprobado')",
                            [$idUsuario, intval($espRow['id_espacio'])]
                        );
                        // Ya no tiene espacio: se le quita el "Sí" del periodo.
                        $con->queryParams(
                            "UPDATE alumno_periodos SET asistio = false
                             WHERE id_usuario = $1
                               AND id_periodo IN (SELECT id FROM periodos WHERE activo = true OR proximo = true)",
                            [$idUsuario]
                        );
                    }
                }
            } elseif ($estado === 'rechazado' || $estado === 'cancelado') {
                if ($estadoAnterior === 'aprobado' && $tipo === 'nueva_asignacion' && $idEspacio) {
                    // La solicitud ya había sido aprobada: cancelar la asignación generada y liberar espacio
                    $con->queryParams(
                        "UPDATE asignaciones_espacios
                         SET estado_asignacion = 'cancelado', updated_at = NOW()
                         WHERE id_usuario = $1 AND id_espacio = $2 AND estado_asignacion = 'aprobado'",
                        [$idUsuario, $idEspacio]
                    );
                    $con->queryParams(
                        "UPDATE espacios SET estado_actual = 'disponible' WHERE id_espacio = $1",
                        [$idEspacio]
                    );
                    // Ya no tiene espacio: se le quita el "Sí" del periodo.
                    $con->queryParams(
                        "UPDATE alumno_periodos SET asistio = false
                         WHERE id_usuario = $1
                           AND id_periodo IN (SELECT id FROM periodos WHERE activo = true OR proximo = true)",
                        [$idUsuario]
                    );
                }
                // cancelacion rechazada/cancelada: el espacio sigue ocupado, no cambia
            }
        }

        // Notificar al alumno por correo si la solicitud fue aprobada o rechazada
        if ($ok && $sol && in_array($estado, ['aprobado', 'rechazado'], true)) {
            $notifRes = $con->queryParams(
                "SELECT u.correo_institucional, u.nombre_completo,
                        e.nombre_espacio, e.codigo_espacio
                 FROM   usuarios u
                 LEFT JOIN espacios e ON e.id_espacio = $2
                 WHERE  u.id_usuario = $1",
                [intval($sol['id_usuario']), intval($sol['id_espacio_solicitado'])]
            );
            $notifRow = pg_fetch_assoc($notifRes);
            if ($notifRow) {
                require_once __DIR__ . '/../../services/auth_mailer.php';
                $nombre  = htmlspecialchars($notifRow['nombre_completo'], ENT_QUOTES, 'UTF-8');
                $espacio = $notifRow['nombre_espacio']
                    ? htmlspecialchars($notifRow['nombre_espacio'] . ' (' . $notifRow['codigo_espacio'] . ')', ENT_QUOTES, 'UTF-8')
                    : '—';
                if ($estado === 'aprobado') {
                    $subject = 'Solicitud aprobada - Sistema INAOE';
                    $html = "<p>Hola $nombre,</p>"
                          . "<p>Tu solicitud de espacio ha sido <strong>aprobada</strong>.</p>"
                          . "<table style='border-collapse:collapse'>"
                          . "<tr><td style='padding:4px 12px 4px 0'><strong>Espacio:</strong></td><td>$espacio</td></tr>"
                          . "<tr><td style='padding:4px 12px 4px 0'><strong>Fecha inicio:</strong></td><td>" . htmlspecialchars($sol['fecha_inicio_solicitada'] ?? '', ENT_QUOTES, 'UTF-8') . "</td></tr>"
                          . "<tr><td style='padding:4px 12px 4px 0'><strong>Fecha fin:</strong></td><td>" . htmlspecialchars($sol['fecha_fin_solicitada'] ?? '', ENT_QUOTES, 'UTF-8') . "</td></tr>"
                          . "</table>"
                          . ($comentarios ? "<p><strong>Comentarios:</strong> " . htmlspecialchars($comentarios, ENT_QUOTES, 'UTF-8') . "</p>" : '')
                          . "<p>Puedes iniciar sesión para consultar los detalles de tu asignación.</p>";
                } else {
                    $subject = 'Solicitud rechazada - Sistema INAOE';
                    $html = "<p>Hola $nombre,</p>"
                          . "<p>Lamentamos informarte que tu solicitud de espacio ha sido <strong>rechazada</strong>.</p>"
                          . ($espacio !== '—' ? "<p><strong>Espacio solicitado:</strong> $espacio</p>" : '')
                          . ($comentarios ? "<p><strong>Motivo:</strong> " . htmlspecialchars($comentarios, ENT_QUOTES, 'UTF-8') . "</p>" : '')
                          . "<p>Si tienes dudas, comunícate con la administración.</p>";
                }
                auth_send_email($notifRow['correo_institucional'], $subject, $html);
            }
        }

        $con->closeDB();
        return ['success' => $ok];
    }

    public function listEspaciosDisponibles() {
        $con = new DBconnection();
        $con->openDB();
        $res = $con->query(
                        "SELECT e.id_espacio, e.id_edificio, e.id_oficina,
                                        e.codigo_espacio, UPPER(e.nombre_espacio) AS nombre_espacio,
                                        ed.nombre_edificio, o.nombre_oficina
             FROM   espacios e
             JOIN   edificios ed ON ed.id_edificio = e.id_edificio
                         LEFT JOIN oficinas o ON o.id_oficina = e.id_oficina
             WHERE  e.activo = true
               AND  e.estado_actual = 'disponible'
             ORDER BY ed.nombre_edificio, e.codigo_espacio"
        );
        $data = [];
        while ($row = pg_fetch_assoc($res)) {
            $data[] = $row;
        }
        $con->closeDB();
        return $data;
    }

    public function listAsignacionesActivas($id_usuario) {
        $con = new DBconnection();
        $con->openDB();
        // DISTINCT ON id_espacio: solo la asignación más reciente por espacio
        $res = $con->queryParams(
            "SELECT DISTINCT ON (a.id_espacio)
                    a.id_asignacion, a.estado_asignacion, e.id_espacio,
                    e.nombre_espacio, ed.nombre_edificio, o.nombre_oficina
             FROM   asignaciones_espacios a
             JOIN   espacios e   ON e.id_espacio   = a.id_espacio
             LEFT JOIN edificios ed ON ed.id_edificio = e.id_edificio
             LEFT JOIN oficinas o   ON o.id_oficina   = e.id_oficina
             WHERE  a.id_usuario = $1
               AND  a.estado_asignacion IN ('aprobado', 'vencido')
             ORDER BY a.id_espacio, a.id_asignacion DESC",
            [intval($id_usuario)]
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
