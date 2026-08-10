// Funciones de vista para el dashboard de inicio: reciben datos ya obtenidos
// del controlador (controller_inicio.php / controller_asignaciones.php) y
// devuelven el HTML a insertar. No hacen peticiones ni tocan el DOM
// directamente.

function tituloConfirmarLogout() {
    return "<h4>Cerrar sesión</h4>";
}

function mensajeConfirmarLogout() {
    return "<h5>¿Desea cerrar la sesión?</h5>";
}

function rowSinAsignaciones() {
    return '<tr><td colspan="5" style="padding:16px; text-align:center; color:#999;">Sin asignaciones actuales</td></tr>';
}

// Una fila de la tabla "Mis asignaciones" (vista de alumno).
function renderFilaAsignacionInicio(asig) {
    var vencida = (asig.vencida == "t" || asig.vencida === true);
    var clase_fila = vencida ? 'style="background:#fff3cd;"' : "";
    var estado_badge = vencida
        ? '<span style="background:#dc3545; color:#fff; padding:4px 12px; border-radius:20px; font-size:11px; font-weight:600;">VENCIDA</span>'
        : '<span style="background:#28a745; color:#fff; padding:4px 12px; border-radius:20px; font-size:11px; font-weight:600;">ACTIVA</span>';

    return "<tr " + clase_fila + ">" +
        '  <td style="padding:12px 16px;">' + asig.nombre_espacio + "</td>" +
        '  <td style="padding:12px 16px;">' + asig.nombre_edificio + "</td>" +
        '  <td style="padding:12px 16px; text-align:center;">' + asig.fecha_inicio + "</td>" +
        '  <td style="padding:12px 16px; text-align:center;">' + asig.fecha_fin + "</td>" +
        '  <td style="padding:12px 16px; text-align:center;">' + estado_badge + "</td>" +
        "</tr>";
}

// Cuerpo completo de la tabla "Mis asignaciones" (con el placeholder de "sin asignaciones").
function renderTablaAsignacionesInicio(response) {
    if (!response || response.length === 0) return rowSinAsignaciones();

    var html = "";
    response.forEach(function (asig) {
        html += renderFilaAsignacionInicio(asig);
    });
    return html;
}

function rowSinReservaciones() {
    return '<tr><td colspan="4" style="padding:16px;text-align:center;color:#999;">Sin reservaciones registradas</td></tr>';
}

var ESTADO_RESERVACION_COLOR = { aprobado: "#28a745", pendiente: "#fd7e14", rechazado: "#dc3545" };

// Una fila de la tabla "Reservaciones recientes" (dashboard de admin/tutor/comité).
function renderFilaReservacion(rv, index) {
    var bg  = index % 2 === 0 ? "#fff" : "#fafafa";
    var col = ESTADO_RESERVACION_COLOR[rv.estado_asignacion] || "#6c757d";
    return '<tr style="background:' + bg + ';border-bottom:1px solid #ececec;">' +
        '  <td style="padding:10px 16px;">' + rv.nombre_espacio + "</td>" +
        '  <td style="padding:10px 16px;">' + rv.usuario + "</td>" +
        '  <td style="padding:10px 16px;text-align:center;color:#555;">' + rv.horario + "</td>" +
        '  <td style="padding:8px 16px;text-align:center;">' +
        '    <span style="background:' + col + ';color:#fff;padding:4px 14px;border-radius:20px;font-size:11px;font-weight:600;">' +
               ucfirst(rv.estado_asignacion) +
        "    </span>" +
        "  </td>" +
        "</tr>";
}

// Cuerpo completo de la tabla "Reservaciones recientes" (con el placeholder de "sin reservaciones").
function renderTablaReservaciones(rows) {
    if (!rows || rows.length === 0) return rowSinReservaciones();

    var html = "";
    rows.forEach(function (rv, i) {
        html += renderFilaReservacion(rv, i);
    });
    return html;
}
