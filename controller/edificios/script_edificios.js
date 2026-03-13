var datosEdificios = [];

$(function () {
    $(".loader").fadeOut("slow");
    $("#info").removeClass("d-none");
    loadEdificiosAgrupados();
    $("#filtro-edificio").on("input", filtrarEdificios);
    $("#filtro-tipo, #filtro-estado").on("change", filtrarEdificios);
});

function loadEdificiosAgrupados() {
    $("#contenedor-edificios").html(
        "<div class='text-center py-5 text-muted'><i class='fas fa-spinner fa-spin fa-2x mb-2'></i><br>Cargando edificios...</div>"
    );
    $.ajax({
        url: "../../controller/edificios/controller_edificios.php",
        type: "POST",
        dataType: "JSON",
        data: { action: 6 },
        success: function (data) {
            if (data && data.error) {
                $("#contenedor-edificios").html(
                    "<div class='alert alert-danger mt-3'><i class='fas fa-exclamation-triangle mr-2'></i>"
                    + "<strong>Error al cargar edificios:</strong> " + data.error + "</div>"
                );
                return;
            }
            datosEdificios = data;
            renderEdificios(data);
        },
        error: function (xhr) {
            var msg = "No se pudo conectar con el servidor.";
            try { var r = JSON.parse(xhr.responseText); if (r && r.error) msg = r.error; } catch(e) {}
            $("#contenedor-edificios").html(
                "<div class='alert alert-danger mt-3'><i class='fas fa-exclamation-triangle mr-2'></i>"
                + "<strong>Error:</strong> " + msg + "</div>"
            );
        }
    });
}

function filtrarEdificios() {
    renderEdificios(datosEdificios);
}

