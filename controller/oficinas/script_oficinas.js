// Script para gestión de oficinas
var datosOficinas = [];

$(function () {
    $(".loader").fadeOut("slow");
    $("#info").removeClass("d-none");
    loadOficinasAgrupadas();
    $("#filtro-oficina").on("input", filtrarOficinas);
    $("#filtro-edificio-sel").on("change", filtrarOficinas);
});

function loadOficinasAgrupadas() {
    $.ajax({
        url: "../../controller/oficinas/controller_oficinas.php",
        type: "POST",
        dataType: "JSON",
        data: { action: 7 },
        success: function (data) {
            datosOficinas = data;
            renderOficinas(data);
        },
        error: function() {
            toastr.error("Error al cargar oficinas");
        }
    });
}

function filtrarOficinas() {
    renderOficinas(datosOficinas);
}

function renderOficinas(data) {
    var buscar = $("#filtro-oficina").val().toLowerCase();
    var edificio = $("#filtro-edificio-sel").val();

    // Agrupar por edificio
    var grupos = {};
    $.each(data, function (i, v) {
        if (buscar && v.nombre_oficina.toLowerCase().indexOf(buscar) === -1 && 
            v.codigo_oficina.toLowerCase().indexOf(buscar) === -1) return;
        if (edificio && v.id_edificio != edificio) return;

        var key = v.id_edificio || 0;
        if (!grupos[key]) {
            grupos[key] = { 
                id_edificio: v.id_edificio,
                nombre_edificio: v.nombre_edificio, 
                oficinas: [] 
            };
        }
        grupos[key].oficinas.push(v);
    });

    var keys = Object.keys(grupos);
    var html = "";

    if (keys.length === 0) {
        html = "<div class='alert alert-secondary text-center mt-3'>No se encontraron oficinas.</div>";
    }

    $.each(keys, function (i, key) {
        var g = grupos[key];
        
        html += "<div style='background:#fff;border:1px solid #e0e0e0;border-radius:8px;"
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
        html += "<th style='width:15%;'>Código</th>";
        html += "<th style='width:25%;'>Oficina</th>";
        html += "<th style='width:10%;text-align:center;'>Piso</th>";
        html += "<th style='width:10%;text-align:center;'>Espacios</th>";
        html += "<th style='width:20%;'>Responsable</th>";
        html += "<th style='width:15%;'>Teléfono</th>";
        html += "<th style='width:5%;text-align:center;'>Acciones</th>";
        html += "</tr></thead><tbody>";

        $.each(g.oficinas, function (j, ofi) {
            html += "<tr>";
            html += "<td><span style='font-family:monospace;font-size:12px;background:#f0f0f0;"
                 +  "padding:2px 6px;border-radius:3px;'>" + ofi.codigo_oficina + "</span></td>";
            html += "<td><strong>" + ofi.nombre_oficina + "</strong></td>";
            html += "<td style='text-align:center;'>" + ofi.piso + "</td>";
            html += "<td style='text-align:center;'>";
            html += "  <span style='background:#28a745;color:#fff;padding:2px 8px;border-radius:10px;font-size:11px;'>"
                 +     (ofi.total_espacios || 0) + "</span>";
            html += "</td>";
            html += "<td>" + (ofi.responsable || "-") + "</td>";
            html += "<td>" + (ofi.telefono_oficina || "-") + "</td>";
            html += "<td style='text-align:center;'>";
            html += "  <button class='btn btn-sm btn-link p-0 mr-2' onclick='verEspacios(" + ofi.id_oficina + ",\"" + ofi.nombre_oficina + "\")' title='Ver espacios'>"
                 +     "<i class='fas fa-door-open' style='color:#691C32;'></i></button>";
            html += "  <button class='btn btn-sm btn-link p-0 mr-2' onclick='editOficina(" + ofi.id_oficina + ")' title='Editar'>"
                 +     "<i class='fas fa-edit' style='color:#007bff;'></i></button>";
            html += "  <button class='btn btn-sm btn-link p-0' onclick='confirmDeleteOficina(" + ofi.id_oficina + ",\"" + ofi.nombre_oficina + "\")' title='Eliminar'>"
                 +     "<i class='fas fa-trash' style='color:#dc3545;'></i></button>";
            html += "</td>";
            html += "</tr>";
        });

        html += "</tbody></table>";
        html += "</div>";
        html += "</div>";
    });

    $("#contenedor-oficinas").html(html);
}

function nuevaOficina() {
    $("#id_oficina_edit").val("");
    $("#form-oficina")[0].reset();
    loadEdificiosSelect(null, function() {
        $("#modalOficinaLabel").text("Nueva Oficina");
        $("#modalOficina").modal("show");
    });
}

