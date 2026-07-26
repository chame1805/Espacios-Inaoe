var _CTRL_ESP = "../../controller/espacios/controller_espacios.php";
var _CTRL_OFI = "../../controller/oficinas/controller_oficinas.php";

var idOficinaParam = parseInt(window.ID_OFICINA_PARAM || 0, 10);
var oficinasCache  = [];
var espaciosCache  = [];

$(function () {
    $(".loader").fadeOut("slow");
    $("#info").removeClass("d-none");

    loadOficinasMeta(function () {
        renderResumenOficina();
        loadEspacios();
    });

    $("#btnNuevoEspacio").on("click", function () {
        openModalEspacio();
    });

    $("#form-espacio").on("submit", function (e) {
        e.preventDefault();
        saveEspacio();
    });

    setInterval(function () {
        if ($('.modal.show').length === 0) loadEspacios();
    }, 30000);
});

function loadOficinasMeta(callback) {
    $.ajax({
        url: _CTRL_OFI,
        type: "POST",
        dataType: "JSON",
        data: { action: 1 },
        success: function (data) {
            oficinasCache = data || [];
            if (typeof callback === "function") callback();
        },
        error: function () {
            oficinasCache = [];
            if (typeof callback === "function") callback();
        }
    });
}

function renderResumenOficina() {
    if (!idOficinaParam) return;
    var oficina = oficinasCache.find(function (o) {
        return String(o.id_oficina) === String(idOficinaParam);
    });
    if (!oficina) return;

    $("#resumen-oficina")
        .html("<strong>Oficina:</strong> " + (oficina.codigo_oficina || "") + " - " + (oficina.nombre_oficina || "")
            + " &nbsp;|&nbsp; <strong>Edificio:</strong> " + (oficina.nombre_edificio || "")
            + " &nbsp;|&nbsp; <strong>Piso:</strong> " + (oficina.piso || 1)
            + " &nbsp;|&nbsp; <strong>Capacidad:</strong> " + (oficina.capacidad || 1))
        .show();
}

function loadEspacios() {
    $.ajax({
        url: _CTRL_ESP,
        type: "POST",
        dataType: "JSON",
        data: { action: 1 },
        success: function (data) {
            espaciosCache = Array.isArray(data) ? data : [];
            renderTabla(espaciosCache);
        },
        error: function () {
            $("#tabla-espacios tbody").html(
                "<tr><td colspan='12' class='text-center'>Error al cargar espacios</td></tr>"
            );
        }
    });
}

function renderTabla(data) {
    var rows = data;
    if (idOficinaParam) {
        rows = rows.filter(function (r) {
            return String(r.id_oficina) === String(idOficinaParam);
        });
    }

    if (!rows.length) {
        $("#tabla-espacios tbody").html(
            "<tr><td colspan='12' class='text-center'>Sin espacios registrados.</td></tr>"
        );
        return;
    }

    var html = "";

    $.each(rows, function (_, r) {
        var estado = r.estado_visual || r.estado_actual || "disponible";
        var estadoMap = {
            disponible:    "success",
            ocupado:       "danger",
            reservado:     "warning",
            mantenimiento: "secondary",
            inactivo:      "secondary"
        };

        html += "<tr>";
        html += "<td>" + (r.nombre_espacio || "") + "</td>";
        html += "<td><span class='badge badge-" + (estadoMap[estado] || "secondary") + "'>" + estado + "</span></td>";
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
    });

    $("#tabla-espacios tbody").html(html);
}