function renderEdificios(data) {
    var buscar = $("#filtro-edificio").val().toLowerCase();
    var tipo   = $("#filtro-tipo").val();
    var estado = $("#filtro-estado").val();

    // Agrupar por edificio aplicando filtros
    var grupos = {};
    $.each(data, function (i, v) {
        if (buscar && v.nombre_edificio.toLowerCase().indexOf(buscar) === -1) return;

        var key = v.id_edificio;
        if (!grupos[key]) {
            grupos[key] = { id: v.id_edificio, nombre: v.nombre_edificio,
                            clave: v.clave_edificio, pisos: v.num_pisos, filas: [] };
        }
        if (v.id_espacio) {
            if (tipo   && v.tipo_espacio  !== tipo)   return;
            if (estado && v.estado_actual !== estado) return;
            grupos[key].filas.push(v);
        }
    });

    var tipoLabels = {
        cubiculo: "Cubículo", aula: "Aula", laboratorio: "Laboratorio",
        auditorio: "Auditorio", sala_reuniones: "Sala Reuniones",
        biblioteca: "Biblioteca", otro: "Otro"
    };

    var estadoColores = {
        disponible:    { bg: "#28a745", label: "Disponible" },
        ocupado:       { bg: "#e74c3c", label: "Ocupado" },
        mantenimiento: { bg: "#8B8000", label: "Mantenimiento" },
        reservado:     { bg: "#fd7e14", label: "Reservado" },
        pendiente:     { bg: "#fd7e14", label: "Pendiente" },
        inactivo:      { bg: "#6c757d", label: "Inactivo" }
    };

    var keys = Object.keys(grupos);
    var html = "";

    if (keys.length === 0) {
        html = "<div class='alert alert-secondary text-center mt-3'>No se encontraron resultados.</div>";
    }

    $.each(keys, function (i, key) {
        var g = grupos[key];
        var tipoPred = g.filas[0] ? (tipoLabels[g.filas[0].tipo_espacio] || g.filas[0].tipo_espacio) : "Sin tipo";
        var capTotal = 0;
        $.each(g.filas, function (j, f) { capTotal += parseInt(f.capacidad || 0); });

        // ── Card del edificio ──────────────────────────────────────────────
        html += "<div style='background:#fff;border:1px solid #e0e0e0;border-radius:8px;"
             +       "box-shadow:0 1px 4px rgba(0,0,0,.07);margin-bottom:28px;overflow:hidden;'>";

        // Cabecera de la card
        html += "  <div style='background:#691C32;padding:14px 20px;"
             +       "display:flex;justify-content:space-between;align-items:center;'>";
        html += "    <div>";
        html += "      <span style='color:#fff;font-size:15px;font-weight:700;'>"
             +           g.nombre + "</span>";
        html += "      <span style='color:rgba(255,255,255,.75);font-size:12px;margin-left:12px;'>"
             +           tipoPred + " &bull; " + g.pisos + " piso(s) &bull; "
             +           capTotal + " lugar(es)</span>";
        html += "    </div>";
        html += "    <div style='display:flex;gap:8px;'>";
        html += "      <button class='btn btn-sm' style='background:rgba(255,255,255,.15);color:#fff;border:1px solid rgba(255,255,255,.4);font-size:11px;'"
             +           " onclick='nuevoEspacio(" + g.id + ",\"" + g.nombre + "\")' title='Agregar espacio'>"
             +           "<i class='fas fa-plus mr-1'></i>Espacio</button>";
        html += "      <button class='btn btn-sm' style='background:rgba(255,255,255,.2);color:#fff;border:none;'"
             +           " onclick='editEdificio(" + g.id + ")' title='Editar'>"
             +           "<i class='fas fa-edit'></i></button>";
        html += "      <button class='btn btn-sm' style='background:rgba(255,255,255,.2);color:#fff;border:none;'"
             +           " onclick='confirmDelete(" + g.id + ",\"" + g.nombre + "\")' title='Eliminar'>"
             +           "<i class='fas fa-trash'></i></button>";
        html += "    </div>";
        html += "  </div>";

        // Tabla de espacios
        html += "  <div style='padding:0;'>";
        if (g.filas.length === 0 || !g.filas[0].id_espacio) {
            html += "<p style='padding:20px;margin:0;color:#888;text-align:center;'>"
                 +      "Este edificio no tiene espacios registrados.</p>";
        } else {
            html += "  <table style='width:100%;border-collapse:collapse;font-size:13px;'>";
            html += "    <thead>";
            html += "      <tr style='background:#f5f0f1;border-bottom:2px solid #691C32;'>";
            html += "        <th style='padding:10px 16px;color:#691C32;font-weight:600;'>Oficina</th>";
            html += "        <th style='padding:10px 16px;color:#691C32;font-weight:600;'>Espacio</th>";
            html += "        <th style='padding:10px 16px;color:#691C32;font-weight:600;'>Solicitante</th>";
            html += "        <th style='padding:10px 16px;color:#691C32;font-weight:600;'>Matrícula</th>";
            html += "        <th style='padding:10px 16px;color:#691C32;font-weight:600;'>Programa</th>";
            html += "        <th style='padding:10px 16px;color:#691C32;font-weight:600;'>Grado en curso</th>";
            html += "        <th style='padding:10px 16px;color:#691C32;font-weight:600;text-align:center;'>Fecha inicio</th>";
            html += "        <th style='padding:10px 16px;color:#691C32;font-weight:600;text-align:center;'>Fecha término</th>";
            html += "        <th style='padding:10px 16px;color:#691C32;font-weight:600;text-align:center;'>Horario</th>";
            html += "        <th style='padding:10px 16px;color:#691C32;font-weight:600;text-align:center;'>Estado</th>";
            html += "        <th style='padding:10px 16px;color:#691C32;font-weight:600;text-align:center;'>Acciones</th>";
            html += "      </tr></thead><tbody>";

            $.each(g.filas, function (j, f) {
                var estKey = f.estado_visual || f.estado_actual || 'inactivo';
                var est    = estadoColores[estKey] || { bg: "#6c757d", label: estKey };
                var bg     = (j % 2 === 0) ? "#fff" : "#fafafa";
                html += "<tr style='background:" + bg + ";border-bottom:1px solid #ececec;'>";
                html += "  <td style='padding:10px 16px;'>" 
                     +       (f.numero_oficina || "—") + "</td>";
                html += "  <td style='padding:10px 16px;'>" + (f.nombre_espacio || "—") + "</td>";
                html += "  <td style='padding:10px 16px;'>" + (f.solicitante    || "—") + "</td>";
                 html += "  <td style='padding:10px 16px;'>" + (f.matricula      || "—") + "</td>";
                 html += "  <td style='padding:10px 16px;'>" + (f.programa_alumno || "—") + "</td>";
                 html += "  <td style='padding:10px 16px;'>" + (f.grado_en_curso  || "—") + "</td>";
                html += "  <td style='padding:10px 16px;text-align:center;color:#555;'>"
                     +       (f.asignacion_fecha_inicio || "—") + "</td>";
                html += "  <td style='padding:10px 16px;text-align:center;color:#555;'>"
                     +       (f.asignacion_fecha_fin   || "—") + "</td>";
                html += "  <td style='padding:10px 16px;text-align:center;color:#555;'>"
                     +       (f.asignacion_horario && f.asignacion_horario.trim() !== "-" ? f.asignacion_horario : "—") + "</td>";
                html += "  <td style='padding:8px 16px;text-align:center;'>"
                     +       "<span style='background:" + est.bg + ";color:#fff;padding:4px 12px;"
                     +       "border-radius:20px;font-size:11px;font-weight:600;white-space:nowrap;'>"
                     +       est.label + "</span></td>";
                html += "  <td style='padding:8px 16px;text-align:center;white-space:nowrap;'>"
                     +       "<button class='btn btn-sm mr-1' style='background:#1a1a2e;color:#fff;padding:3px 8px;' "
                     +           "onclick='editEspacio(" + f.id_espacio + ")' title='Editar'>"
                     +           "<i class='fas fa-edit'></i></button>"
                     +       "<button class='btn btn-sm' style='background:#691C32;color:#fff;padding:3px 8px;' "
                     +           "onclick='confirmDeleteEspacio(" + f.id_espacio + ",\"" + (f.nombre_espacio||'') + "\")' title='Eliminar'>"
                     +           "<i class='fas fa-trash'></i></button>"
                     +   "</td>";
                html += "</tr>";
            });
            html += "    </tbody></table>";
        }
        html += "  </div>";
        html += "</div>";
    });

    $("#contenedor-edificios").html(html);
}

