// Funciones de vista para el módulo de asignaciones: reciben datos ya
// obtenidos del controlador (controller_asignaciones.php) y devuelven el
// HTML a insertar. No hacen peticiones ni tocan el DOM directamente, salvo
// las que arman contenido para bootbox (que solo puede recibir un string).

// Badge de estado según estado_asignacion + bandera "vencida" que manda el backend.
function badgeEstado(estado, vencida) {
    if (vencida === "t" && estado === "aprobado") {
        return "<span class='badge badge-secondary'>Vencida</span>";
    }
    var map = {
        "aprobado":  "<span class='badge badge-success'>Activa</span>",
        "cancelado": "<span class='badge badge-danger'>Cancelada</span>",
        "completado":"<span class='badge badge-info'>Completada</span>",
        "pendiente": "<span class='badge badge-warning'>Pendiente</span>"
    };
    return map[estado] || "<span class='badge badge-secondary'>" + estado + "</span>";
}

// Badge "vence pronto" cuando a una asignación aprobada y vigente le quedan <= 30 días.
function badgeVencePronto(v, hoy) {
    if (v.estado_asignacion !== "aprobado" || v.vencida) return "";
    var diasRestantes = Math.ceil((new Date(v.fecha_fin) - new Date(hoy)) / 86400000);
    if (diasRestantes > 30) return "";
    return " <span class='badge badge-warning' title='Vence pronto'><i class='fas fa-exclamation-triangle'></i> " + diasRestantes + " días</span>";
}

// Una fila de la tabla de asignaciones.
function renderFilaAsignacion(v, hoy) {
    var estadoBadge = badgeEstado(v.estado_asignacion, v.vencida);
    var alertVence  = badgeVencePronto(v, hoy);
    return "<tr class='" + (v.vencida === "t" ? "table-secondary" : "") + "'>"
        + "<td class='text-center'>" + v.id_asignacion + "</td>"
        + "<td>" + v.alumno + "<br><small class='text-muted'>" + v.correo_institucional + "</small></td>"
        + "<td class='text-center'><b>" + v.codigo_espacio + "</b><br><small>" + v.nombre_edificio + "</small></td>"
        + "<td class='text-center'>" + formatFechaMX(v.fecha_inicio) + "</td>"
        + "<td class='text-center'>" + formatFechaMX(v.fecha_fin) + alertVence + "</td>"
        + "<td class='text-center'>" + (v.horario_dias || "—") + "</td>"
        + "<td class='text-center'>" + estadoBadge + "</td>"
        + "<td class='text-center'>"
            + "<button class='btn btn-sm btn-info mr-1' onclick='verAsignacion(" + v.id_asignacion + ")' title='Ver detalle'><i class='fas fa-eye'></i></button>"
            + "<button class='btn btn-sm btn-danger' onclick='cancelarAsignacion(" + v.id_asignacion + ")' title='Cancelar'><i class='fas fa-ban'></i></button>"
        + "</td>"
        + "</tr>";
}

// Cuerpo completo de la tabla de asignaciones (con el placeholder de "sin registros").
function renderTablaAsignaciones(data, hoy) {
    var html = "";
    $.each(data, function (i, v) {
        html += renderFilaAsignacion(v, hoy);
    });
    return html || "<tr><td colspan='8' class='text-center'>Sin registros</td></tr>";
}

// Opciones del <select> de usuario en el modal de "Nueva asignación".
function renderOpcionesUsuarios(data) {
    var opts = "<option value=''>Seleccionar usuario...</option>";
    $.each(data, function (i, v) {
        opts += "<option value='" + v.id_usuario + "'"
             + " data-nivel='" + (v.nivel_academico || '') + "'"
             + " data-ingreso='" + (v.fecha_ingreso || '') + "'>"
             + v.nombre_completo + " — " + v.correo_institucional
             + "</option>";
    });
    return opts;
}

// Opciones del <select> de espacio en el modal de "Nueva asignación".
function renderOpcionesEspacios(data) {
    var opts = "<option value=''>Seleccionar espacio...</option>";
    $.each(data, function (i, v) {
        opts += "<option value='" + v.id_espacio + "'>[" + v.nombre_edificio + "] " + v.codigo_espacio + " — " + v.nombre_espacio + "</option>";
    });
    return opts;
}

// Texto informativo bajo el select de usuario: nivel académico + fórmula de fecha límite aplicada.
function renderInfoFormula(nivelLabel, ingreso, fechaLimite) {
    return '<i class="fas fa-info-circle mr-1"></i>'
        + '<strong>' + nivelLabel + '</strong>'
        + ' &nbsp;·&nbsp; Ingreso: <strong>' + formatFechaMX(ingreso) + '</strong>'
        + ' &nbsp;·&nbsp; Fecha límite: <strong>' + formatFechaMX(fechaLimite) + '</strong>';
}

function tituloConfirmarCancelarAsignacion() {
    return "<h5>Cancelar asignación</h5>";
}

function tituloConfirmarLogout() {
    return "<h4>Cerrar sesión</h4>";
}

function mensajeConfirmarLogout() {
    return "<h5>¿Desea cerrar la sesión?</h5>";
}

// Tabla de detalle mostrada en el bootbox.dialog de "Ver asignación".
function renderDetalleAsignacion(v) {
    return "<table class='table table-sm'>"
        + "<tr><th>Alumno</th><td>" + v.alumno + "</td></tr>"
        + "<tr><th>Espacio</th><td>" + v.codigo_espacio + " — " + v.nombre_espacio + "</td></tr>"
        + "<tr><th>Inicio</th><td>" + formatFechaMX(v.fecha_inicio) + "</td></tr>"
        + "<tr><th>Fin</th><td>" + formatFechaMX(v.fecha_fin) + "</td></tr>"
        + "<tr><th>Estado</th><td>" + v.estado_asignacion + "</td></tr>"
        + "<tr><th>Observaciones</th><td>" + (v.observaciones || "—") + "</td></tr>"
        + "</table>";
}
