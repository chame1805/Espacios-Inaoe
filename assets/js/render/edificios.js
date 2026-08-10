// Funciones de vista para el módulo de edificios: reciben datos ya obtenidos
// del controlador (controller_edificios.php / controller_oficinas.php) y
// devuelven el HTML a insertar. No hacen peticiones ni tocan el DOM
// directamente.

function renderErrorCargaJerarquia() {
    return "<div class='alert alert-danger text-center'>" +
        "<i class='fas fa-exclamation-triangle mr-2'></i>" +
        "No se pudo cargar la información.</div>";
}

function rowEdificiosVacio() {
    return "<div class='alert alert-secondary text-center'>No hay edificios registrados.</div>";
}

function rowEdificiosSinResultados() {
    return "<div class='alert alert-secondary text-center'>" +
           "<i class='fas fa-search mr-2'></i>" +
           "No se encontraron oficinas con ese criterio.</div>";
}

// Lista de badges de equipamiento (Proyector, Internet, A/C, otro) de una oficina.
function renderBadgesEquipamiento(eq) {
    if (!eq.length) return "<span style='color:#aaa;'>—</span>";
    var html = "";
    $.each(eq, function (_, item) {
        html += "<span style='background:#e9ecef;color:#495057;padding:2px 7px;" +
                "border-radius:10px;font-size:11px;margin-right:3px;'>" +
                item + "</span>";
    });
    return html;
}

// Una fila de la tabla de oficinas dentro de la tarjeta de su edificio.
function renderFilaOficinaEdificio(ofi) {
    var eq = [];
    if (parseBool(ofi.tiene_proyector)) eq.push("Proyector");
    if (parseBool(ofi.tiene_internet))  eq.push("Internet");
    if (parseBool(ofi.tiene_ac))        eq.push("A/C");
    if (ofi.equipamiento_otro && ofi.equipamiento_otro.trim() !== "") {
        eq.push(ofi.equipamiento_otro.trim());
    }

    var html = "<tr>";
    html += "<td>" + (ofi.codigo_oficina || "-") + "</td>";
    html += "<td style='text-align:center;'>" + (ofi.piso      || 1) + "</td>";
    html += "<td style='text-align:center;'>" + (ofi.capacidad || 1) + "</td>";
    html += "<td style='text-align:center;'>" +
            "<span style='background:#28a745;color:#fff;padding:2px 8px;" +
            "border-radius:10px;font-size:11px;'>" +
            (ofi.total_espacios || 0) + "</span></td>";
    html += "<td style='text-align:center;'>" + renderBadgesEquipamiento(eq) + "</td>";
    html += "<td style='text-align:center;'>";
    html += "  <a class='btn btn-sm' style='background:#1a1a2e;color:#fff;padding:3px 8px;' " +
            "href='../espacios/espacios.php?id_oficina=" + ofi.id_oficina + "'>" +
            "<i class='fas fa-door-open mr-1'></i>Espacios</a>";
    html += "  <button class='btn btn-sm ml-1' style='background:#17a2b8;color:#fff;padding:3px 8px;' " +
            "onclick='editOficina(" + ofi.id_oficina + ")' title='Editar oficina'>" +
            "<i class='fas fa-edit'></i></button>";
    html += "  <button class='btn btn-sm ml-1' style='background:#691C32;color:#fff;padding:3px 8px;' " +
            "onclick='deleteOficina(" + ofi.id_oficina + ",\"" +
            String(ofi.codigo_oficina || '').replace(/"/g, '&quot;').replace(/'/g, "\\'") +
            "\")'><i class='fas fa-trash'></i></button>";
    html += "</td>";
    html += "</tr>";
    return html;
}

// Tarjeta de un edificio: cabecera con acciones + tabla de sus oficinas (o el aviso de "sin oficinas").
function renderTarjetaEdificio(edificio, oficinas) {
    var html = "<div style='background:#fff;border:1px solid #e0e0e0;border-radius:8px;" +
            "box-shadow:0 1px 4px rgba(0,0,0,.07);margin-bottom:22px;overflow:hidden;'>";

    html += "<div style='background:#691C32;padding:14px 20px;display:flex;" +
            "justify-content:space-between;align-items:center;'>";
    html += "  <div>";
    html += "    <span style='color:#fff;font-size:15px;font-weight:700;'>" +
            (edificio.nombre_edificio || "") + "</span>";
    html += "    <span style='color:rgba(255,255,255,.75);font-size:12px;margin-left:12px;'>" +
            oficinas.length + " oficina(s)</span>";
    html += "  </div>";
    html += "  <div style='display:flex;gap:8px;'>";
    html += "    <button class='btn btn-sm' " +
            "style='background:rgba(255,255,255,.15);color:#fff;" +
            "border:1px solid rgba(255,255,255,.4);font-size:11px;' " +
            "onclick='openModalOficina(" + edificio.id_edificio + ")'>" +
            "<i class='fas fa-plus mr-1'></i>Oficina</button>";
    html += "    <button class='btn btn-sm' " +
            "style='background:rgba(255,255,255,.15);color:#fff;" +
            "border:1px solid rgba(255,255,255,.4);font-size:11px;' " +
            "onclick='editEdificio(" + edificio.id_edificio + ")'>" +
            "<i class='fas fa-edit'></i></button>";
    html += "    <button class='btn btn-sm' " +
            "style='background:rgba(255,255,255,.2);color:#fff;border:none;' " +
            "onclick='deleteEdificio(" + edificio.id_edificio + ",\"" +
            String(edificio.nombre_edificio || '').replace(/"/g, '&quot;').replace(/'/g, "\\'") +
            "\")'><i class='fas fa-trash'></i></button>";
    html += "  </div>";
    html += "</div>";

    if (!oficinas.length) {
        html += "<div style='padding:18px;color:#777;text-align:center;'>" +
                "Este edificio aún no tiene oficinas.</div></div>";
        return html;
    }

    html += "<table class='table table-sm table-hover mb-0' style='font-size:13px;'>";
    html += "<thead style='background:#f8f9fa;'><tr>";
    html += "<th>Número oficina</th>";
    html += "<th style='text-align:center;'>Piso</th>";
    html += "<th style='text-align:center;'>Capacidad</th>";
    html += "<th style='text-align:center;'>Espacios</th>";
    html += "<th style='text-align:center;'>Equipamiento</th>";
    html += "<th style='text-align:center;'>Acciones</th>";
    html += "</tr></thead><tbody>";

    $.each(oficinas, function (_, ofi) {
        html += renderFilaOficinaEdificio(ofi);
    });

    html += "</tbody></table></div>";
    return html;
}

function mensajeConfirmarEliminarEdificio(nombreEdificio) {
    return "¿Deseas eliminar el edificio <b>" + nombreEdificio + "</b>?";
}

function mensajeConfirmarEliminarOficina(numero) {
    return "¿Deseas eliminar la oficina <b>" + numero + "</b>?";
}

function tituloConfirmarLogout() {
    return "<h4>Cerrar sesión</h4>";
}

function mensajeConfirmarLogout() {
    return "<h5>¿Desea cerrar la sesión?</h5>";
}

// Contenido completo de #contenedor-edificios: una tarjeta por edificio (ya filtradas
// sus oficinas), o el aviso de "sin resultados" si el filtro no dejó ninguna entrada.
function renderJerarquiaHtml(entradas) {
    if (!entradas.length) return rowEdificiosSinResultados();

    var html = "";
    $.each(entradas, function (_, e) {
        html += renderTarjetaEdificio(e.edificio, e.oficinas);
    });
    return html;
}
