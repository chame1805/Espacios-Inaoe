<?php
date_default_timezone_set("America/Mexico_City");
require_once '../../model/db_connection.php';

class solicitudes {

	public function getNivelAcademicoUsuario($id_usuario) {
		$con = new DBconnection();
		$con->openDB();
		$res = $con->queryParams(
			"SELECT nivel_academico::text AS nivel FROM usuarios WHERE id_usuario = $1 LIMIT 1",
			[intval($id_usuario)]
		);
		$row = $res ? pg_fetch_assoc($res) : null;
		$con->closeDB();
		return ['nivel' => strtolower(trim($row['nivel'] ?? ''))];
	}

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

    public function listSolicitudes($id_usuario = 0, $rol = '') {
        $con = new DBconnection();
        $con->openDB();
        if ($rol === 'alumno') {
            $res = $con->queryParams(
                "SELECT s.id_solicitud,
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
                        r.nombre_completo                                  AS revisado_por_nombre,
                        s.comentarios_admin
                 FROM   solicitudes_espacios s
                 LEFT JOIN usuarios u  ON u.id_usuario = s.id_usuario
                 LEFT JOIN espacios e  ON e.id_espacio = s.id_espacio_solicitado
                 LEFT JOIN usuarios r  ON r.id_usuario = s.revisado_por
                 WHERE  s.id_usuario = $1
                 ORDER BY s.created_at DESC",
                [intval($id_usuario)]
            );
        } else {
            $res = $con->query(
                "SELECT s.id_solicitud,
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
                    r.nombre_completo                                  AS revisado_por_nombre,
                        s.comentarios_admin
                 FROM   solicitudes_espacios s
                 LEFT JOIN usuarios u  ON u.id_usuario = s.id_usuario
                 LEFT JOIN espacios e  ON e.id_espacio = s.id_espacio_solicitado
                 LEFT JOIN usuarios r  ON r.id_usuario = s.revisado_por
                 ORDER BY s.created_at DESC"
            );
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

        // Bloquear nueva solicitud si el alumno ya tiene espacio asignado activo
        if ($tipo === 'nueva_asignacion') {
            $dupRes = $con->queryParams(
                "SELECT a.id_asignacion FROM asignaciones_espacios a
                 INNER JOIN espacios e ON a.id_espacio = e.id_espacio
                 WHERE a.id_usuario = $1 AND a.estado_asignacion = 'aprobado'
                   AND a.fecha_fin >= CURRENT_DATE AND e.activo = true
                 LIMIT 1",
                [intval($id_usuario)]
            );
            if ($dupRes && pg_fetch_assoc($dupRes)) {
                $con->closeDB();
                return ['success' => false, 'message' => 'Ya tienes un espacio asignado activo. No puedes solicitar otro.'];
            }
        }

		if ($tipo === 'nueva_asignacion' || $tipo === 'renovacion') {
			$fecha_fin = $this->calcularFechaFinPorNivel($con, $id_usuario, $fecha_inicio);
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
            // Al solicitar nuevo espacio → marcarlo como reservado
            if ($tipo === 'nueva_asignacion' && $id_espacio) {
                $con->queryParams(
                    "UPDATE espacios SET estado_actual = 'reservado' WHERE id_espacio = $1",
                    [intval($id_espacio)]
                );
            }
            $con->closeDB();
            return ['success' => true, 'id' => $row['id_solicitud']];
        }
        $con->closeDB();
        return ['success' => false];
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

        // Actualizar estado de la solicitud
        $res = $con->queryParams(
            "UPDATE solicitudes_espacios
             SET estado           = $2,
                 revisado_por     = $3,
                 comentarios_admin= $4,
                 fecha_revision   = NOW()
             WHERE id_solicitud   = $1",
            [intval($id), $estado, intval($revisado_por), trim($comentarios ?? '')]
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
                } elseif ($tipo === 'renovacion' && $idAsig) {
                    // Extender fecha_fin de la asignación existente
                    $con->queryParams(
                        "UPDATE asignaciones_espacios
                         SET fecha_fin = $2, updated_at = NOW()
                         WHERE id_asignacion = $1",
                        [$idAsig, $sol['fecha_fin_solicitada']]
                    );
                    // El espacio sigue ocupado, no cambia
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
                } elseif ($tipo === 'nueva_asignacion' && $idEspacio) {
                    // Solicitud pendiente: solo revertir reservado → disponible
                    $con->queryParams(
                        "UPDATE espacios SET estado_actual = 'disponible' WHERE id_espacio = $1",
                        [$idEspacio]
                    );
                }
                // cancelacion rechazada/cancelada: el espacio sigue ocupado, no cambia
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
        $res = $con->queryParams(
            "SELECT a.id_asignacion, e.id_espacio,
                    e.codigo_espacio, e.nombre_espacio
             FROM   asignaciones_espacios a
             JOIN   espacios e ON e.id_espacio = a.id_espacio
             WHERE  a.id_usuario = $1
               AND  a.estado_asignacion = 'aprobado'
               AND  a.fecha_fin >= CURRENT_DATE
             ORDER BY e.nombre_espacio",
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