function openModalEspacio() {
    if (!idOficinaParam) {
        toastr.warning("Abre esta pantalla desde una oficina para crear espacios.");
        return;
    }

    var oficina = oficinasCache.find(function (o) {
        return String(o.id_oficina) === String(idOficinaParam);
    });

    if (!oficina) {
        toastr.error("No se encontró la oficina seleccionada.");
        return;
    }

    var capacidadMax = parseInt(oficina.capacidad) || 1;
    var espaciosActuales = espaciosCache.filter(function (e) {
        return String(e.id_oficina) === String(idOficinaParam);
    }).length;

    if (espaciosActuales >= capacidadMax) {
        toastr.warning("Esta oficina ya alcanzó su capacidad máxima de " + capacidadMax + " espacio(s).");
        return;
    }

    $("#form-espacio")[0].reset();
    $("#id_espacio_edit").val("");
    $("#id_edificio_fixed").val(oficina.id_edificio);
    $("#id_oficina_fixed").val(oficina.id_oficina);
    $("#esp-codigo").val("ESP-" + Date.now().toString().slice(-6));
    $("#esp-estado-sel").val("disponible");
    $("#esp-descripcion-inp").val("");

    $("#modalEspacioLabel").text("Nuevo Espacio (" + espaciosActuales + "/" + capacidadMax + " espacios)");
    $("#modalEspacio").modal("show");
}

function editEspacio(idEspacio) {
    $.ajax({
        url: _CTRL_ESP,
        type: "POST",
        dataType: "JSON",
        data: { action: 2, id_espacio: idEspacio },
        success: function (r) {
            if (!r || !r.id_espacio) {
                toastr.error("No se encontró el espacio.");
                return;
            }

            $("#id_espacio_edit").val(r.id_espacio);
            $("#id_edificio_fixed").val(r.id_edificio);
            $("#id_oficina_fixed").val(r.id_oficina);
            $("#esp-codigo").val(r.codigo_espacio || "");
            $("#esp-nombre").val(r.nombre_espacio || "");
            $("#esp-estado-sel").val(r.estado_actual || "disponible");
            $("#esp-descripcion-inp").val(r.descripcion || "");

            $("#modalEspacioLabel").text("Editar Espacio");
            $("#modalEspacio").modal("show");
        },
        error: function () {
            toastr.error("No se pudo cargar el espacio.");
        }
    });
}

function saveEspacio() {
    var idEspacio  = $("#id_espacio_edit").val();
    var idEdificio = $("#id_edificio_fixed").val();
    var idOficina  = $("#id_oficina_fixed").val();

    if (!idEdificio || !idOficina) {
        toastr.error("No se identificó la oficina destino.");
        return;
    }

    var oficina = oficinasCache.find(function (o) {
        return String(o.id_oficina) === String(idOficina);
    });

    var numeroOficina = oficina ? (oficina.codigo_oficina || "") : "";

    var payload = {
        action:         idEspacio ? 4 : 3,
        id_espacio:     idEspacio,
        id_edificio:    idEdificio,
        id_oficina:     idOficina,
        codigo_espacio: $("#esp-codigo").val() || ("ESP-" + Date.now().toString().slice(-6)),
        nombre_espacio: $("#esp-nombre").val().trim(),
        piso:           1,
        capacidad:      1,
        tipo_espacio:   "cubiculo",
        estado_actual:  $("#esp-estado-sel").val() || "disponible",
        descripcion:    $("#esp-descripcion-inp").val().trim(),
        numero_oficina: numeroOficina,
        tiene_proyector: 0,
        tiene_ac:        0,
        tiene_internet:  0,
        equipamiento_otro: ""
    };

    if (!payload.nombre_espacio) {
        toastr.warning("Ingresa el nombre del espacio.");
        return;
    }

    $.ajax({
        url: _CTRL_ESP,
        type: "POST",
        dataType: "JSON",
        data: payload,
        success: function (res) {
            if (res.success || res.id) {
                toastr.success(idEspacio ? "Espacio actualizado" : "Espacio creado");
                $("#modalEspacio").modal("hide");
                loadEspacios();
            } else {
                toastr.error(res.error || "No se pudo guardar el espacio");
            }
        },
        error: function () {
            toastr.error("Error al guardar espacio");
        }
    });
}

var _CTRL_ASIG = "../../controller/asignaciones/controller_asignaciones.php";

