// Funciones de vista para el módulo de espacios: reciben datos ya obtenidos
// del controlador (controller_espacios.php / controller_oficinas.php /
// controller_asignaciones.php / controller_solicitudes.php) y devuelven el
// HTML a insertar. No hacen peticiones ni tocan el DOM directamente.

// Franja con los datos de la oficina activa, arriba de la tabla de espacios.
function renderResumenOficinaHtml(oficina) {
    return "<strong>Oficina:</strong> " + (oficina.codigo_oficina || "") + " - " + (oficina.nombre_oficina || "")
        + " &nbsp;|&nbsp; <strong>Edificio:</strong> " + (oficina.nombre_edificio || "")
        + " &nbsp;|&nbsp; <strong>Piso:</strong> " + (oficina.piso || 1)
        + " &nbsp;|&nbsp; <strong>Capacidad:</strong> " + (oficina.capacidad || 1);
}

var ESTADO_ESPACIO_CLASE = {
    disponible:    "success",
    ocupado:       "danger",
    reservado:     "warning",
    mantenimiento: "secondary",
    inactivo:      "secondary"
};

// Una fila de la tabla de espacios.
function renderFilaEspacio(r) {
    var estado = r.estado_visual || r.estado_actual || "disponible";

    var html = "<tr>";
    html += "<td>" + (r.nombre_espacio || "") + "</td>";
    html += "<td><span class='badge badge-" + (ESTADO_ESPACIO_CLASE[estado] || "secondary") + "'>" + estado + "</span></td>";
    html += "<td>" + (r.alumno_nombre         || "—") + "</td>";
    html += "<td>" + (r.alumno_matricula       || "—") + "</td>";
    html += "<td>" + (r.alumno_programa        || "—") + "</td>";
    html += "<td>" + (r.alumno_grado           || "—") + "</td>";
    html += "<td>" + (r.alumno_fecha_ingreso   ? formatFechaMX(r.alumno_fecha_ingreso)  : "—") + "</td>";
    html += "<td>" + (r.fecha_asignacion       ? formatFechaMX(r.fecha_asignacion)       : "—") + "</td>";
    html += "<td>" + (r.fecha_limite_prestamo  ? formatFechaMX(r.fecha_limite_prestamo)  : "—") + "</td>";
    html += "<td>" + (r.fecha_entrega_llave    ? formatFechaMX(r.fecha_entrega_llave)    : "—") + "</td>";
    html += "<td>" + ((r.dias_restantes !== null && r.dias_restantes !== undefined) ? r.dias_restantes : "—") + "</td>";
    html += "<td>";
    html += "<button class='btn btn-sm btn-primary mr-1' onclick='editEspacio(" + r.id_espacio + ")'><i class='fas fa-edit'></i></button>";
    if (estado === 'disponible') {
        html += "<button class='btn btn-sm btn-success mr-1' onclick='abrirAsignarAlumno(" + r.id_espacio + ", \"" + (r.nombre_espacio || "").replace(/"/g, '') + "\")' title='Asignar alumno'><i class='fas fa-user-plus'></i></button>";
    }
    if (r.id_asignacion) {
        html += "<button class='btn btn-sm btn-danger' onclick='quitarAlumno(" + r.id_asignacion + ", \"" + (r.alumno_nombre || "").replace(/"/g, '') + "\")' title='Quitar alumno'><i class='fas fa-user-minus'></i></button>";
    }
    html += "</td>";
    html += "</tr>";
    return html;
}

// Cuerpo completo de la tabla de espacios.
function renderTablaEspacios(rows) {
    var html = "";
    $.each(rows, function (_, r) {
        html += renderFilaEspacio(r);
    });
    return html;
}

function rowEspaciosSinRegistros() {
    return "<tr><td colspan='12' class='text-center'>Sin espacios registrados.</td></tr>";
}

function rowEspaciosError() {
    return "<tr><td colspan='12' class='text-center'>Error al cargar espacios</td></tr>";
}

// Una opción de la lista de resultados al buscar alumno para asignarle un espacio.
function renderOpcionAlumno(v) {
    var sub = v.matricula || v.correo_institucional || "";
    return '<div class="asig-opt" style="padding:9px 14px;cursor:pointer;font-size:13px;'
          + 'border-bottom:1px solid #f0f0f0;"'
          + ' data-id="'      + v.id_usuario        + '"'
          + ' data-nivel="'   + (v.nivel_academico || "") + '"'
          + ' data-ingreso="' + (v.fecha_ingreso   || "") + '"'
          + ' data-nombre="'  + (v.nombre_completo || "").replace(/"/g, "&quot;") + '">'
          + '<strong>' + (v.nombre_completo || "") + '</strong>'
          + (sub ? ' <span style="color:#888;">(' + sub + ')</span>' : '')
          + '</div>';
}

// Lista completa de resultados de búsqueda de alumno.
function renderListaAlumnosHtml(filtrados) {
    var html = "";
    $.each(filtrados, function (_, v) {
        html += renderOpcionAlumno(v);
    });
    return html;
}

function renderSinResultadosAlumnos() {
    return '<div style="padding:10px 14px;color:#888;font-size:13px;">Sin resultados</div>';
}

// Texto informativo del modal "Asignar alumno": nivel académico + fórmula de fecha límite.
function renderInfoFormulaAsignar(nivelLabel, ingreso, fechaFinStr) {
    return '<i class="fas fa-info-circle mr-1"></i>'
        + '<strong>' + nivelLabel + '</strong>'
        + ' &nbsp;·&nbsp; Ingreso: <strong>' + ingreso + '</strong>'
        + ' &nbsp;·&nbsp; Fecha límite: <strong>' + fechaFinStr + '</strong>';
}

// Opciones del <select> de periodo en el modal "Asignar alumno".
function renderOpcionesPeriodos(periodos) {
    var opts = '<option value="">— Seleccionar —</option>';
    $.each(periodos, function (i, p) {
        opts += '<option value="' + p.id + '">' + p.nombre_periodo + ' ' + p.anio + '</option>';
    });
    return opts;
}

// Opciones del <select> de espacio a eliminar en el modal "Eliminar espacio".
function renderOpcionesEliminarEspacio(espacios) {
    return espacios.map(function (e) {
        return '<option value="' + e.id + '" data-nombre="' + e.nombre.replace(/"/g, '&quot;') + '">' + e.nombre + '</option>';
    }).join("");
}

function mensajeConfirmarQuitarAlumno(nombreAlumno) {
    return "¿Deseas quitar a <strong>" + (nombreAlumno || "este alumno") + "</strong> del espacio? El espacio quedará disponible nuevamente.";
}

function labelBtnAsignar() {
    return '<i class="fas fa-user-check mr-1"></i>Asignar';
}

function labelBtnEliminando() {
    return '<i class="fas fa-spinner fa-spin mr-1"></i> Eliminando...';
}

function labelBtnEliminar() {
    return '<i class="fas fa-trash mr-1"></i> Eliminar';
}

function tituloConfirmarLogout() {
    return "<h4>Cerrar sesión</h4>";
}

function mensajeConfirmarLogout() {
    return "<h5>¿Desea cerrar la sesión?</h5>";
}