function editOficina(id) {
    $.ajax({
        url: "../../controller/oficinas/controller_oficinas.php",
        type: "POST",
        dataType: "JSON",
        data: { action: 2, id_oficina: id },
        success: function (data) {
            if (data.id_oficina) {
                $("#id_oficina_edit").val(data.id_oficina);
                $("#inp-codigo-of").val(data.codigo_oficina);
                $("#inp-nombre-of").val(data.nombre_oficina);
                $("#inp-piso-of").val(data.piso);
                $("#inp-desc-of").val(data.descripcion);
                $("#inp-responsable").val(data.responsable);
                $("#inp-telefono").val(data.telefono_oficina);
                loadEdificiosSelect(data.id_edificio, function() {
                    $("#modalOficinaLabel").text("Editar Oficina");
                    $("#modalOficina").modal("show");
                });
            } else {
                toastr.error("Oficina no encontrada");
            }
        }
    });
}

function saveOficina() {
    var id = $("#id_oficina_edit").val();
    var action = id ? 4 : 3;
    var formData = {
        action: action,
        id_oficina: id,
        id_edificio: $("#inp-edificio").val(),
        codigo_oficina: $("#inp-codigo-of").val().trim(),
        nombre_oficina: $("#inp-nombre-of").val().trim(),
        piso: $("#inp-piso-of").val() || 1,
        descripcion: $("#inp-desc-of").val().trim(),
        responsable: $("#inp-responsable").val().trim(),
        telefono_oficina: $("#inp-telefono").val().trim()
    };

    if (!formData.codigo_oficina || !formData.nombre_oficina || !formData.id_edificio) {
        toastr.warning("Completa los campos obligatorios");
        return;
    }

    $.ajax({
        url: "../../controller/oficinas/controller_oficinas.php",
        type: "POST",
        dataType: "JSON",
        data: formData,
        success: function (res) {
            if (res.success) {
                toastr.success(id ? "Oficina actualizada" : "Oficina creada");
                $("#modalOficina").modal("hide");
                loadOficinasAgrupadas();
            } else {
                toastr.error("Error al guardar oficina");
            }
        }
    });
}

function confirmDeleteOficina(id, nombre) {
    if (confirm("¿Eliminar la oficina '" + nombre + "'?\nEsto solo la desactivará.")) {
        $.ajax({
            url: "../../controller/oficinas/controller_oficinas.php",
            type: "POST",
            dataType: "JSON",
            data: { action: 5, id_oficina: id },
            success: function (res) {
                if (res.success) {
                    toastr.success("Oficina eliminada");
                    loadOficinasAgrupadas();
                } else {
                    toastr.error("Error al eliminar");
                }
            }
        });
    }
}

function verEspacios(id_oficina, nombre_oficina) {
    $.ajax({
        url: "../../controller/oficinas/controller_oficinas.php",
        type: "POST",
        dataType: "JSON",
        data: { action: 8, id_oficina: id_oficina },
        success: function (data) {
            var html = "<h6 class='mb-3'>Espacios de: <strong>" + nombre_oficina + "</strong></h6>";
            
            if (data.length === 0) {
                html += "<p class='text-muted'>No hay espacios asignados a esta oficina.</p>";
            } else {
                html += "<table class='table table-sm table-bordered'>";
                html += "<thead><tr><th>Código</th><th>Nombre</th><th>Tipo</th><th>Capacidad</th><th>Estado</th></tr></thead><tbody>";
                $.each(data, function(i, esp) {
                    var estadoColor = {
                        disponible: 'success', ocupado: 'danger',
                        mantenimiento: 'warning', reservado: 'info'
                    };
                    html += "<tr>";
                    html += "<td>" + esp.codigo_espacio + "</td>";
                    html += "<td>" + (esp.nombre_espacio || '-') + "</td>";
                    html += "<td>" + esp.tipo_espacio + "</td>";
                    html += "<td>" + esp.capacidad + "</td>";
                    html += "<td><span class='badge badge-" + (estadoColor[esp.estado_actual] || 'secondary') + "'>" 
                         + esp.estado_actual + "</span></td>";
                    html += "</tr>";
                });
                html += "</tbody></table>";
            }
            
            $("#modal-espacios-body").html(html);
            $("#modalEspaciosOficina").modal("show");
        }
    });
}

function loadEdificiosSelect(selectedId, callback) {
    $.ajax({
        url: "../../controller/edificios/controller_edificios.php",
        type: "POST",
        dataType: "JSON",
        data: { action: 1 },
        success: function (data) {
            var html = "<option value=''>Seleccionar edificio...</option>";
            $.each(data, function (i, v) {
                var sel = (selectedId && v.id_edificio == selectedId) ? " selected" : "";
                html += "<option value='" + v.id_edificio + "'" + sel + ">" + v.nombre_edificio + "</option>";
            });
            $("#inp-edificio").html(html);
            $("#filtro-edificio-sel").html("<option value=''>Todos los edificios</option>" + html);
            if (typeof callback === "function") callback();
        }
    });
}
