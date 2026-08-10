// Funciones de vista para el módulo de reporte de alumnos: reciben datos ya
// obtenidos del controlador (controller_reporte_alumnos.php) y devuelven el
// HTML a insertar. No hacen peticiones ni tocan el DOM directamente.

function tituloConfirmarEliminarPeriodo() {
    return '<h5>Eliminar periodo</h5>';
}

function mensajeConfirmarEliminarPeriodo(label) {
    return '¿Eliminar el periodo <strong>' + label + '</strong>? También se borrará la asistencia ya registrada de los alumnos en ese periodo. Esta acción no se puede deshacer.';
}

function tituloConfirmarLogout() {
    return "<h4>Cerrar sesión</h4>";
}

function mensajeConfirmarLogout() {
    return "<h5>¿Desea cerrar la sesión?</h5>";
}

function rowReporteCargando() {
    return '<tr><td colspan="14" class="text-center py-3"><i class="fas fa-spinner fa-spin mr-2"></i>Cargando...</td></tr>';
}

function rowReporteSinRegistros() {
    return '<tr><td colspan="14" class="text-center text-muted py-4">Sin registros</td></tr>';
}

function rTd(content) {
    return '<td style="padding:6px 10px;vertical-align:middle;">' + (content !== null && content !== undefined ? content : '—') + '</td>';
}

function escJs(s) { return String(s || '').replace(/\\/g,'\\\\').replace(/'/g,"\\'").replace(/"/g,'\\"'); }