function nuevoEdificio() {
    $("#form-edificio")[0].reset();
    $("#id_edificio_edit").val("");
    $("#modalEdificioLabel").text("Nuevo Edificio");
    $("#modalEdificio").modal("show");
}

function editEdificio(id) {
    $.ajax({
        url: "../../controller/edificios/controller_edificios.php",
        type: "POST",
        dataType: "JSON",
        data: { action: 2, id_edificio: id },
        success: function (v) {
            $("#id_edificio_edit").val(v.id_edificio);
            $("#modalEdificioLabel").text("Editar Edificio");
            $("#inp-nombre-ed").val(v.nombre_edificio);
            $("#inp-clave-ed").val(v.clave_edificio);
            $("#inp-pisos").val(v.num_pisos);
            $("#inp-desc-ed").val(v.descripcion);
            $("#inp-ubicacion").val(v.ubicacion_referencia);
            $("#modalEdificio").modal("show");
        }
    });
}

$("#form-edificio").submit(function (e) {
    e.preventDefault();
    var id = $("#id_edificio_edit").val();
    $.ajax({
        url: "../../controller/edificios/controller_edificios.php",
        type: "POST",
        dataType: "JSON",
        data: {
            action:              id ? 4 : 3,
            id_edificio:         id,
            nombre_edificio:     $("#inp-nombre-ed").val(),
            clave_edificio:      $("#inp-clave-ed").val(),
            num_pisos:           $("#inp-pisos").val(),
            descripcion:         $("#inp-desc-ed").val(),
            ubicacion_referencia:$("#inp-ubicacion").val()
        },
        success: function (res) {
            if (res.success) {
                $("#modalEdificio").modal("hide");
                loadEdificiosAgrupados();
                toastr.success(id ? "Edificio actualizado." : "Edificio registrado.");
            } else {
                toastr.error("Error al guardar. Verifique que la clave no esté duplicada.");
            }
        }
    });
});