function quitarAlumno(idAsignacion, nombreAlumno) {
    bootbox.confirm({
        title: "Quitar alumno del espacio",
        message: "¿Deseas quitar a <strong>" + (nombreAlumno || "este alumno") + "</strong> del espacio? El espacio quedará disponible nuevamente.",
        buttons: {
            cancel:  { label: "Cancelar", className: "btnCancel" },
            confirm: { label: "Quitar alumno", className: "btn btn-danger" }
        },
        callback: function (ok) {
            if (!ok) return;
            $.ajax({
                url: _CTRL_ASIG,
                type: "POST",
                dataType: "JSON",
                data: { action: 4, id_asignacion: idAsignacion, estado: "cancelado" },
                success: function (res) {
                    if (res.success) {
                        toastr.success("Alumno removido del espacio.");
                        loadEspacios();
                    } else {
                        toastr.error("No se pudo quitar al alumno.");
                    }
                },
                error: function () {
                    toastr.error("Error al procesar la solicitud.");
                }
            });
        }
    });
}

// ── Asignar alumno a espacio ───────────────────────────────────────────────
var _CTRL_ASIG  = "../../controller/asignaciones/controller_asignaciones.php";
var _CTRL_SOL   = "../../controller/solicitudes/controller_solicitudes.php";
var alumnosCache  = [];
var periodosCache = [];

function resetAsignarAlumno() {
    $("#asig-buscar-alumno").val("");
    $("#asig-id-alumno").val("");
    $("#asig-lista-alumnos").hide().html("");
    $("#asig-alumno-seleccionado").hide().text("");
    $("#asig-id-periodo").val("");
    $("#asig-fecha-inicio").val("");
    $("#asig-fecha-fin").val("");
    $("#asig-observaciones").val("");
    $("#asig-info-formula").hide().html("");
}

function cargarPeriodosDisponiblesAsig() {
    $.ajax({
        url: _CTRL_SOL, type: "POST", dataType: "JSON",
        data: { action: 7 },
        success: function (data) {
            periodosCache = Array.isArray(data) ? data : [];
            var opts = '<option value="">— Seleccionar —</option>';
            $.each(periodosCache, function (i, p) {
                opts += '<option value="' + p.id + '">' + p.nombre_periodo + ' ' + p.anio + '</option>';
            });
            var hayPeriodos = periodosCache.length > 0;
            $("#asig-id-periodo").html(opts).prop("disabled", !hayPeriodos);
            $("#asig-periodo-vacio").toggleClass("d-none", hayPeriodos);
        }
    });
}

function aplicarFechas(nivel, ingreso) {
    if (!ingreso) {
        $("#asig-fecha-inicio").val("");
        $("#asig-fecha-fin").val("");
        $("#asig-info-formula").hide().html("");
        return;
    }
    var nivelLower = String(nivel).toLowerCase();
    var years = (nivelLower.indexOf("especialidad") !== -1) ? 1 : ((nivelLower.indexOf("maestr") !== -1) ? 3 : 5);
    var fechaFin = new Date(ingreso + "T00:00:00");
    fechaFin.setFullYear(fechaFin.getFullYear() + years);
    var fechaFinStr = fechaFin.getFullYear()
        + "-" + String(fechaFin.getMonth() + 1).padStart(2, "0")
        + "-" + String(fechaFin.getDate()).padStart(2, "0");

    $("#asig-fecha-inicio").val(ingreso);
    $("#asig-fecha-fin").val(fechaFinStr);
    var nivelLabel = years === 1 ? 'Especialidad (1 año)' : (years === 3 ? 'Maestría (3 años)' : 'Doctorado (5 años)');
    $("#asig-info-formula")
        .show()
        .html('<i class="fas fa-info-circle mr-1"></i>'
            + '<strong>' + nivelLabel + '</strong>'
            + ' &nbsp;·&nbsp; Ingreso: <strong>' + ingreso + '</strong>'
            + ' &nbsp;·&nbsp; Fecha límite: <strong>' + fechaFinStr + '</strong>');
}

