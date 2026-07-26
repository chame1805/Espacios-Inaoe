$(function () {
    $(".loader").fadeOut("slow");
    $("#info").removeClass("d-none");
    loadAsignaciones();
});

function loadAsignaciones() {
    $.ajax({
        url: "../../controller/asignaciones/controller_asignaciones.php",
        type: "POST",
        dataType: "JSON",
        data: { action: 1 },
        success: function (data) {
            var html   = "";
            var count  = 0;
            var hoy    = new Date().toISOString().split("T")[0];
            $.each(data, function (i, v) {
                count++;
                var estadoBadge = badgeEstado(v.estado_asignacion, v.vencida);
                var alertVence  = "";
                if (v.estado_asignacion === "aprobado" && !v.vencida) {
                    var diasRestantes = Math.ceil((new Date(v.fecha_fin) - new Date(hoy)) / 86400000);
                    if (diasRestantes <= 30) {
                        alertVence = " <span class='badge badge-warning' title='Vence pronto'><i class='fas fa-exclamation-triangle'></i> " + diasRestantes + " días</span>";
                    }
                }
                html += "<tr class='" + (v.vencida === "t" ? "table-secondary" : "") + "'>"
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
            });
            $("#count-asignaciones").text(count);
            $("#tabla-asignaciones tbody").html(html || "<tr><td colspan='8' class='text-center'>Sin registros</td></tr>");
        }
    });
}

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

// ───── Nueva asignación ─────
function nuevaAsignacion() {
    $("#form-asignacion")[0].reset();
    $("#modalAsignacionLabel").text("Nueva Asignación");
    $("#inp-finicio").val(new Date().toISOString().split("T")[0]);
    $("#inp-ffin").val('');
    $("#info-formula").hide().text('');
    loadSelectUsuarios();
    loadSelectEspacios();
    $("#modalAsignacion").modal("show");
}

function loadSelectUsuarios() {
    $.ajax({
        url: "../../controller/asignaciones/controller_asignaciones.php",
        type: "POST",
        dataType: "JSON",
        data: { action: 5 },
        success: function (data) {
            var opts = "<option value=''>Seleccionar usuario...</option>";
            $.each(data, function (i, v) {
                opts += "<option value='" + v.id_usuario + "'"
                     + " data-nivel='" + (v.nivel_academico || '') + "'"
                     + " data-ingreso='" + (v.fecha_ingreso || '') + "'>"
                     + v.nombre_completo + " — " + v.correo_institucional
                     + "</option>";
            });
            $("#sel-usuario").html(opts);
        }
    });
}

function recalcularFechasAsignacion() {
    var $opt        = $("#sel-usuario option:selected");
    var nivel       = String($opt.data("nivel")   || '').toLowerCase();
    var ingreso     = String($opt.data("ingreso")  || '');
    var hoy         = new Date().toISOString().split("T")[0];

    // fecha_inicio = hoy (solo lectura)
    $("#inp-finicio").val(hoy);

    // fecha_fin = fecha_ingreso + años según nivel
    if (!ingreso) { $("#inp-ffin").val(''); $("#info-formula").hide().text(''); return; }

    var years = (nivel === 'especialidad') ? 1 : ((nivel === 'maestria' || nivel === 'maestría') ? 3 : 5);
    var fecha = new Date(ingreso + 'T00:00:00');
    fecha.setFullYear(fecha.getFullYear() + years);
    var yyyy = fecha.getFullYear();
    var mm   = String(fecha.getMonth() + 1).padStart(2, '0');
    var dd   = String(fecha.getDate()).padStart(2, '0');
    $("#inp-ffin").val(yyyy + '-' + mm + '-' + dd);
    var nivelLabel = nivel === 'especialidad'
        ? 'Especialidad (1 año)'
        : ((nivel === 'maestria' || nivel === 'maestría') ? 'Maestría (3 años)' : 'Doctorado (5 años)');
    $("#info-formula")
        .show()
        .html('<i class="fas fa-info-circle mr-1"></i>'
            + '<strong>' + nivelLabel + '</strong>'
            + ' &nbsp;·&nbsp; Ingreso: <strong>' + formatFechaMX(ingreso) + '</strong>'
            + ' &nbsp;·&nbsp; Fecha límite: <strong>' + formatFechaMX(yyyy + '-' + mm + '-' + dd) + '</strong>');
}

