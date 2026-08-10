// Funciones de vista para el módulo de solicitudes: reciben datos ya
// obtenidos del controlador (controller_solicitudes.php) y devuelven el HTML
// a insertar. No hacen peticiones ni tocan el DOM directamente.

var tipoConfig = {
    nueva_asignacion: { label: 'Nuevo espacio',  bg: '#1a1a2e', text: '#fff' },
    renovacion:       { label: 'Renovación',     bg: '#003876', text: '#fff' },
    cancelacion:      { label: 'Cancelación',    bg: '#691C32', text: '#fff' },
    cambio_espacio:   { label: 'Cambio espacio', bg: '#A57F2C', text: '#fff' }
};

var estadoConfig = {
    pendiente:          { label: 'Pendiente',         bg: '#fff',     text: '#fd7e14', border: '#fd7e14' },
    en_revision:        { label: 'En revisión',       bg: '#fff',     text: '#003876', border: '#003876' },
    aprobado:           { label: 'Aprobada',          bg: '#1a1a2e',  text: '#fff',    border: '#1a1a2e' },
    rechazado:          { label: 'Rechazada',         bg: '#691C32',  text: '#fff',    border: '#691C32' },
    completado:         { label: 'Completado',        bg: '#28a745',  text: '#fff',    border: '#28a745' },
    cancelado:          { label: 'Cancelado',         bg: '#6c757d',  text: '#fff',    border: '#6c757d' },
    vencido:            { label: 'Vencida',           bg: '#495057',  text: '#fff',    border: '#495057' },
    con_observaciones:  { label: 'Con observaciones', bg: '#fff',     text: '#A57F2C', border: '#A57F2C' }
};

// Botones de acción de una solicitud, según su estado y el rol de quien mira la tabla.
function renderAccionesSolicitud(s, rolActual) {
    if (rolActual !== 'alumno' && (s.estado === 'pendiente' || s.estado === 'en_revision')) {
        return '<button class="btn btn-sm mr-1" style="background:#1a1a2e;color:#fff;" '
            + 'onclick="cambiarEstado(' + s.id_solicitud + ',\'aprobado\')" title="Aprobar">'
            + '<i class="fas fa-check"></i> Aprobar</button>'
            + '<button class="btn btn-sm" style="background:#691C32;color:#fff;" '
            + 'onclick="cambiarEstado(' + s.id_solicitud + ',\'cancelado\')" title="Cancelar">'
            + '<i class="fas fa-times"></i> Cancelar</button>';
    }
    if (rolActual !== 'alumno' && s.estado === 'aprobado') {
        return '<button class="btn btn-sm" style="background:#691C32;color:#fff;" '
            + 'onclick="cambiarEstado(' + s.id_solicitud + ',\'cancelado\')" title="Cancelar aprobación">'
            + '<i class="fas fa-times"></i> Cancelar</button>';
    }
    if (rolActual === 'alumno' && s.estado === 'pendiente') {
        return '<button class="btn btn-sm" style="background:#6c757d;color:#fff;" '
            + 'onclick="cancelarSolicitudPropia(' + s.id_solicitud + ')" title="Retirar solicitud">'
            + '<i class="fas fa-times mr-1"></i> Retirar</button>';
    }
    return '';
}

