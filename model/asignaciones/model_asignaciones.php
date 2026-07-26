<?php
date_default_timezone_set("America/Mexico_City");

class asignaciones extends \Model {

    private function calcularFechaFinPorNivel($id_usuario) {
        $res = $this->queryParams(
            "SELECT nivel_academico::text AS nivel, fecha_ingreso FROM usuarios WHERE id_usuario = $1 LIMIT 1",
            [intval($id_usuario)]
        );
        $row = $res ? pg_fetch_assoc($res) : null;
        if (!$row || !$row['fecha_ingreso']) return null;
        $nivel = strtolower(trim($row['nivel'] ?? ''));
        if ($nivel === 'especialidad') {
            $years = 1;
        } else {
            $years = ($nivel === 'maestria' || $nivel === 'maestría') ? 3 : 5;
        }
        return date('Y-m-d', strtotime($row['fecha_ingreso'] . ' +' . $years . ' years'));
    }

    public function listAsignaciones() {
        $res = $this->query(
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
        return $data;
    }

    public function getAsignacion($id) {
        $res = $this->queryParams(
            "SELECT a.*, u.nombre_completo AS alumno, e.codigo_espacio, e.nombre_espacio
             FROM   asignaciones_espacios a
             INNER JOIN usuarios u ON a.id_usuario = u.id_usuario
             INNER JOIN espacios e ON a.id_espacio = e.id_espacio
             WHERE  a.id_asignacion = $1",
            [intval($id)]
        );
        $row = pg_fetch_assoc($res);
        return $row ?: [];
    }

    public function saveAsignacion($id_usuario, $id_espacio, $id_aprobado_por,
                                   $fecha_inicio, $fecha_fin, $horario_dias,
                                   $hora_inicio, $hora_fin, $observaciones, $id_periodo = null) {
        // Verificar si el alumno ya tiene una asignación activa en un espacio vigente
        $dupRes = $this->queryParams(
            "SELECT a.id_asignacion FROM asignaciones_espacios a
             INNER JOIN espacios e ON a.id_espacio = e.id_espacio
             WHERE a.id_usuario = $1 AND a.estado_asignacion = 'aprobado'
               AND a.fecha_fin >= CURRENT_DATE AND e.activo = true
             LIMIT 1",
            [intval($id_usuario)]
        );
        if ($dupRes && pg_fetch_assoc($dupRes)) {
            return ['success' => false, 'message' => 'El alumno ya tiene un espacio asignado activo.'];
        }

        $periodoRes = $this->queryParams(
            "SELECT id FROM periodos WHERE id = $1 AND (activo = true OR proximo = true) LIMIT 1",
            [intval($id_periodo)]
        );
        $periodoRow = $periodoRes ? pg_fetch_assoc($periodoRes) : null;
        if (!$periodoRow) {
            return ['success' => false, 'message' => 'Selecciona un periodo válido.'];
        }
        $idPeriodoValidado = intval($periodoRow['id']);

        $fecha_fin = $this->calcularFechaFinPorNivel($id_usuario);

        // Crear solicitud ya aprobada (asignación directa por admin)
        $solRes = $this->queryParams(
            "INSERT INTO solicitudes_espacios
                (id_usuario, id_espacio_solicitado, tipo_solicitud,
                 fecha_inicio_solicitada, fecha_fin_solicitada,
                 hora_inicio_solicitada, hora_fin_solicitada,
                 motivo, notas_adicionales, terminos_aceptados,
                 estado, revisado_por, fecha_revision)
             VALUES ($1,$2,'nueva_asignacion',$3,$4,$5,$6,$7,$8,true,
                     'aprobado',$9,NOW())
             RETURNING id_solicitud",
            [
                intval($id_usuario), intval($id_espacio),
                $fecha_inicio, $fecha_fin,
                $hora_inicio ?: null,
                $hora_fin    ?: null,
                'ASIGNACIÓN DIRECTA POR ADMINISTRADOR',
                trim($observaciones),
                intval($id_aprobado_por)
            ]
        );
        if (!$solRes) {
            return ['success' => false];
        }

        // Crear la asignación activa directamente
        $this->queryParams(
            "INSERT INTO asignaciones_espacios
                (id_usuario, id_espacio, id_aprobado_por,
                 fecha_inicio, fecha_fin, fecha_entrega_llave,
                 hora_inicio, hora_fin, terminos_aceptados, estado_asignacion)
             VALUES ($1,$2,$3,$4,$5,$4,$6,$7,true,'aprobado')",
            [
                intval($id_usuario), intval($id_espacio), intval($id_aprobado_por),
                $fecha_inicio, $fecha_fin,
                $hora_inicio ?: null,
                $hora_fin    ?: null
            ]
        );

        // Marcar espacio como ocupado directamente
        $this->queryParams(
            "UPDATE espacios SET estado_actual = 'ocupado' WHERE id_espacio = $1",
            [intval($id_espacio)]
        );

        // Asignación directa por admin: se marca el "Sí" en el periodo que el admin eligió
        // en el formulario, igual que cuando el alumno elige periodo al mandar su solicitud.
        $this->queryParams(
            "UPDATE alumno_periodos SET asistio = false
             WHERE id_usuario = \$1 AND id_periodo <> \$2
               AND id_periodo IN (SELECT id FROM periodos WHERE activo = true OR proximo = true)",
            [intval($id_usuario), $idPeriodoValidado]
        );
        $this->queryParams(
            "INSERT INTO alumno_periodos (id_usuario, id_periodo, asistio)
             VALUES (\$1, \$2, true)
             ON CONFLICT (id_usuario, id_periodo) DO UPDATE SET asistio = true",
            [intval($id_usuario), $idPeriodoValidado]
        );

        $row = pg_fetch_assoc($solRes);

        // Enviar correo de notificación al alumno
        $userRes = $this->queryParams(
            "SELECT u.correo_institucional, u.nombre_completo, e.nombre_espacio, e.codigo_espacio
             FROM   usuarios u, espacios e
             WHERE  u.id_usuario = $1 AND e.id_espacio = $2",
            [intval($id_usuario), intval($id_espacio)]
        );
        $userRow = pg_fetch_assoc($userRes);

        if ($userRow) {
            require_once __DIR__ . '/../../services/auth_mailer.php';
            $nombre  = htmlspecialchars($userRow['nombre_completo'], ENT_QUOTES, 'UTF-8');
            $espacio = htmlspecialchars($userRow['nombre_espacio'] . ' (' . $userRow['codigo_espacio'] . ')', ENT_QUOTES, 'UTF-8');
            $fechaFin = htmlspecialchars($fecha_fin ?? '', ENT_QUOTES, 'UTF-8');
            $html = "<p>Hola $nombre,</p>"
                  . "<p>Se te ha asignado un espacio de trabajo en el sistema INAOE.</p>"
                  . "<table style='border-collapse:collapse'>"
                  . "<tr><td style='padding:4px 12px 4px 0'><strong>Espacio:</strong></td><td>$espacio</td></tr>"
                  . "<tr><td style='padding:4px 12px 4px 0'><strong>Fecha inicio:</strong></td><td>" . htmlspecialchars($fecha_inicio, ENT_QUOTES, 'UTF-8') . "</td></tr>"
                  . "<tr><td style='padding:4px 12px 4px 0'><strong>Fecha fin:</strong></td><td>$fechaFin</td></tr>"
                  . "</table>"
                  . "<p>Si tienes alguna duda, comunícate con la administración.</p>";
            auth_send_email($userRow['correo_institucional'], 'Espacio asignado - Sistema INAOE', $html);
        }

        return ['success' => true, 'id' => $row['id_solicitud']];
    }

    public function updateEstado($id, $estado) {
        // Obtener espacio y usuario de la asignacion antes de actualizar
        $espRes = $this->queryParams(
            "SELECT id_espacio, id_usuario FROM asignaciones_espacios WHERE id_asignacion = $1",
            [intval($id)]
        );
        $espRow = pg_fetch_assoc($espRes);

        $res = $this->queryParams(
            "UPDATE asignaciones_espacios SET estado_asignacion = $2, updated_at = NOW() WHERE id_asignacion = $1",
            [intval($id), $estado]
        );
        $ok = (pg_affected_rows($res) > 0);

        if ($ok && $estado === 'cancelado' && $espRow) {
            // Liberar el espacio
            $this->queryParams(
                "UPDATE espacios SET estado_actual = 'disponible' WHERE id_espacio = $1",
                [intval($espRow['id_espacio'])]
            );
            // Cancelar la solicitud aprobada asociada para que aparezca como cancelada
            $this->queryParams(
                "UPDATE solicitudes_espacios
                 SET estado = 'cancelado', fecha_revision = NOW()
                 WHERE id_usuario = $1
                   AND id_espacio_solicitado = $2
                   AND estado = 'aprobado'",
                [intval($espRow['id_usuario']), intval($espRow['id_espacio'])]
            );
            // Ya no tiene espacio: se le quita el "Sí" del periodo (activo o próximo)
            // en el reporte de alumnos, para que no quede desincronizado.
            $this->queryParams(
                "UPDATE alumno_periodos SET asistio = false
                 WHERE id_usuario = $1
                   AND id_periodo IN (SELECT id FROM periodos WHERE activo = true OR proximo = true)",
                [intval($espRow['id_usuario'])]
            );
        }

        return ['success' => $ok];
    }

    public function listUsuariosAlumnos() {
        $res = $this->query(
            "SELECT u.id_usuario, u.nombre_completo, u.correo_institucional, u.matricula,
                    u.nivel_academico::text AS nivel_academico, u.fecha_ingreso
             FROM   usuarios u
             INNER JOIN roles r ON u.id_rol = r.id_rol AND r.nombre = 'alumno'
             WHERE  u.activo = true
               AND  NOT EXISTS (
                   SELECT 1 FROM asignaciones_espacios a
                   WHERE a.id_usuario = u.id_usuario
                     AND a.estado_asignacion = 'aprobado'
                     AND a.fecha_fin >= CURRENT_DATE
               )
             ORDER BY u.nombre_completo"
        );
        $data = [];
        while ($row = pg_fetch_assoc($res)) {
            $data[] = $row;
        }
        return $data;
    }

    public function listEspaciosDisponibles() {
        $res = $this->query(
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
        return $data;
    }

    public function getAsignacionesPorUsuario($id_usuario) {
        $res = $this->queryParams(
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
        return $data;
    }

    public function statsAsignaciones() {
        $res = $this->query(
            "SELECT
                COUNT(*)                                                 AS total,
                COUNT(*) FILTER (WHERE estado_asignacion = 'aprobado'
                                   AND fecha_fin >= CURRENT_DATE)        AS activas,
                COUNT(*) FILTER (WHERE fecha_fin < CURRENT_DATE)        AS vencidas,
                COUNT(*) FILTER (WHERE estado_asignacion = 'cancelado') AS canceladas
             FROM asignaciones_espacios"
        );
        $row = pg_fetch_assoc($res);
        return $row ?: [];
    }
}
?>