function confirmDelete(id, nombre) {
    bootbox.confirm({
        title: "<h5>Eliminar edificio</h5>",
        message: "¿Desea eliminar el edificio <b>" + nombre + "</b>?",
        buttons: {
            cancel:  { label: "Cancelar", className: "btnCancel" },
            confirm: { label: "Eliminar",  className: "btn btn-danger" }
        },
        closeButton: false,
        callback: function (result) {
            if (result) {
                $.ajax({
                    url: "../../controller/edificios/controller_edificios.php",
                    type: "POST",
                    dataType: "JSON",
                    data: { action: 5, id_edificio: id },
                    success: function (res) {
                        if (res.success) { loadEdificiosAgrupados(); toastr.success("Edificio eliminado."); }
                        else toastr.error("No se pudo eliminar.");
                    }
                });
            }
        }
    });
}

// ── CRUD Espacios ──────────────────────────────────────────────────────────
var _CTRL_ESP = "../../controller/espacios/controller_espacios.php";

function agregarEquipoOtro() {
    $("#equipo-otro-container").toggle();
    if ($("#equipo-otro-container").is(":visible")) {
        $("#equipo-otro-input").focus();
    }
}

function confirmarOtroEquipo() {
    var texto = $("#equipo-otro-input").val().trim();
    if (!texto) {
        toastr.warning("Escribe el nombre del equipo");
        return;
    }
    var badge = "<span class='badge badge-info p-2 mr-2 mb-2' style='font-size:12px;'>"
              + texto + " <i class='fas fa-times ml-1' style='cursor:pointer;' onclick=\"$(this).parent().remove()\"></i>"
              + "</span>";
    $("#equipo-otros-lista").append(badge);
    $("#equipo-otro-input").val("");
    $("#equipo-otro-container").hide();
}

function limpiarEquipamiento() {
    $("#esp-proyector, #esp-ac, #esp-internet").prop("checked", false);
    $("#esp-internet").prop("checked", true);
    $("#equipo-otros-lista").html("");
    $("#equipo-otro-input").val("");
    $("#equipo-otro-container").hide();
}

function nuevoEspacio(idEdificio, nombreEdificio) {
    $("#form-espacio")[0].reset();
    $("#id_espacio_edit").val("");
    $("#id_edificio_espacio").val(idEdificio);
    limpiarEquipamiento();
    $("#modalEspacioLabel").text("Nuevo espacio — " + nombreEdificio);
    $("#modalEspacio").modal("show");
}

function editEspacio(id) {
    $.ajax({
        url: _CTRL_ESP, type: "POST", dataType: "JSON",
        data: { action: 2, id_espacio: id },
        success: function (v) {
            $("#id_espacio_edit").val(v.id_espacio);
            $("#id_edificio_espacio").val(v.id_edificio);
            $("#esp-nombre").val(v.nombre_espacio);
            $("#esp-oficina").val(v.numero_oficina || "");
            $("#esp-codigo").val(v.codigo_espacio);
            $("#esp-piso").val(v.piso);
            $("#esp-tipo").val(v.tipo_espacio);
            $("#esp-capacidad").val(v.capacidad);
            $("#esp-estado").val(v.estado_actual);
            $("#esp-descripcion").val(v.descripcion);
            $("#esp-fecha-inicio").val(v.fecha_inicio || "");
            $("#esp-fecha-termino").val(v.fecha_fin || "");
            $("#esp-horario").val(v.horario || "");
            limpiarEquipamiento();
            // Marcar checkboxes según valores guardados
            $("#esp-proyector").prop("checked", v.tiene_proyector == "1" || v.tiene_proyector == "t");
            $("#esp-ac").prop("checked", v.tiene_ac == "1" || v.tiene_ac == "t");
            $("#esp-internet").prop("checked", v.tiene_internet == "1" || v.tiene_internet == "t");
            // Cargar equipamiento adicional si existe
            if (v.equipamiento_otro) {
                var equipos = v.equipamiento_otro.split("||");
                $.each(equipos, function(i, equipo) {
                    if (equipo.trim()) {
                        var badge = "<span class='badge badge-info p-2 mr-2 mb-2' style='font-size:12px;'>"
                                  + equipo.trim() + " <i class='fas fa-times ml-1' style='cursor:pointer;' onclick=\"$(this).parent().remove()\"></i>"
                                  + "</span>";
                        $("#equipo-otros-lista").append(badge);
                    }
                });
            }
            $("#modalEspacioLabel").text("Editar espacio");
            $("#modalEspacio").modal("show");
        }
    });
}

