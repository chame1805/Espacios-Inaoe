var _CTRL_ESP = "../../controller/espacios/controller_espacios.php";
var _CTRL_OFI = "../../controller/oficinas/controller_oficinas.php";

var idOficinaParam = parseInt(window.ID_OFICINA_PARAM || 0, 10);
var oficinasCache  = [];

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
            renderTabla(Array.isArray(data) ? data : []);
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
        html += "<td>" + (r.alumno_fecha_ingreso   || "—") + "</td>";
        html += "<td>" + (r.fecha_asignacion       || "—") + "</td>";
        html += "<td>" + (r.fecha_limite_prestamo  || "—") + "</td>";
        html += "<td>" + (r.fecha_entrega_llave    || "—") + "</td>";
        html += "<td>" + ((r.dias_restantes !== null && r.dias_restantes !== undefined) ? r.dias_restantes : "—") + "</td>";
        html += "<td>";
        html += "<button class='btn btn-sm btn-primary mr-1' onclick='editEspacio(" + r.id_espacio + ")'><i class='fas fa-edit'></i></button>";
        if (estado === 'disponible') {
            html += "<button class='btn btn-sm btn-success mr-1' onclick='abrirAsignarAlumno(" + r.id_espacio + ", \"" + (r.nombre_espacio || "").replace(/"/g, '') + "\")' title='Asignar alumno'><i class='fas fa-user-plus'></i></button>";
        }
        html += "<button class='btn btn-sm btn-danger' onclick='deleteEspacio(" + r.id_espacio + ")'><i class='fas fa-trash'></i></button>";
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

    $("#form-espacio")[0].reset();
    $("#id_espacio_edit").val("");

    var oficina = oficinasCache.find(function (o) {
        return String(o.id_oficina) === String(idOficinaParam);
    });

    if (!oficina) {
        toastr.error("No se encontró la oficina seleccionada.");
        return;
    }

    $("#id_edificio_fixed").val(oficina.id_edificio);
    $("#id_oficina_fixed").val(oficina.id_oficina);
    $("#esp-codigo").val("ESP-" + Date.now().toString().slice(-6));

    var oficina = oficinasCache.find(function (o) {
        return String(o.id_oficina) === String(idOficinaParam);
    });
    $("#esp-tipo-sel").val("cubiculo");
    $("#esp-estado-sel").val("disponible");
    $("#esp-piso-inp").val(oficina ? (oficina.piso || 1) : 1);
    $("#esp-capacidad-inp").val(1);
    $("#esp-descripcion-inp").val("");

    $("#modalEspacioLabel").text("Nuevo Espacio");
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
            $("#esp-tipo-sel").val(r.tipo_espacio      || "cubiculo");
            $("#esp-estado-sel").val(r.estado_actual   || "disponible");
            $("#esp-piso-inp").val(r.piso               || 1);
            $("#esp-capacidad-inp").val(r.capacidad     || 1);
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
        piso:           parseInt($("#esp-piso-inp").val())      || 1,
        capacidad:      parseInt($("#esp-capacidad-inp").val()) || 1,
        tipo_espacio:   $("#esp-tipo-sel").val()   || "cubiculo",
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

function deleteEspacio(idEspacio) {
    bootbox.confirm({
        title: "Eliminar espacio",
        message: "¿Deseas eliminar este espacio?",
        buttons: {
            cancel:  { label: "Cancelar", className: "btnCancel" },
            confirm: { label: "Eliminar", className: "btn btn-danger" }
        },
        callback: function (ok) {
            if (!ok) return;
            $.ajax({
                url: _CTRL_ESP,
                type: "POST",
                dataType: "JSON",
                data: { action: 5, id_espacio: idEspacio },
                success: function (res) {
                    if (res.success) {
                        toastr.success("Espacio eliminado");
                        loadEspacios();
                    } else {
                        toastr.error("No se pudo eliminar");
                    }
                }
            });
        }
    });
}

// ── Asignar alumno a espacio ───────────────────────────────────────────────
var _CTRL_ASIG = "../../controller/asignaciones/controller_asignaciones.php";

function abrirAsignarAlumno(idEspacio, nombreEspacio) {
    $("#asig-id-espacio").val(idEspacio);
    $("#asig-nombre-espacio").val(nombreEspacio);
    $("#asig-id-alumno").html('<option value="">Cargando...</option>');
    $("#asig-fecha-inicio").val("");
    $("#asig-fecha-fin").val("");
    $("#asig-observaciones").val("");
    $("#asig-info-formula").hide().html("");

    $.ajax({
        url: _CTRL_ASIG, type: "POST", dataType: "JSON",
        data: { action: 5 },
        success: function (data) {
            var opts = '<option value="">Seleccionar alumno...</option>';
            $.each(data, function (i, v) {
                opts += '<option value="' + v.id_usuario + '"'
                     + ' data-nivel="' + (v.nivel_academico || '') + '"'
                     + ' data-ingreso="' + (v.fecha_ingreso || '') + '">'
                     + v.nombre_completo + ' (' + (v.matricula || v.correo_institucional || '') + ')'
                     + '</option>';
            });
            $("#asig-id-alumno").html(opts);
        },
        error: function () {
            $("#asig-id-alumno").html('<option value="">Error al cargar alumnos</option>');
        }
    });

    $("#modalAsignarAlumno").modal("show");
}

$(document).on("change", "#asig-id-alumno", function () {
    var $opt    = $(this).find("option:selected");
    var nivel   = String($opt.data("nivel")   || "").toLowerCase();
    var ingreso = String($opt.data("ingreso")  || "");

    if (!ingreso) {
        $("#asig-fecha-inicio").val("");
        $("#asig-fecha-fin").val("");
        $("#asig-info-formula").hide().html("");
        return;
    }

    var years = (nivel === "maestria" || nivel === "maestría") ? 3 : 5;
    var fechaFin = new Date(ingreso + "T00:00:00");
    fechaFin.setFullYear(fechaFin.getFullYear() + years);
    var yyyy = fechaFin.getFullYear();
    var mm   = String(fechaFin.getMonth() + 1).padStart(2, "0");
    var dd   = String(fechaFin.getDate()).padStart(2, "0");
    var fechaFinStr = yyyy + "-" + mm + "-" + dd;

    $("#asig-fecha-inicio").val(ingreso);
    $("#asig-fecha-fin").val(fechaFinStr);
    $("#asig-info-formula")
        .show()
        .html('<i class="fas fa-info-circle mr-1"></i>'
            + '<strong>' + (years === 3 ? 'Maestría (3 años)' : 'Doctorado (5 años)') + '</strong>'
            + ' &nbsp;·&nbsp; Ingreso: <strong>' + ingreso + '</strong>'
            + ' &nbsp;·&nbsp; Fecha límite: <strong>' + fechaFinStr + '</strong>');
});

$("#form-asignar-alumno").on("submit", function (e) {
    e.preventDefault();
    var idEspacio  = $("#asig-id-espacio").val();
    var idAlumno   = $("#asig-id-alumno").val();
    var fechaInicio = $("#asig-fecha-inicio").val();
    var fechaFin    = $("#asig-fecha-fin").val();
    var obs         = $("#asig-observaciones").val();

    if (!idAlumno) {
        toastr.warning("Selecciona un alumno.");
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