$(document).on('change', '#sel-usuario', recalcularFechasAsignacion);

function loadSelectEspacios() {
    $.ajax({
        url: "../../controller/asignaciones/controller_asignaciones.php",
        type: "POST",
        dataType: "JSON",
        data: { action: 6 },
        success: function (data) {
            var opts = "<option value=''>Seleccionar espacio...</option>";
            $.each(data, function (i, v) {
                opts += "<option value='" + v.id_espacio + "'>[" + v.nombre_edificio + "] " + v.codigo_espacio + " — " + v.nombre_espacio + "</option>";
            });
            $("#sel-espacio").html(opts);
        }
    });
}

// ───── Ver detalle ─────
function verAsignacion(id) {
    $.ajax({
        url: "../../controller/asignaciones/controller_asignaciones.php",
        type: "POST",
        dataType: "JSON",
        data: { action: 2, id_asignacion: id },
        success: function (v) {
            var html = "<table class='table table-sm'>"
                + "<tr><th>Alumno</th><td>" + v.alumno + "</td></tr>"
                + "<tr><th>Espacio</th><td>" + v.codigo_espacio + " — " + v.nombre_espacio + "</td></tr>"
                + "<tr><th>Inicio</th><td>" + formatFechaMX(v.fecha_inicio) + "</td></tr>"
                + "<tr><th>Fin</th><td>" + formatFechaMX(v.fecha_fin) + "</td></tr>"
                + "<tr><th>Estado</th><td>" + v.estado_asignacion + "</td></tr>"
                + "<tr><th>Observaciones</th><td>" + (v.observaciones || "—") + "</td></tr>"
                + "</table>";
            bootbox.dialog({
                title: "Detalle de asignación #" + id,
                message: html,
                buttons: { ok: { label: "Cerrar", className: "btn-success" } }
            });
        }
    });
}

// ───── Cancelar asignación ─────
function cancelarAsignacion(id) {
    bootbox.confirm({
        title: "<h5>Cancelar asignación</h5>",
        message: "¿Desea cancelar la asignación #" + id + "? El espacio volverá a quedar disponible.",
        buttons: {
            cancel:  { label: "No", className: "btnCancel" },
            confirm: { label: "Sí, cancelar", className: "btn btn-danger" }
        },
        closeButton: false,
        callback: function (result) {
            if (result) {
                $.ajax({
                    url: "../../controller/asignaciones/controller_asignaciones.php",
                    type: "POST",
                    dataType: "JSON",
                    data: { action: 4, id_asignacion: id, estado: "cancelado" },
                    success: function (res) {
                        if (res.success) { loadAsignaciones(); toastr.success("Asignación cancelada."); }
                        else toastr.error("No se pudo cancelar.");
                    }
                });
            }
        }
    });
}

// ───── Guardar nueva asignación ─────
$("#form-asignacion").submit(function (e) {
    e.preventDefault();
    var fi = $("#inp-finicio").val();
    var ff = $("#inp-ffin").val();
    if (ff < fi) { toastr.warning("La fecha de fin no puede ser anterior a la de inicio."); return; }

    $.ajax({
        url: "../../controller/asignaciones/controller_asignaciones.php",
        type: "POST",
        dataType: "JSON",
        data: {
            action:         3,
            id_usuario:     $("#sel-usuario").val(),
            id_espacio:     $("#sel-espacio").val(),
            id_aprobado_por:$("#id_admin_session").val(),
            fecha_inicio:   fi,
            fecha_fin:      ff,
            horario_dias:   $("#inp-horario").val(),
            hora_inicio:    $("#inp-hinicio").val(),
            hora_fin:       $("#inp-hfin").val(),
            observaciones:  $("#inp-obs").val()
        },
        success: function (res) {
            if (res.success) {
                $("#modalAsignacion").modal("hide");
                loadAsignaciones();
                toastr.info("Solicitud creada. Ve al apartado de Solicitudes para aprobarla.", "", { timeOut: 5000 });
            } else {
                toastr.error(res.message || "Error al guardar. Verifique los datos.");
            }
        }
    });
});

// ───── Logout ─────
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
