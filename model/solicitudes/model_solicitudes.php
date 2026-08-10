<?php
date_default_timezone_set("America/Mexico_City"); // fija la zona horaria de PHP para que coincida con la de la BD

// Modelo de acceso a datos del módulo "solicitudes": flujo alumno-pide / admin-aprueba para nueva
// asignación, renovación y cancelación de un espacio. Aquí vive toda la lógica de negocio de qué
// pasa con asignaciones, espacios y periodos cuando una solicitud se aprueba, rechaza o cancela.
class solicitudes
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

    // Cuenta cuántas solicitudes están en estado 'pendiente' (para el badge de notificaciones del admin).
    public function countPendientes() {
        $res = $this->query("SELECT COUNT(*) AS n FROM solicitudes_espacios WHERE estado = 'pendiente'");
        $row = $res ? pg_fetch_assoc($res) : false;
        return $row ? intval($row['n']) : 0;
    }

    // Trae el periodo que debe usarse para nuevas solicitudes/renovaciones: prioriza el "próximo" si
    // existe (el alumno renueva pensando en el siguiente periodo), si no cae al "activo".
    private function getPeriodoActivoInfo() {
        // Si hay un periodo próximo, úsalo para renovaciones (el alumno renueva para el siguiente)
        // Si no, usa el activo actual
        $res = $this->query(
            "SELECT id, nombre_periodo, anio, fecha_inicio, fecha_fin, proximo
             FROM periodos
             WHERE activo = true OR proximo = true
             ORDER BY proximo DESC
             LIMIT 1"
        );
        $row = $res ? pg_fetch_assoc($res) : null;
        if (!$row) return null; // no hay ningún periodo configurado
        return [
            'id'             => intval($row['id']),
            'nombre_periodo' => $row['nombre_periodo'],
            'anio'           => intval($row['anio']),
            'fecha_inicio'   => $row['fecha_inicio'],
            'fecha_fin'      => $row['fecha_fin'],
            'es_proximo'     => $row['proximo'] === 't', // normaliza el boolean de Postgres
        ];
    }

    // Calcula la fecha límite académica de un alumno según su nivel y en qué mitad del año ingresó:
    // especialidad = 2 periodos, maestría = 7 periodos, doctorado (default) = 10 periodos.
    private function calcularFechaLimiteAcademico($fechaIngreso, $nivel) {
        if (!$fechaIngreso) return null; // sin fecha de ingreso no se puede calcular
        $nivelLower      = strtolower($nivel);
        $isEspecialidad  = strpos($nivelLower, 'especialidad') !== false;
        $isMaestria      = strpos($nivelLower, 'maestr') !== false; // cubre "maestria" y "maestría"
        $month = (int) date('m', strtotime($fechaIngreso)); // mes de ingreso
        $year  = (int) date('Y', strtotime($fechaIngreso)); // año de ingreso
        if ($isEspecialidad) {
            // 2 periodos (1 año): si empieza Ene-Jul, el 2° termina Dic 31 del mismo año
            // si empieza Ago-Dic, el 2° termina Jul 31 del año+1
            return $month <= 7 ? $year . '-12-31' : ($year + 1) . '-07-31';
        } elseif ($isMaestria) {
            // 7 periodos: si empieza Ene-Jul, el 7° termina Jul 31 del año+3
            // si empieza Ago-Dic, el 7° termina Dic 31 del año+3
            return $month <= 7 ? ($year + 3) . '-07-31' : ($year + 3) . '-12-31';
        } else {
            // 10 periodos: si empieza Ene-Jul, el 10° termina Dic 31 del año+4
            // si empieza Ago-Dic, el 10° termina Jul 31 del año+5
            return $month <= 7 ? ($year + 4) . '-12-31' : ($year + 5) . '-07-31';
        }
    }

	// Trae toda la info académica de un usuario necesaria para el flujo de solicitudes: nivel, fecha
	// límite, periodo vigente y sus fechas — usado para pintar el formulario de solicitud del alumno.
	public function getNivelAcademicoUsuario($id_usuario) {
		$res = $this->queryParams(
			"SELECT nivel_academico::text AS nivel, fecha_ingreso FROM usuarios WHERE id_usuario = $1 LIMIT 1",
			[intval($id_usuario)]
		);
		$row = $res ? pg_fetch_assoc($res) : null;
        $nivel        = strtolower(trim($row['nivel'] ?? ''));
        $fechaIngreso = $row['fecha_ingreso'] ?? null;
        $maxPeriodos  = strpos($nivel, 'especialidad') !== false ? 2 : ((strpos($nivel, 'maestr') !== false) ? 7 : 10); // tope de periodos según nivel
        $fechaLimite  = $this->calcularFechaLimiteAcademico($fechaIngreso, $nivel);

        $periodo = $this->getPeriodoActivoInfo(); // periodo vigente (próximo o activo)

        // Fecha de fin del periodo vigente (el que esté por terminar primero entre activo
        // y próximo) — para validar ventana de renovación igual sin importar cuál de los
        // dos sea el que se está por acabar.
        $actRes = $this->query(
            "SELECT fecha_fin FROM periodos WHERE (activo = true OR proximo = true) ORDER BY fecha_fin ASC LIMIT 1"
        );
        $actRow = $actRes ? pg_fetch_assoc($actRes) : null;
        $fechaFinActivo = $actRow ? $actRow['fecha_fin'] : null;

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


    // Vence automáticamente las asignaciones cuya fecha_fin ya pasó: las marca 'vencido', vence la
    // solicitud aprobada correspondiente, libera el espacio y le quita el "Sí" del periodo al alumno.
    // Se ejecuta en cada carga de página como respaldo al cron (scripts/procesar_vencimientos.php).
    public function limpiarAsignacionesVencidas() {
        // Los periodos ya NO se desactivan solos por fecha — eso ahora solo lo hace el
        // admin a mano con el botón Activar/Desactivar periodo (ver setPeriodoHabilitado).

        // Paso 2: obtener asignaciones cuya propia fecha_fin ya pasó (no el mismo día,
        // el día después). Tener un espacio nunca depende de que exista un periodo, así
        // que la falta de periodo NO vence nada por sí sola.
        $res = $this->query(
            "SELECT a.id_asignacion, a.id_espacio, a.id_usuario
             FROM asignaciones_espacios a
             WHERE a.estado_asignacion = 'aprobado'
               AND a.fecha_fin < CURRENT_DATE"
        );
        $espacios  = []; // ids de espacios a liberar
        $usuarios  = []; // ids de usuarios a los que quitarles el "Sí" del periodo
        while ($row = pg_fetch_assoc($res)) { // recolecta todos antes de modificar nada
            $espacios[] = intval($row['id_espacio']);
            $usuarios[] = intval($row['id_usuario']);
        }

        if (!empty($espacios)) { // solo hace el trabajo si hay algo vencido
            // Paso 3: marcar asignaciones como vencidas
            $this->query(
                "UPDATE asignaciones_espacios
                 SET estado_asignacion = 'vencido', updated_at = NOW()
                 WHERE estado_asignacion = 'aprobado'
                   AND fecha_fin < CURRENT_DATE"
            );
            // Paso 4: marcar las solicitudes aprobadas de esos espacios como vencidas
            $this->query(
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
            foreach ($espacios as $espId) { // uno por uno, ya que cada uno necesita su propio parámetro
                $this->queryParams(
                    "UPDATE espacios SET estado_actual = 'disponible' WHERE id_espacio = \$1",
                    [$espId]
                );
            }
            // Paso 6: ya no tienen espacio, se les quita el "Sí" del periodo.
            foreach (array_unique($usuarios) as $idUsr) { // unique para no repetir el mismo usuario dos veces
                $this->queryParams(
                    "UPDATE alumno_periodos SET asistio = false
                     WHERE id_usuario = \$1
                       AND id_periodo IN (SELECT id FROM periodos WHERE activo = true OR proximo = true)",
                    [$idUsr]
                );
            }
        }
    }

    // Trae y marca como "enviados" los avisos de vencimiento de UN alumno específico (asignaciones
    // que vencen hoy o mañana). Usado cuando el alumno abre su sesión (respaldo del aviso por correo).
    public function getAvisosRenovacion($id_usuario) {
        // Crear columna de control si no existe (idempotente)
        $this->query(
            "ALTER TABLE asignaciones_espacios
             ADD COLUMN IF NOT EXISTS notif_prox_enviada BOOLEAN DEFAULT FALSE"
        );
        // Asignaciones que vencen hoy o mañana y aún no se notificaron
        $res = $this->queryParams(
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
            $this->queryParams(
                "UPDATE asignaciones_espacios SET notif_prox_enviada = true WHERE id_asignacion = \$1",
                [intval($row['id_asignacion'])]
            );
        }
        return $avisos;
    }

    // Revisa si el periodo activo termina hoy o mañana y notifica a todos los alumnos con espacio asignado.
    // Se ejecuta en cada carga de página como respaldo al cron.
    public function getAvisosRenovacionGlobal() {
        // Columna de control en periodos para no enviar duplicados
        $this->query(
            "ALTER TABLE periodos
             ADD COLUMN IF NOT EXISTS aviso_fin_enviado BOOLEAN DEFAULT FALSE"
        );

        // Buscar el periodo vigente (activo o próximo, el que sea) que termina hoy o
        // mañana y aún no se notificó — no solo el de la columna "activo", para que
        // avise igual cuando el que está por terminar es el de Agosto-Diciembre.
        $resPeriodo = $this->query(
            "SELECT id, nombre_periodo, anio, fecha_fin
             FROM   periodos
             WHERE  (activo = true OR proximo = true)
               AND  fecha_fin IN (CURRENT_DATE, CURRENT_DATE + INTERVAL '1 day')
               AND  (aviso_fin_enviado IS NULL OR aviso_fin_enviado = false)
             LIMIT 1"
        );
        $periodo = $resPeriodo ? pg_fetch_assoc($resPeriodo) : null;

        if (!$periodo) { // no hay ningún periodo por vencer que necesite aviso
            return [];
        }

        // Marcar el periodo como notificado de inmediato para evitar duplicados
        $this->queryParams(
            "UPDATE periodos SET aviso_fin_enviado = true WHERE id = \$1",
            [intval($periodo['id'])]
        );

        // Obtener todos los alumnos con espacio activo
        $res = $this->query(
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
            $row['fecha_fin']      = $periodo['fecha_fin']; // sobreescribe con la fecha del periodo (no la del espacio)
            $row['nombre_periodo'] = $periodo['nombre_periodo'] . ' ' . $periodo['anio'];
            $avisos[] = $row;
        }

        return $avisos;
    }

    // Lista solicitudes: si el rol es "alumno" solo trae las suyas, si no (admin) trae todas.
    public function listSolicitudes($id_usuario = 0, $rol = '') {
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

        if ($rol === 'alumno') { // el alumno solo ve sus propias solicitudes
            $res = $this->queryParams(
                $baseSelect . " WHERE s.id_usuario = \$1 ORDER BY s.created_at DESC",
                [intval($id_usuario)]
            );
        } else { // admin: ve todas las solicitudes de todos
            $res = $this->query($baseSelect . " ORDER BY s.created_at DESC");
        }
        $data = [];
        while ($row = pg_fetch_assoc($res)) {
            $data[] = $row;
        }
        return $data;
    }

    // Crea una solicitud nueva (nueva_asignacion, renovacion o cancelacion), validando límite
    // académico y que no haya duplicados pendientes/aprobados para el mismo alumno/espacio/periodo.
    public function saveSolicitud($id_usuario, $id_espacio, $id_asignacion_origen,
                                   $tipo, $fecha_inicio, $fecha_fin,
                                   $hora_inicio, $hora_fin, $motivo, $notas, $id_periodo = null) {
        $this->query("ALTER TABLE solicitudes_espacios ADD COLUMN IF NOT EXISTS id_periodo INTEGER REFERENCES periodos(id)"); // migración perezosa
        $this->query("ALTER TABLE periodos ADD COLUMN IF NOT EXISTS habilitado BOOLEAN DEFAULT FALSE"); // migración perezosa

        // Ya no hay validación de fechas para poder registrarse o renovar: la única
        // condición es que el periodo elegido esté habilitado por el admin (ver
        // setPeriodoHabilitado / botón Activar periodo en el reporte de alumnos).

        // Validar límite académico por periodos (Maestría=6, Doctorado=10)
        if (in_array($tipo, ['nueva_asignacion', 'renovacion'])) { // la cancelación no tiene límite académico que validar
            $userRes = $this->queryParams(
                "SELECT nivel_academico::text AS nivel, fecha_ingreso FROM usuarios WHERE id_usuario = \$1 LIMIT 1",
                [intval($id_usuario)]
            );
            $userRow = $userRes ? pg_fetch_assoc($userRes) : null;
            if ($userRow && $userRow['fecha_ingreso']) {
                $nivel       = strtolower(trim($userRow['nivel'] ?? ''));
                $maxPeriodos = strpos($nivel, 'especialidad') !== false ? 2 : ((strpos($nivel, 'maestr') !== false) ? 7 : 10);
                $fechaLimite = $this->calcularFechaLimiteAcademico($userRow['fecha_ingreso'], $nivel);
                $nivelLabel  = $maxPeriodos === 2 ? 'Especialidad (2 periodos)' : ($maxPeriodos === 7 ? 'Maestría (7 periodos)' : 'Doctorado (10 periodos)');
                if ($fechaLimite && $fechaLimite < date('Y-m-d')) { // el alumno ya rebasó su límite académico
                    return ['success' => false, 'message' => "Tu límite académico de $nivelLabel venció el $fechaLimite. Ya no puedes solicitar ni renovar espacios."];
                }
            }
        }


        // Bloquear nueva solicitud si el alumno ya tiene espacio asignado activo
        if ($tipo === 'nueva_asignacion') {
            $dupAsig = $this->queryParams(
                "SELECT a.id_asignacion FROM asignaciones_espacios a
                 INNER JOIN espacios e ON a.id_espacio = e.id_espacio
                 WHERE a.id_usuario = $1 AND a.estado_asignacion = 'aprobado'
                   AND a.fecha_fin >= CURRENT_DATE AND e.activo = true
                 LIMIT 1",
                [intval($id_usuario)]
            );
            if ($dupAsig && pg_fetch_assoc($dupAsig)) { // ya tiene un espacio vigente
                return ['success' => false, 'message' => 'Ya tienes un espacio asignado activo. No puedes solicitar otro.'];
            }

            // Bloquear si ya existe una solicitud pendiente para el mismo espacio del mismo usuario
            $dupSol = $this->queryParams(
                "SELECT id_solicitud FROM solicitudes_espacios
                 WHERE id_usuario = $1
                   AND id_espacio_solicitado = $2
                   AND tipo_solicitud = 'nueva_asignacion'
                   AND estado IN ('pendiente', 'en_revision')
                 LIMIT 1",
                [intval($id_usuario), intval($id_espacio)]
            );
            if ($dupSol && pg_fetch_assoc($dupSol)) { // ya mandó una solicitud igual que sigue pendiente
                return ['success' => false, 'message' => 'Ya tienes una solicitud pendiente para ese espacio. Espera a que sea aprobada o rechazada.'];
            }
        }

        // Bloquear renovación duplicada para la misma asignación
        if ($tipo === 'renovacion' && $id_asignacion_origen) {
            $dupRenov = $this->queryParams(
                "SELECT id_solicitud FROM solicitudes_espacios
                 WHERE id_usuario = \$1
                   AND id_asignacion_origen = \$2
                   AND tipo_solicitud = 'renovacion'
                   AND estado IN ('pendiente', 'en_revision')
                 LIMIT 1",
                [intval($id_usuario), intval($id_asignacion_origen)]
            );
            if ($dupRenov && pg_fetch_assoc($dupRenov)) { // ya hay una renovación pendiente para esa misma asignación
                return ['success' => false, 'message' => 'Ya tienes una solicitud de renovación pendiente para ese espacio. Espera a que sea procesada.'];
            }
        }

        // Bloquear cancelación duplicada para la misma asignación
        if ($tipo === 'cancelacion' && $id_asignacion_origen) {
            $dupCan = $this->queryParams(
                "SELECT id_solicitud FROM solicitudes_espacios
                 WHERE id_usuario = \$1
                   AND id_asignacion_origen = \$2
                   AND tipo_solicitud = 'cancelacion'
                   AND estado IN ('pendiente', 'en_revision')
                 LIMIT 1",
                [intval($id_usuario), intval($id_asignacion_origen)]
            );
            if ($dupCan && pg_fetch_assoc($dupCan)) { // ya hay una cancelación pendiente para esa misma asignación
                return ['success' => false, 'message' => 'Ya tienes una solicitud de cancelación pendiente para ese espacio. Espera a que sea procesada.'];
            }
        }

		$idPeriodoValidado = null;
		if ($tipo === 'nueva_asignacion' || $tipo === 'renovacion') { // la cancelación no necesita periodo
			$periodoRes = $this->queryParams(
				"SELECT id, fecha_fin FROM periodos WHERE id = $1 AND (activo = true OR proximo = true) AND habilitado = true LIMIT 1",
				[intval($id_periodo)]
			);
			$periodoRow = $periodoRes ? pg_fetch_assoc($periodoRes) : null;
			if (!$periodoRow) { // el periodo elegido no existe, no está vigente, o el admin no lo habilitó
				return ['success' => false, 'message' => 'Selecciona un periodo válido. El administrador debe activarlo primero.'];
			}
			$idPeriodoValidado = intval($periodoRow['id']);
			$fecha_fin = $periodoRow['fecha_fin']; // la fecha_fin real la determina el periodo, no lo que mandó el frontend

			// Bloquear si el alumno ya tiene una asignación/renovación APROBADA para ese
			// mismo periodo. El chequeo de "pendiente/en_revision" de arriba no alcanza a
			// cubrir este caso: una vez aprobada, la solicitud original ya no está pendiente,
			// así que sin esto se podía volver a renovar el mismo periodo ya renovado.
			$yaAsistioRes = $this->queryParams(
				"SELECT 1 FROM alumno_periodos WHERE id_usuario = $1 AND id_periodo = $2 AND asistio = true LIMIT 1",
				[intval($id_usuario), $idPeriodoValidado]
			);
			if ($yaAsistioRes && pg_fetch_assoc($yaAsistioRes)) { // ya tiene marcado "Sí" en ese periodo
				return ['success' => false, 'message' => 'Ya tienes una asignación o renovación aprobada para ese periodo. No puedes solicitarlo de nuevo.'];
			}
		}
        $res = $this->queryParams(
            "INSERT INTO solicitudes_espacios
                (id_usuario, id_espacio_solicitado, id_asignacion_origen,
                 tipo_solicitud, fecha_inicio_solicitada, fecha_fin_solicitada,
                 hora_inicio_solicitada, hora_fin_solicitada,
                 motivo, notas_adicionales, terminos_aceptados, id_periodo)
             VALUES ($1,$2,$3,$4,$5,$6,$7,$8,$9,$10,true,$11)
             RETURNING id_solicitud",
            [
                intval($id_usuario), // $1
                $id_espacio    ? intval($id_espacio)         : null, // $2: opcional (cancelación puede no traer espacio nuevo)
                $id_asignacion_origen ? intval($id_asignacion_origen) : null, // $3: solo aplica a renovación/cancelación
                $tipo, // $4
                $fecha_inicio ?: null, // $5
                $fecha_fin    ?: null, // $6
                $hora_inicio  ?: null, // $7
                $hora_fin     ?: null, // $8
                mb_strtoupper(trim($motivo ?? ''), 'UTF-8'), // $9: motivo normalizado a mayúsculas
                trim($notas   ?? ''), // $10
                $idPeriodoValidado // $11
            ]
        );
        if ($res) { // la inserción tuvo éxito
            $row = pg_fetch_assoc($res); // fila con el id de la solicitud creada

            // Obtener datos para el correo (se envía en el controlador, después de responder al browser)
            $infoRes = $this->queryParams(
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

            return [
                'success'    => true,
                'id'         => $row['id_solicitud'],
                'email_data' => [ // datos ya armados para que el controller mande el correo de confirmación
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
        return ['success' => false]; // falló la inserción
    }

    // Verifica que una solicitud pertenezca a ese usuario y esté en el estado esperado (guarda de
    // seguridad antes de dejar que un alumno, p. ej., cancele su propia solicitud pendiente).
    public function perteneceAlUsuario($id_solicitud, $id_usuario, $estado_requerido) {
        $res = $this->queryParams(
            "SELECT 1 FROM solicitudes_espacios
             WHERE id_solicitud = \$1 AND id_usuario = \$2 AND estado = \$3",
            [intval($id_solicitud), intval($id_usuario), $estado_requerido]
        );
        return ($res && pg_num_rows($res) > 0);
    }

    // Cambia el estado de una solicitud (aprobado/rechazado/cancelado) y aplica todos los efectos en
    // cascada: crear/extender/cancelar la asignación real, liberar u ocupar el espacio, cancelar
    // solicitudes que quedan obsoletas, marcar el periodo, y notificar al alumno por correo.
    public function updateEstado($id, $estado, $revisado_por, $comentarios) {
        // Obtener datos de la solicitud antes de actualizar (incluyendo estado actual)
        $solRes = $this->queryParams(
            "SELECT tipo_solicitud, id_espacio_solicitado, id_asignacion_origen,
                    fecha_inicio_solicitada, fecha_fin_solicitada,
                    hora_inicio_solicitada, hora_fin_solicitada, id_usuario, estado, id_periodo
             FROM   solicitudes_espacios WHERE id_solicitud = $1",
            [intval($id)]
        );
        $sol = pg_fetch_assoc($solRes); // snapshot de la solicitud antes del cambio
        $estadoAnterior = $sol['estado'] ?? '';
        $tipoSolicitud  = $sol['tipo_solicitud'] ?? '';

        // Aprobar una cancelación significa procesarla: el estado final de la solicitud es 'cancelado'
        $estadoFinal = $estado;
        if ($estado === 'aprobado' && $tipoSolicitud === 'cancelacion') { // caso especial: "aprobar" una cancelación se guarda como 'cancelado', no 'aprobado'
            $estadoFinal = 'cancelado';
        }

        // Actualizar estado de la solicitud
        $res = $this->queryParams(
            "UPDATE solicitudes_espacios
             SET estado           = $2,
                 revisado_por     = $3,
                 comentarios_admin= $4,
                 fecha_revision   = NOW()
             WHERE id_solicitud   = $1",
            [intval($id), $estadoFinal, intval($revisado_por), trim($comentarios ?? '')]
        );
        $ok = (pg_affected_rows($res) > 0);

        if ($ok && $sol) { // la actualización tuvo éxito y sí había una solicitud
            $tipo      = $sol['tipo_solicitud'];
            $idEspacio = intval($sol['id_espacio_solicitado']);
            $idAsig    = intval($sol['id_asignacion_origen']);
            $idUsuario = intval($sol['id_usuario']);

            if ($estado === 'aprobado') {
                if ($tipo === 'nueva_asignacion' && $idEspacio) {
                    // Crear asignación y marcar espacio como ocupado
                    $this->queryParams(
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
                    $this->queryParams(
                        "UPDATE espacios SET estado_actual = 'ocupado' WHERE id_espacio = $1",
                        [$idEspacio]
                    );

                    // Cancelar las demás solicitudes pendientes del mismo alumno
                    $this->queryParams(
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
                    $this->queryParams(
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
                    $this->queryParams(
                        "UPDATE asignaciones_espacios
                         SET fecha_fin = \$2, estado_asignacion = 'aprobado',
                             notif_prox_enviada = false, updated_at = NOW()
                         WHERE id_asignacion = \$1",
                        [$idAsig, $sol['fecha_fin_solicitada']]
                    );
                    // Si la asignación estaba vencida, reactivar el espacio
                    $espRenovRes = $this->queryParams(
                        "SELECT id_espacio FROM asignaciones_espacios WHERE id_asignacion = \$1",
                        [$idAsig]
                    );
                    $espRenovRow = pg_fetch_assoc($espRenovRes);
                    if ($espRenovRow) {
                        $this->queryParams(
                            "UPDATE espacios SET estado_actual = 'ocupado' WHERE id_espacio = \$1",
                            [intval($espRenovRow['id_espacio'])]
                        );
                        // Marcar la solicitud original de nueva_asignacion como vencida
                        $this->queryParams(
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
                        $this->queryParams(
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
                    $this->queryParams(
                        "UPDATE asignaciones_espacios
                         SET estado_asignacion = 'cancelado', updated_at = NOW()
                         WHERE id_asignacion = $1",
                        [$idAsig]
                    );
                    // Obtener el espacio de la asignación para liberarlo
                    $espRes = $this->queryParams(
                        "SELECT id_espacio FROM asignaciones_espacios WHERE id_asignacion = $1",
                        [$idAsig]
                    );
                    $espRow = pg_fetch_assoc($espRes);
                    if ($espRow) {
                        $this->queryParams(
                            "UPDATE espacios SET estado_actual = 'disponible' WHERE id_espacio = $1",
                            [intval($espRow['id_espacio'])]
                        );
                        // Cancelar la solicitud original de nueva_asignacion aprobada
                        $this->queryParams(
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
                        $this->queryParams(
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
                        $this->queryParams(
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
                    $this->queryParams(
                        "UPDATE asignaciones_espacios
                         SET estado_asignacion = 'cancelado', updated_at = NOW()
                         WHERE id_usuario = $1 AND id_espacio = $2 AND estado_asignacion = 'aprobado'",
                        [$idUsuario, $idEspacio]
                    );
                    $this->queryParams(
                        "UPDATE espacios SET estado_actual = 'disponible' WHERE id_espacio = $1",
                        [$idEspacio]
                    );
                    // Ya no tiene espacio: se le quita el "Sí" del periodo.
                    $this->queryParams(
                        "UPDATE alumno_periodos SET asistio = false
                         WHERE id_usuario = $1
                           AND id_periodo IN (SELECT id FROM periodos WHERE activo = true OR proximo = true)",
                        [$idUsuario]
                    );
                }
                // cancelacion rechazada/cancelada: el espacio sigue ocupado, no cambia
            }

            // Al aprobar una nueva asignación o renovación, marca automáticamente el
            // "Sí" en el periodo que el alumno eligió al mandar la solicitud — ya no
            // depende de que el admin lo active a mano.
            if ($estado === 'aprobado' && in_array($tipo, ['nueva_asignacion', 'renovacion'], true) && !empty($sol['id_periodo'])) {
                $idPeriodoElegido = intval($sol['id_periodo']);
                $this->queryParams( // limpia el "Sí" de cualquier otro periodo vigente del alumno
                    "UPDATE alumno_periodos SET asistio = false
                     WHERE id_usuario = \$1 AND id_periodo <> \$2
                       AND id_periodo IN (SELECT id FROM periodos WHERE activo = true OR proximo = true)",
                    [$idUsuario, $idPeriodoElegido]
                );
                $this->queryParams( // marca "Sí" en el periodo elegido
                    "INSERT INTO alumno_periodos (id_usuario, id_periodo, asistio)
                     VALUES (\$1, \$2, true)
                     ON CONFLICT (id_usuario, id_periodo) DO UPDATE SET asistio = true",
                    [$idUsuario, $idPeriodoElegido]
                );
            }
        }

        // Notificar al alumno por correo si la solicitud fue aprobada o rechazada
        if ($ok && $sol && in_array($estado, ['aprobado', 'rechazado'], true)) {
            $notifRes = $this->queryParams(
                "SELECT u.correo_institucional, u.nombre_completo,
                        e.nombre_espacio, e.codigo_espacio
                 FROM   usuarios u
                 LEFT JOIN espacios e ON e.id_espacio = $2
                 WHERE  u.id_usuario = $1",
                [intval($sol['id_usuario']), intval($sol['id_espacio_solicitado'])]
            );
            $notifRow = pg_fetch_assoc($notifRes);
            if ($notifRow) { // se encontraron los datos del alumno para notificar
                require_once __DIR__ . '/../mailer.php'; // la plantilla HTML vive ahí, no en el modelo
                auth_send_solicitud_resultado_email(
                    $notifRow['correo_institucional'],
                    $notifRow['nombre_completo'],
                    $estado === 'aprobado',
                    $notifRow['nombre_espacio'],
                    $notifRow['codigo_espacio'],
                    $sol['fecha_inicio_solicitada'] ?? '',
                    $sol['fecha_fin_solicitada'] ?? '',
                    $comentarios
                );
            }
        }

        return ['success' => $ok];
    }

    // Lista espacios activos y disponibles (para el select del formulario de nueva solicitud).
    public function listEspaciosDisponibles() {
        $res = $this->query(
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
        return $data;
    }

    // Solo se listan los periodos que el admin haya activado a mano con el botón
    // Activar periodo — sin importar cuántos días falten para que terminen.
    public function listPeriodosDisponibles() {
        $this->query("ALTER TABLE periodos ADD COLUMN IF NOT EXISTS habilitado BOOLEAN DEFAULT FALSE"); // migración perezosa
        $res = $this->query(
            "SELECT id, nombre_periodo, anio, fecha_fin, activo, proximo
             FROM periodos
             WHERE (activo = true OR proximo = true) AND habilitado = true
             ORDER BY proximo DESC"
        );
        $data = [];
        while ($row = pg_fetch_assoc($res)) {
            $data[] = $row;
        }
        return $data;
    }

    // Lista las asignaciones activas o vencidas de un alumno, una fila por espacio (la más reciente
    // si tuvo varias) — usado para el formulario de renovación/cancelación.
    public function listAsignacionesActivas($id_usuario) {
        // DISTINCT ON id_espacio: solo la asignación más reciente por espacio
        $res = $this->queryParams(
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
        return $data;
    }
}
?>