// Una fila de la tabla de solicitudes.
function renderFilaSolicitud(s, index, rolActual) {
    var tc  = tipoConfig[s.tipo_solicitud]  || { label: s.tipo_solicitud, bg: '#6c757d', text: '#fff' };
    var ec  = estadoConfig[s.estado]        || { label: s.estado, bg: '#6c757d', text: '#fff', border: '#6c757d' };
    var partes = [];
    if (s.nombre_edificio) partes.push(s.nombre_edificio);
    if (s.nombre_oficina)  partes.push(s.nombre_oficina);
    if (s.nombre_espacio)  partes.push(String(s.nombre_espacio).toUpperCase());
    var esp = partes.length ? partes.join(' / ') : '—';
    var fechaS = s.fecha_solicitud ? formatFechaMX(s.fecha_solicitud) : '—';
    var acciones = renderAccionesSolicitud(s, rolActual);

    var tdBase  = 'style="padding:10px 16px;vertical-align:middle;"';
    var tdCtr   = 'style="padding:10px 16px;vertical-align:middle;text-align:center;white-space:nowrap;"';
    var tdNowrap= 'style="padding:10px 16px;vertical-align:middle;white-space:nowrap;"';
    var rowBg   = (index % 2 === 0) ? '#fff' : '#fafafa';

    return '<tr style="border-bottom:1px solid #ececec;background:' + rowBg + ';">'
        + '<td ' + tdNowrap + '><span style="background:' + tc.bg + ';color:' + tc.text + ';'
        + 'padding:3px 9px;border-radius:4px;font-size:11px;font-weight:600;">' + tc.label + '</span></td>'
        + '<td ' + tdBase + '>' + (s.solicitante || '—') + '</td>'
        + '<td ' + tdBase + '>' + esp + '</td>'
        + '<td ' + tdCtr + '>' + (s.fecha_inicio_solicitada ? formatFechaMX(s.fecha_inicio_solicitada) : '—') + '</td>'
        + '<td ' + tdCtr + '>' + (s.fecha_fin_solicitada ? formatFechaMX(s.fecha_fin_solicitada) : '—') + '</td>'
        + '<td ' + tdBase + '><span style="background:' + ec.bg + ';color:' + ec.text + ';border:1px solid ' + ec.border + ';'
        + 'padding:3px 9px;border-radius:4px;font-size:11px;font-weight:600;">' + ec.label + '</span></td>'
        + '<td ' + tdCtr + '>' + fechaS + '</td>'
        + '<td ' + tdCtr + '>' + acciones + '</td>'
        + '</tr>';
}

// Cuerpo completo de la tabla de solicitudes (con el placeholder de "sin solicitudes").
function renderTablaSolicitudes(filtrados, rolActual) {
    if (!filtrados || filtrados.length === 0) {
        return '<tr><td colspan="9" class="text-center text-muted py-3">Sin solicitudes registradas</td></tr>';
    }
    var html = '';
    $.each(filtrados, function (i, s) {
        html += renderFilaSolicitud(s, i, rolActual);
    });
    return html;
}

// Opciones del <select> de edificio en "Nueva solicitud". edificios = { id_edificio: nombre_edificio }.
function renderOpcionesEdificiosSolicitud(edificios) {
    var opts = '<option value="">— Seleccionar edificio —</option>';
    $.each(Object.keys(edificios), function (i, idEd) {
        opts += '<option value="' + idEd + '">' + edificios[idEd] + '</option>';
    });
    return opts;
}

function optPlaceholderEspacio() {
    return '<option value="">— Seleccionar espacio —</option>';
}

// Opciones del <select> de espacio, ya filtradas por el edificio elegido.
function renderOpcionesEspaciosPorEdificio(espaciosDisponibles, idEdificio) {
    var opts = optPlaceholderEspacio();
    $.each(espaciosDisponibles, function (i, e) {
        if (String(e.id_edificio) !== String(idEdificio)) return;
        opts += '<option value="' + e.id_espacio + '">'
            + (e.nombre_edificio ? (e.nombre_edificio + ' / ') : '')
            + (e.nombre_oficina ? (e.nombre_oficina + ' / ') : '')
            + String(e.nombre_espacio).toUpperCase()
            + '</option>';
    });
    return opts;
}

// Opciones del <select> de periodo en "Nueva solicitud" / "Renovación".
function renderOpcionesPeriodosSolicitud(periodos) {
    var opts = '<option value="">— Seleccionar —</option>';
    $.each(periodos, function (i, p) {
        opts += '<option value="' + p.id + '">' + p.nombre_periodo + ' ' + p.anio + '</option>';
    });
    return opts;
}

function tituloConfirmarCambioEstado(esAprobar) {
    return '<h5>' + (esAprobar ? 'Aprobar' : 'Cancelar') + ' solicitud</h5>';
}

function mensajeConfirmarCambioEstado(etiq) {
    return '¿Desea <b>' + etiq + '</b> esta solicitud?';
}

function tituloConfirmarRetirarSolicitud() {
    return '<h5>Retirar solicitud</h5>';
}

// Opciones del <select> de asignación vigente, para renovar o cancelar.
function renderOpcionesAsignaciones(asignacionesVigentes) {
    var opts = '<option value="">— Seleccionar asignación —</option>';
    $.each(asignacionesVigentes, function (i, a) {
        var partes = [];
        if (a.nombre_edificio) partes.push(a.nombre_edificio);
        if (a.nombre_oficina)  partes.push(a.nombre_oficina);
        if (a.nombre_espacio)  partes.push(a.nombre_espacio);
        opts += '<option value="' + a.id_asignacion + '" data-espacio="' + a.id_espacio + '">'
              + partes.join(' / ') + '</option>';
    });
    return opts;
}