function renderListaAlumnos(query) {
    var q = query.trim().toLowerCase();
    if (!q) {
        $("#asig-lista-alumnos").hide().html("");
        return;
    }

    var filtrados = alumnosCache.filter(function (v) {
        return (v.nombre_completo || "").toLowerCase().indexOf(q) !== -1
            || (v.matricula || "").toLowerCase().indexOf(q) !== -1
            || (v.correo_institucional || "").toLowerCase().indexOf(q) !== -1;
    });

    if (!filtrados.length) {
        $("#asig-lista-alumnos")
            .html('<div style="padding:10px 14px;color:#888;font-size:13px;">Sin resultados</div>')
            .show();
        return;
    }

    var html = "";
    $.each(filtrados, function (_, v) {
        var sub = v.matricula || v.correo_institucional || "";
        html += '<div class="asig-opt" style="padding:9px 14px;cursor:pointer;font-size:13px;'
              + 'border-bottom:1px solid #f0f0f0;"'
              + ' data-id="'      + v.id_usuario        + '"'
              + ' data-nivel="'   + (v.nivel_academico || "") + '"'
              + ' data-ingreso="' + (v.fecha_ingreso   || "") + '"'
              + ' data-nombre="'  + (v.nombre_completo || "").replace(/"/g, "&quot;") + '">'
              + '<strong>' + (v.nombre_completo || "") + '</strong>'
              + (sub ? ' <span style="color:#888;">(' + sub + ')</span>' : '')
              + '</div>';
    });
    $("#asig-lista-alumnos").html(html).show();
}

function abrirAsignarAlumno(idEspacio, nombreEspacio) {
    resetAsignarAlumno();
    $("#asig-id-espacio").val(idEspacio);
    $("#asig-nombre-espacio").val(nombreEspacio);

    if (alumnosCache.length === 0) {
        $("#asig-buscar-alumno").attr("placeholder", "Cargando alumnos...");
        $.ajax({
            url: _CTRL_ASIG, type: "POST", dataType: "JSON",
            data: { action: 5 },
            success: function (data) {
                alumnosCache = Array.isArray(data) ? data : [];
                $("#asig-buscar-alumno").attr("placeholder", "Buscar por nombre o matrícula...");
            },
            error: function () {
                $("#asig-buscar-alumno").attr("placeholder", "Error al cargar alumnos");
            }
        });
    }

    cargarPeriodosDisponiblesAsig();

    $("#modalAsignarAlumno").modal("show");
    setTimeout(function () { $("#asig-buscar-alumno").focus(); }, 400);
}

$(document).on("input", "#asig-buscar-alumno", function () {
    $("#asig-id-alumno").val("");
    $("#asig-alumno-seleccionado").hide().text("");
    aplicarFechas("", "");
    renderListaAlumnos($(this).val());
});

$(document).on("mouseenter", ".asig-opt", function () {
    $(this).css("background", "#f5f5f5");
}).on("mouseleave", ".asig-opt", function () {
    $(this).css("background", "");
});

$(document).on("click", ".asig-opt", function () {
    var id      = $(this).data("id");
    var nivel   = $(this).data("nivel");
    var ingreso = $(this).data("ingreso");
    var nombre  = $(this).data("nombre");

    $("#asig-id-alumno").val(id);
    $("#asig-buscar-alumno").val(nombre);
    $("#asig-lista-alumnos").hide().html("");
    $("#asig-alumno-seleccionado").text("✓ " + nombre).show();

    aplicarFechas(nivel, ingreso);
});

$(document).on("click", function (e) {
    if (!$(e.target).closest("#asig-buscar-alumno, #asig-lista-alumnos").length) {
        $("#asig-lista-alumnos").hide();
    }
});

$("#form-asignar-alumno").on("submit", function (e) {
    e.preventDefault();
    var idEspacio  = $("#asig-id-espacio").val();
    var idAlumno   = $("#asig-id-alumno").val();
    var idPeriodo   = $("#asig-id-periodo").val();
    var fechaInicio = $("#asig-fecha-inicio").val();
    var fechaFin    = $("#asig-fecha-fin").val();
    var obs         = $("#asig-observaciones").val();

    if (!idAlumno) {
        var busqueda = $("#asig-buscar-alumno").val().trim();
        toastr.warning(busqueda
            ? "Selecciona un alumno de la lista de resultados."
            : "Busca y selecciona un alumno.");
        $("#asig-buscar-alumno").focus();
        return;
    }
    if (!idPeriodo) {
        toastr.warning("Selecciona un periodo.");
        return;
    }
    if (!fechaInicio || !fechaFin) {
        toastr.warning("El alumno no tiene fecha de ingreso registrada. No se puede calcular el préstamo.");
        return;
    }

    var $btn = $(this).find("button[type=submit]");
    $btn.prop("disabled", true).text("Guardando...");

    $.ajax({
        url: _CTRL_ASIG, type: "POST", dataType: "JSON",
        data: {
            action:         3,
            id_usuario:     idAlumno,
            id_espacio:     idEspacio,
            id_periodo:     idPeriodo,
            id_aprobado_por: window.ID_ADMIN || 0,
            fecha_inicio:   fechaInicio,
            fecha_fin:      fechaFin,
            observaciones:  obs
        },
        success: function (res) {
            if (res && res.success) {
                toastr.success("Alumno asignado al espacio correctamente.");
                $("#modalAsignarAlumno").modal("hide");
                loadEspacios();
            } else {
                toastr.error((res && res.message) ? res.message : "No se pudo crear la asignación.");
            }
        },
        error: function () {
            toastr.error("Error al guardar la asignación.");
        },
        complete: function () {
            $btn.prop("disabled", false).html('<i class="fas fa-user-check mr-1"></i>Asignar');
        }
    });
});

// ── Eliminar Espacio ──────────────────────────────────────────
$("#btnEliminarEspacio").on("click", function () {
    var espacios = [];
    $("#tabla-espacios tbody tr").each(function () {
        var $tds = $(this).find("td");
        if ($tds.length < 2) return;
        var nombre = $tds.eq(0).text().trim();
        var $btn   = $(this).find("button[onclick^='editEspacio']");
        if (!nombre || !$btn.length) return;
        var match  = $btn.attr("onclick").match(/editEspacio\((\d+)\)/);
        if (match) espacios.push({ id: match[1], nombre: nombre });
    });

    if (!espacios.length) {
        toastr.warning("No hay espacios disponibles para eliminar.");
        return;
    }

    var opts = espacios.map(function (e) {
        return '<option value="' + e.id + '" data-nombre="' + e.nombre.replace(/"/g, '&quot;') + '">' + e.nombre + '</option>';
    }).join("");
    $("#del-espacio-sel").html(opts);

    var first = espacios[0];
    $("#del-espacio-nombre").text(first.nombre);
    $("#del-espacio-confirm").val("").trigger("input");
    $("#modalEliminarEspacio").modal("show");
});

$("#del-espacio-sel").on("change", function () {
    var nombre = $(this).find("option:selected").data("nombre") || "";
    $("#del-espacio-nombre").text(nombre);
    $("#del-espacio-confirm").val("").trigger("input");
});

$("#del-espacio-confirm").on("input", function () {
    var escrito  = $(this).val().trim();
    var esperado = $("#del-espacio-nombre").text().trim();
    $("#btnConfirmarEliminar").prop("disabled", escrito !== esperado);
});

$("#btnConfirmarEliminar").on("click", function () {
    var idEspacio = $("#del-espacio-sel").val();
    var $btn = $(this).prop("disabled", true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Eliminando...');
    $.ajax({
        url: _CTRL_ESP, type: "POST", dataType: "json",
        data: { action: 5, id_espacio: idEspacio },
        success: function (r) {
            if (r && r.success) {
                toastr.success("Espacio eliminado correctamente.");
                $("#modalEliminarEspacio").modal("hide");
                loadEspacios();
            } else {
                toastr.error(r && r.error ? r.error : "No se pudo eliminar el espacio.");
            }
        },
        error: function () { toastr.error("Error al eliminar el espacio."); },
        complete: function () {
            $btn.prop("disabled", false).html('<i class="fas fa-trash mr-1"></i> Eliminar');
        }
    });
});
// ──────────────────────────────────────────────────────────────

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