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
            var hoy = new Date().toISOString().split("T")[0];
            $("#count-asignaciones").text(data.length);
            $("#tabla-asignaciones tbody").html(renderTablaAsignaciones(data, hoy));
        }
    });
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
            $("#sel-usuario").html(renderOpcionesUsuarios(data));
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
        .html(renderInfoFormula(nivelLabel, ingreso, yyyy + '-' + mm + '-' + dd));
}

$(document).on('change', '#sel-usuario', recalcularFechasAsignacion);

function loadSelectEspacios() {
    $.ajax({
        url: "../../controller/asignaciones/controller_asignaciones.php",
        type: "POST",
        dataType: "JSON",
        data: { action: 6 },
        success: function (data) {
            $("#sel-espacio").html(renderOpcionesEspacios(data));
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
            bootbox.dialog({
                title: "Detalle de asignación #" + id,
                message: renderDetalleAsignacion(v),
                buttons: { ok: { label: "Cerrar", className: "btn-success" } }
            });
        }
    });
}

// ───── Cancelar asignación ─────
function cancelarAsignacion(id) {
    bootbox.confirm({
        title: tituloConfirmarCancelarAsignacion(),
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
        title: tituloConfirmarLogout(),
        message: mensajeConfirmarLogout(),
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