$("#form-espacio").submit(function (e) {
    e.preventDefault();
    var id  = $("#id_espacio_edit").val();
    var act = id ? 4 : 3;
    // Recopilar equipamiento adicional
    // Auto-generar código si es nuevo espacio y campo está vacío
    if (!id && !$("#esp-codigo").val()) {
        $("#esp-codigo").val("ESP-" + Math.random().toString(36).substr(2, 6).toUpperCase());
    }
    var equipoOtro = [];
    $("#equipo-otros-lista span.badge").each(function() {
        var texto = $(this).text().trim();
        // Remover el icono 'x' del texto
        equipoOtro.push(texto.split(" ")[0] ? texto.substring(0, texto.length - 1).trim() : texto);
    });
    $.ajax({
        url: _CTRL_ESP, type: "POST", dataType: "JSON",
        data: {
            action:            act,
            id_espacio:        id,
            id_edificio:       $("#id_edificio_espacio").val(),
            numero_oficina:    $("#esp-oficina").val(),
            nombre_espacio:    $("#esp-nombre").val(),
            codigo_espacio:    $("#esp-codigo").val(),
            piso:              $("#esp-piso").val(),
            tipo_espacio:      $("#esp-tipo").val(),
            capacidad:         $("#esp-capacidad").val(),
            estado_actual:     $("#esp-estado").val(),
            descripcion:       $("#esp-descripcion").val(),
            fecha_inicio:      $("#esp-fecha-inicio").val(),
            fecha_fin:         $("#esp-fecha-termino").val(),
            horario:           $("#esp-horario").val(),
            tiene_proyector:   $("#esp-proyector").is(":checked") ? "1" : "0",
            tiene_ac:          $("#esp-ac").is(":checked") ? "1" : "0",
            tiene_internet:    $("#esp-internet").is(":checked") ? "1" : "0",
            equipamiento_otro: equipoOtro.join("||")
        },
        success: function (res) {
            if (res.success || res.id_espacio) {
                toastr.success(id ? "Espacio actualizado." : "Espacio registrado.");
                $("#modalEspacio").modal("hide");
                loadEdificiosAgrupados();
            } else {
                toastr.error("Error al guardar el espacio.");
            }
        }
    });
});

function confirmDeleteEspacio(id, nombre) {
    bootbox.confirm({
        title: "<h5>Eliminar espacio</h5>",
        message: "¿Eliminar el espacio <b>" + nombre + "</b>? Esta acción no se puede deshacer.",
        buttons: {
            cancel:  { label: "Cancelar", className: "btnCancel" },
            confirm: { label: "Eliminar",  className: "btn btn-danger" }
        },
        closeButton: false,
        callback: function (result) {
            if (!result) return;
            $.ajax({
                url: _CTRL_ESP, type: "POST", dataType: "JSON",
                data: { action: 5, id_espacio: id },
                success: function (res) {
                    if (res.success) {
                        toastr.success("Espacio eliminado.");
                        loadEdificiosAgrupados();
                    } else {
                        toastr.error("No se pudo eliminar el espacio.");
                    }
                }
            });
        }
    });
}

// ── Logout ──────────────────────────────────────────────────────────────────
$("#btnLogout").click(function () {
    bootbox.confirm({
        title: "<h4>Cerrar sesión</h4>",
        message: "<h5>¿Desea cerrar la sesión?</h5>",
        buttons: {
            cancel:  { label: "Cancelar", className: "btnCancel" },
            confirm: { label: "Aceptar",  className: "btn-success" }
        },
        closeButton: false,
        callback: function (result) {
            if (result) {
                $.ajax({
                    url: "../../controller/signin/controller_login.php",
                    type: "POST",
                    data: { action: 2 },
                    success: function () { location.href = "../../index.php"; }
                });
            }
        }
    });
});
