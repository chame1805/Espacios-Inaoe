$(function () {
    $(".loader").fadeOut("slow");
    $("#info").removeClass("d-none");
    loadEdificios();
    loadEspacios();
});

function loadEspacios() {
    $.ajax({
        url: "../../controller/espacios/controller_espacios.php",
        type: "POST",
        dataType: "JSON",
        data: { action: 9 },
        success: function (data) {
            var html = "";
            var count = 0;
            var estadoMap = {
                aprobado:    { label: "Activa",      bg: "#28a745" },
                pendiente:   { label: "Pendiente",   bg: "#fd7e14" },
                en_revision: { label: "En revisión", bg: "#007bff" },
                rechazado:   { label: "Rechazado",   bg: "#dc3545" },
                completado:  { label: "Completado",  bg: "#6c757d" },
                cancelado:   { label: "Cancelado",   bg: "#6c757d" }
            };
            $.each(data, function (i, v) {
                count++;
                var est = estadoMap[v.estado] || { label: v.estado, bg: "#6c757d" };
                html += "<tr>"
                    + "<td class='text-center'>" + v.nombre_espacio + "</td>"
                    + "<td class='text-center'>" + v.usuario + "</td>"
                    + "<td class='text-center'>" + (v.horario || "—") + "</td>"
                    + "<td style='padding:0;'>"
                    +   "<div style='background:" + est.bg + ";color:#fff;text-align:center;"
                    +   "padding:12px 0;font-weight:600;font-size:13px;'>" + est.label + "</div>"
                    + "</td>"
                    + "</tr>";
            });
            $("#count-espacios").text(count);
            $("#tabla-espacios tbody").html(html || "<tr><td colspan='4' class='text-center'>Sin registros</td></tr>");
        }
    });
}

function loadEdificios() {
    $.ajax({
        url: "../../controller/espacios/controller_espacios.php",
        type: "POST",
        dataType: "JSON",
        data: { action: 7 },
        success: function (data) {
            var opts = "<option value=''>Seleccionar...</option>";
            $.each(data, function (i, v) {
                opts += "<option value='" + v.id_edificio + "'>" + v.nombre_edificio + "</option>";
            });
            $(".select-edificio").html(opts);
        }
    });
}

function badgeEstado(estado) {
    var map = {
        "disponible":    "<span class='badge badge-success'>Disponible</span>",
        "ocupado":       "<span class='badge badge-danger'>Ocupado</span>",
        "reservado":     "<span class='badge badge-warning'>Reservado</span>",
        "mantenimiento": "<span class='badge badge-secondary'>Mantenimiento</span>"
    };
    return map[estado] || estado;
}

// ───── Nueva Reservación ─────
function nuevaReservacion() {
    $("#form-espacio")[0].reset();

    // Cargar espacios disponibles
    $.ajax({
        url: "../../controller/asignaciones/controller_asignaciones.php",
        type: "POST", dataType: "JSON",
        data: { action: 6 },
        success: function (data) {
            var opts = "<option value=''>Seleccionar espacio...</option>";
            $.each(data, function (i, v) {
                opts += "<option value='" + v.id_espacio + "'>"
                     + v.codigo_espacio + " - " + v.nombre_espacio
                     + " (" + v.nombre_edificio + ")</option>";
            });
            $("#sel-espacio").html(opts);
        }
    });

    // Cargar usuarios
    $.ajax({
        url: "../../controller/asignaciones/controller_asignaciones.php",
        type: "POST", dataType: "JSON",
        data: { action: 5 },
        success: function (data) {
            var opts = "<option value=''>Seleccionar usuario...</option>";
            $.each(data, function (i, v) {
                opts += "<option value='" + v.id_usuario + "'>" + v.nombre_completo + "</option>";
            });
            $("#sel-usuario").html(opts);
        }
    });

    $("#modalEspacioLabel").text("Nueva Reservación");
    $("#modalEspacio").modal("show");
}

// ───── Guardar Reservación ─────
$("#form-espacio").submit(function (e) {
    e.preventDefault();
    var payload = {
        action:        3,
        id_espacio:    $("#sel-espacio").val(),
        id_usuario:    $("#sel-usuario").val(),
        id_aprobado_por: $("#sel-usuario").val(),
        fecha_inicio:  $("#inp-fecha-inicio").val(),
        fecha_fin:     $("#inp-fecha-fin").val(),
        horario_dias:  "",
        hora_inicio:   $("#inp-hora-inicio").val(),
        hora_fin:      $("#inp-hora-fin").val(),
        observaciones: $("#inp-observaciones").val()
    };
    $.ajax({
        url: "../../controller/asignaciones/controller_asignaciones.php",
        type: "POST", dataType: "JSON",
        data: payload,
        success: function (res) {
            if (res.success) {
                $("#modalEspacio").modal("hide");
                loadEspacios();
                toastr.success("Reservación registrada correctamente.");
            } else {
                toastr.error("Ocurrió un error al guardar la reservación.");
            }
        }
    });
});

// ───── Logout ─────
$("#btnLogout").click(function () {    bootbox.confirm({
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
