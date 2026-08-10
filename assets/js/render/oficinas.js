// Funciones de vista para el módulo de oficinas: reciben datos ya obtenidos
// del controlador (controller_oficinas.php / controller_edificios.php) y
// devuelven el HTML a insertar. No hacen peticiones ni tocan el DOM
// directamente.

// Una fila de la tabla de oficinas dentro de la tarjeta de su edificio.
function renderFilaOficina(ofi) {
    var oficinaSafe = String(ofi.nombre_oficina || "").replace(/"/g, '&quot;').replace(/'/g, "\\'");
    var edificioSafe = String(ofi.nombre_edificio || "").replace(/"/g, '&quot;').replace(/'/g, "\\'");

    var eq = [];
    if (ofi.tiene_proyector) eq.push("Proyector");
    if (ofi.tiene_internet) eq.push("Internet");
    if (ofi.tiene_ac) eq.push("A/C");
    if (ofi.equipamiento_otro) eq.push(ofi.equipamiento_otro);

    var html = "<tr>";
    html += "<td><span style='font-family:monospace;font-size:12px;background:#f0f0f0;"
         +  "padding:2px 6px;border-radius:3px;'>" + ofi.codigo_oficina + "</span></td>";
    html += "<td><strong>" + ofi.nombre_oficina + "</strong></td>";
    html += "<td>" + (ofi.nombre_edificio || "-") + "</td>";
    html += "<td style='text-align:center;'>" + ofi.piso + "</td>";
    html += "<td style='text-align:center;'>" + (ofi.capacidad || 1) + "</td>";
    html += "<td style='text-align:center;'>";
    html += "  <span style='background:#28a745;color:#fff;padding:2px 8px;border-radius:10px;font-size:11px;'>"
         +     (ofi.total_espacios || 0) + "</span>";
    html += "</td>";
    html += "<td>" + (ofi.responsable || "-") + "</td>";
    html += "<td>" + (ofi.telefono_oficina || "-") + "</td>";
    html += "<td>" + (eq.length ? eq.join(", ") : "-") + "</td>";
    html += "<td style='text-align:center;'>";
    html += "  <button class='btn btn-sm btn-link p-0 mr-2' onclick='nuevoEspacioDesdeOficina(" + ofi.id_oficina + "," + ofi.id_edificio + ",\"" + oficinaSafe + "\",\"" + edificioSafe + "\")' title='Crear espacio'>"
         +     "<i class='fas fa-plus-circle' style='color:#28a745;'></i></button>";
    html += "  <button class='btn btn-sm btn-link p-0 mr-2' onclick='verEspacios(" + ofi.id_oficina + ",\"" + ofi.nombre_oficina + "\")' title='Ver espacios'>"
         +     "<i class='fas fa-door-open' style='color:#691C32;'></i></button>";
    html += "  <button class='btn btn-sm btn-link p-0 mr-2' onclick='editOficina(" + ofi.id_oficina + ")' title='Editar'>"
         +     "<i class='fas fa-edit' style='color:#007bff;'></i></button>";
    html += "  <button class='btn btn-sm btn-link p-0' onclick='confirmDeleteOficina(" + ofi.id_oficina + ",\"" + ofi.nombre_oficina + "\")' title='Eliminar'>"
         +     "<i class='fas fa-trash' style='color:#dc3545;'></i></button>";
    html += "</td>";
    html += "</tr>";
    return html;
}

// Tarjeta de un edificio con la tabla de sus oficinas.
function renderGrupoOficinas(g) {
    var html = "<div style='background:#fff;border:1px solid #e0e0e0;border-radius:8px;"
             +  "box-shadow:0 1px 4px rgba(0,0,0,.07);margin-bottom:28px;overflow:hidden;'>";

    // Cabecera
    html += "<div style='background:#691C32;padding:14px 20px;'>";
    html += "  <span style='color:#fff;font-size:15px;font-weight:700;'>"
         +     (g.nombre_edificio || "Sin edificio") + "</span>";
    html += "  <span style='color:rgba(255,255,255,.75);font-size:12px;margin-left:12px;'>"
         +     g.oficinas.length + " oficina(s)</span>";
    html += "</div>";

    // Tabla de oficinas
    html += "<div style='padding:0;'>";
    html += "<table class='table table-sm table-hover mb-0' style='font-size:13px;'>";
    html += "<thead style='background:#f8f9fa;'><tr>";
    html += "<th style='width:14%;'>Código</th>";
    html += "<th style='width:18%;'>Oficina</th>";
    html += "<th style='width:18%;'>Edificio</th>";
    html += "<th style='width:10%;text-align:center;'>Piso</th>";
    html += "<th style='width:10%;text-align:center;'>Capacidad</th>";
    html += "<th style='width:10%;text-align:center;'>Espacios</th>";
    html += "<th style='width:14%;'>Responsable</th>";
    html += "<th style='width:10%;'>Teléfono</th>";
    html += "<th style='width:14%;'>Equipamiento</th>";
    html += "<th style='width:16%;text-align:center;'>Acciones</th>";
    html += "</tr></thead><tbody>";

    $.each(g.oficinas, function (j, ofi) {
        html += renderFilaOficina(ofi);
    });

    html += "</tbody></table>";
    html += "</div>";
    html += "</div>";
    return html;
}

// Contenido completo de #contenedor-oficinas: una tarjeta por edificio, o el aviso de "sin resultados".
function renderOficinasHtml(grupos) {
    var keys = Object.keys(grupos);
    if (keys.length === 0) {
        return "<div class='alert alert-secondary text-center mt-3'>No se encontraron oficinas.</div>";
    }

    var html = "";
    $.each(keys, function (i, key) {
        html += renderGrupoOficinas(grupos[key]);
    });
    return html;
}

var ESTADO_ESPACIO_MODAL_CLASE = {
    disponible: 'success', ocupado: 'danger',
    mantenimiento: 'warning', reservado: 'info'
};

// Contenido del modal "Ver espacios" de una oficina.
function renderModalEspaciosOficina(nombreOficina, data) {
    var html = "<h6 class='mb-3'>Espacios de: <strong>" + nombreOficina + "</strong></h6>";

    if (data.length === 0) {
        html += "<p class='text-muted'>No hay espacios asignados a esta oficina.</p>";
        return html;
    }

    html += "<table class='table table-sm table-bordered'>";
    html += "<thead><tr><th>Código</th><th>Nombre</th><th>Tipo</th><th>Capacidad</th><th>Estado</th></tr></thead><tbody>";
    $.each(data, function (i, esp) {
        html += "<tr>";
        html += "<td>" + esp.codigo_espacio + "</td>";
        html += "<td>" + (esp.nombre_espacio || '-') + "</td>";
        html += "<td>" + esp.tipo_espacio + "</td>";
        html += "<td>" + esp.capacidad + "</td>";
        html += "<td><span class='badge badge-" + (ESTADO_ESPACIO_MODAL_CLASE[esp.estado_actual] || 'secondary') + "'>"
             + esp.estado_actual + "</span></td>";
        html += "</tr>";
    });
    html += "</tbody></table>";
    return html;
}

// Opciones del <select> de edificio en el modal "Nueva/Editar oficina".
function renderOpcionesEdificioOficina(data, selectedId) {
    var html = "<option value=''>Seleccionar edificio...</option>";
    $.each(data, function (i, v) {
        var sel = (selectedId && v.id_edificio == selectedId) ? " selected" : "";
        html += "<option value='" + v.id_edificio + "'" + sel + ">" + v.nombre_edificio + "</option>";
    });
    return html;
}

// Opciones del <select> de filtro por edificio, arriba de la lista de oficinas.
function renderOpcionesFiltroEdificio(data) {
    var html = "<option value=''>Todos los edificios</option>";
    $.each(data, function (i, v) {
        html += "<option value='" + v.id_edificio + "'>" + v.nombre_edificio + "</option>";
    });
    return html;
}
