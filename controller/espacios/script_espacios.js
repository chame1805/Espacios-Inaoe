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
        data: { action: 1 },
        success: function (data) {
            var html = "";
            var count = 0;
            $.each(data, function (i, v) {
                count++;
                var estadoBadge = badgeEstado(v.estado_actual);
                html += "<tr>"
                    + "<td class='text-center'>" + v.codigo_espacio + "</td>"
                    + "<td>" + v.nombre_espacio + "</td>"
                    + "<td class='text-center'>" + v.nombre_edificio + "</td>"
                    + "<td class='text-center'>" + v.piso + "</td>"
                    + "<td class='text-center'>" + v.capacidad + "</td>"
                    + "<td class='text-center'>" + formatTipo(v.tipo_espacio) + "</td>"
                    + "<td class='text-center'>" + estadoBadge + "</td>"
                    + "<td class='text-center'>"
                        + (v.tiene_proyector == 't' ? '<i class="fas fa-check text-success"></i>' : '<i class="fas fa-times text-danger"></i>') + " / "
                        + (v.tiene_ac        == 't' ? '<i class="fas fa-check text-success"></i>' : '<i class="fas fa-times text-danger"></i>') + " / "
                        + (v.tiene_internet  == 't' ? '<i class="fas fa-check text-success"></i>' : '<i class="fas fa-times text-danger"></i>')
                    + "</td>"
                    + "<td class='text-center'>"
                        + "<button class='btn btn-sm btn-secondary mr-1' onclick='editEspacio(" + v.id_espacio + ")' title='Editar'><i class='fas fa-edit'></i></button>"
                        + "<button class='btn btn-sm btn-danger' onclick='confirmDelete(" + v.id_espacio + ", \"" + v.codigo_espacio + "\")' title='Eliminar'><i class='fas fa-trash'></i></button>"
                    + "</td>"
                    + "</tr>";
            });
            $("#count-espacios").text(count);
            $("#tabla-espacios tbody").html(html || "<tr><td colspan='9' class='text-center'>Sin registros</td></tr>");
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

function formatTipo(tipo) {
    var map = {
        "cubiculo":      "Cubículo",
        "aula":          "Aula",
        "laboratorio":   "Laboratorio",
        "auditorio":     "Auditorio",
        "sala_reuniones":"Sala de Reuniones",
        "biblioteca":    "Biblioteca",
        "otro":          "Otro"
    };
    return map[tipo] || tipo;
}

// ───── Nuevo espacio ─────
function nuevoEspacio() {
    $("#form-espacio")[0].reset();
    $("#id_espacio_edit").val("");
    $("#modalEspacioLabel").text("Nuevo Espacio");
    loadEdificios();
    $("#modalEspacio").modal("show");
}

// ───── Editar espacio ─────
function editEspacio(id) {
    $.ajax({
        url: "../../controller/espacios/controller_espacios.php",
        type: "POST",
        dataType: "JSON",
        data: { action: 2, id_espacio: id },
        success: function (v) {
            $("#id_espacio_edit").val(v.id_espacio);
            $("#modalEspacioLabel").text("Editar Espacio");
            loadEdificios();
            setTimeout(function () {
                $("#sel-edificio").val(v.id_edificio);
            }, 300);
            $("#inp-codigo").val(v.codigo_espacio);
            $("#inp-nombre").val(v.nombre_espacio);
            $("#inp-piso").val(v.piso);
            $("#inp-capacidad").val(v.capacidad);
            $("#sel-tipo").val(v.tipo_espacio);
            $("#sel-estado").val(v.estado_actual);
            $("#chk-proyector").prop("checked", v.tiene_proyector == 't');
            $("#chk-ac").prop("checked", v.tiene_ac == 't');
            $("#chk-internet").prop("checked", v.tiene_internet == 't');
            $("#inp-descripcion").val(v.descripcion);
            $("#modalEspacio").modal("show");
        }
    });
}

// ───── Guardar / Actualizar ─────
$("#form-espacio").submit(function (e) {
    e.preventDefault();
    var id = $("#id_espacio_edit").val();
    var action = id ? 4 : 3;
    var payload = {
        action:          action,
        id_espacio:      id,
        id_edificio:     $("#sel-edificio").val(),
        codigo_espacio:  $("#inp-codigo").val(),
        nombre_espacio:  $("#inp-nombre").val(),
        piso:            $("#inp-piso").val(),
        capacidad:       $("#inp-capacidad").val(),
        tipo_espacio:    $("#sel-tipo").val(),
        estado_actual:   $("#sel-estado").val(),
        tiene_proyector: $("#chk-proyector").is(":checked") ? "1" : "0",
        tiene_ac:        $("#chk-ac").is(":checked") ? "1" : "0",
        tiene_internet:  $("#chk-internet").is(":checked") ? "1" : "0",
        descripcion:     $("#inp-descripcion").val()
    };
    $.ajax({
        url: "../../controller/espacios/controller_espacios.php",
        type: "POST",
        dataType: "JSON",
        data: payload,
        success: function (res) {
            if (res.success) {
                $("#modalEspacio").modal("hide");
                loadEspacios();
                toastr.success(id ? "Espacio actualizado." : "Espacio registrado.");
            } else {
                toastr.error("Ocurrió un error. Verifique que el código no esté duplicado.");
            }
        }
    });
});

// ───── Eliminar ─────
function confirmDelete(id, codigo) {
    bootbox.confirm({
        title: "<h5>Eliminar espacio</h5>",
        message: "¿Desea eliminar el espacio <b>" + codigo + "</b>? Esta acción no se puede deshacer.",
        buttons: {
            cancel:  { label: "Cancelar", className: "btnCancel" },
            confirm: { label: "Eliminar",  className: "btn btn-danger" }
        },
        closeButton: false,
        callback: function (result) {
            if (result) {
                $.ajax({
                    url: "../../controller/espacios/controller_espacios.php",
                    type: "POST",
                    dataType: "JSON",
                    data: { action: 5, id_espacio: id },
                    success: function (res) {
                        if (res.success) {
                            loadEspacios();
                            toastr.success("Espacio eliminado.");
                        } else {
                            toastr.error("No se pudo eliminar.");
                        }
                    }
                });
            }
        }
    });
}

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