function escHtml(s) {
    return String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

// Activo=verde, Semipresencial=verde oscuro, Permiso=rojo, Estancia=azul, Trabaja modalidad remota=amarillo claro,
// Baja=rojo, Graduado=verde.
function estatusBadgeClass(estatus) {
    var e = (estatus || '').toLowerCase();
    if (e.indexOf('baja') !== -1)                                       return 'estatus-baja';
    if (e.indexOf('graduado') !== -1)                                   return 'estatus-graduado';
    if (e.indexOf('permiso') !== -1)                                    return 'estatus-permiso';
    if (e.indexOf('semipresencial') !== -1)                             return 'estatus-semipresencial';
    if (e.indexOf('estancia') !== -1)                                   return 'estatus-estancia';
    if (e.indexOf('remota') !== -1 || e.indexOf('remoto') !== -1)       return 'estatus-remoto';
    return 'estatus-activo';
}

// Celda Sí/No de un periodo: no es obligatorio, solo marca si el alumno lo solicitó. Clic para alternar.
function periodoCellHtml(idUsuario, idPeriodo, asistio) {
    if (!idPeriodo) return '<span class="text-muted">—</span>';
    var esSi = asistio === '1';
    var cls  = esSi ? 'periodo-si' : 'periodo-no';
    var txt  = esSi ? 'Sí' : 'No';
    return '<span class="' + cls + ' editable-cell" title="Clic para cambiar" '
        + 'onclick="toggleAsistioPeriodo(' + idUsuario + ',' + idPeriodo + ',' + (esSi ? 0 : 1) + ')">'
        + txt + '</span>';
}

// Una fila de la tabla del reporte de alumnos.
function renderFilaReporteAlumno(r, index) {
    var rowBg = index % 2 === 0 ? '#fff' : '#fafafa';

    var estadoBadge = r.estatus_asignacion === 'Asignado'
        ? '<span class="badge-asignado">Asignado</span>'
        : '<span class="badge-noasignado">No asignado</span>';

    var diasHtml = '—';
    if (r.dias_restantes_limite !== null && r.dias_restantes_limite !== '') {
        var d = parseInt(r.dias_restantes_limite);
        var cls = d < 0 ? 'dias-rojo' : d <= 30 ? 'dias-naranja' : 'dias-verde';
        diasHtml = '<span class="' + cls + '">' + d + ' días</span>';
    }

    // Sí (verde) si el alumno solicitó ese periodo, No (rojo) si no — no es obligatorio, solo se marca.
    // Se muestra el periodo que esté elegido en el selector (activo, o próximo si ya está disponible).
    var periodoActivoHtml  = periodoCellHtml(r.id_usuario, r.periodo_activo_id,  r.periodo_activo_asistio);
    var periodoProximoHtml = periodoCellHtml(r.id_usuario, r.periodo_proximo_id, r.periodo_proximo_asistio);

    var gradoBadge = '';
    if (r.grado) {
        var g = r.grado.toLowerCase();
        if (g.indexOf('maestr') !== -1)
            gradoBadge = '<span class="badge" style="background:#003876;color:#fff;">Maestría</span>';
        else if (g.indexOf('doctor') !== -1)
            gradoBadge = '<span class="badge" style="background:#1a1a2e;color:#fff;">Doctorado</span>';
        else gradoBadge = r.grado;
    }

    return '<tr style="background:' + rowBg + ';border-bottom:1px solid #ececec;">'
        + rTd(r.nombre_completo)
        + rTd(estadoBadge)
        + rTd(r.espacio_codigo || '—')
        + rTd(r.matricula || '—')
        + rTd(r.programa  || '—')
        + rTd(gradoBadge  || '—')
        + rTd(r.fecha_ingreso ? formatFechaMX(r.fecha_ingreso) : '—')
        + rTd(r.fecha_limite_academico ? formatFechaMX(r.fecha_limite_academico) : '—')
        + rTd(r.id_asignacion
            ? '<span class="editable-cell" title="Clic para editar" onclick="abrirEditAlumnoRep('
                + r.id_usuario + ',\'' + escJs(r.nombre_completo) + '\',\''
                + escJs(r.estatus_estudiante || 'Activo') + '\','
                + r.id_asignacion + ',\'' + escJs(r.fecha_asignacion_espacio || '') + '\',\''
                + escJs(r.fecha_entrega_llave || '') + '\',\'fecha_asignacion\''
                + ')">' + (r.fecha_asignacion_espacio ? escHtml(formatFechaMX(r.fecha_asignacion_espacio)) : '—')
                + ' <i class="fas fa-pencil-alt" style="font-size:10px;color:#aaa;"></i></span>'
            : (r.fecha_asignacion_espacio ? formatFechaMX(r.fecha_asignacion_espacio) : '—')
          )
        + rTd(r.id_asignacion
            ? '<span class="editable-cell" title="Clic para editar" onclick="abrirEditAlumnoRep('
                + r.id_usuario + ',\'' + escJs(r.nombre_completo) + '\',\''
                + escJs(r.estatus_estudiante || 'Activo') + '\','
                + r.id_asignacion + ',\'' + escJs(r.fecha_asignacion_espacio || '') + '\',\''
                + escJs(r.fecha_entrega_llave || '') + '\',\'fecha_llave\''
                + ')">' + (r.fecha_entrega_llave ? escHtml(formatFechaMX(r.fecha_entrega_llave)) : '—')
                + ' <i class="fas fa-pencil-alt" style="font-size:10px;color:#aaa;"></i></span>'
            : (r.fecha_entrega_llave ? formatFechaMX(r.fecha_entrega_llave) : '—')
          )
        + rTd(diasHtml)
        + rTd(periodoActivoHtml)
        + rTd(periodoProximoHtml)
        + rTd('<span class="editable-cell" title="Clic para editar" onclick="abrirEditAlumnoRep('
            + r.id_usuario + ',\''
            + escJs(r.nombre_completo) + '\',\'' + escJs(r.estatus_estudiante || 'Activo') + '\','
            + (r.id_asignacion || 0) + ',\'' + escJs(r.fecha_asignacion_espacio || '') + '\',\''
            + escJs(r.fecha_entrega_llave || '') + '\',\'estatus\''
            + ')"><span class="estatus-badge ' + estatusBadgeClass(r.estatus_estudiante) + '">'
            + escHtml(r.estatus_estudiante || 'Activo') + '</span> <i class="fas fa-pencil-alt" style="font-size:10px;color:#aaa;"></i></span>')
        + '</tr>';
}

// Cuerpo completo de la tabla del reporte (con el placeholder de "sin registros").
function renderTablaReporteAlumnos(filtrados) {
    if (!filtrados.length) return rowReporteSinRegistros();

    var html = '';
    $.each(filtrados, function (i, r) {
        html += renderFilaReporteAlumno(r, i);
    });
    return html;
}
