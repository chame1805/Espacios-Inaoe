$(function () {
    $(".loader").fadeOut("slow");
    $("#info").removeClass("d-none");
    loadEdificios();
});

function loadEdificios() {
    $.ajax({
        url: "../../controller/edificios/controller_edificios.php",
        type: "POST",
        dataType: "JSON",
        data: { action: 1 },
        success: function (data) {
            var html = "";
            var count = 0;
            $.each(data, function (i, v) {
                count++;
                html += "<tr>"
                    + "<td class='text-center'>" + v.clave_edificio + "</td>"
                    + "<td>" + v.nombre_edificio + "</td>"
                    + "<td class='text-center'>" + v.num_pisos + "</td>"
                    + "<td class='text-center'>" + v.total_espacios + "</td>"
                    + "<td>" + (v.descripcion || "—") + "</td>"
                    + "<td>" + (v.ubicacion_referencia || "—") + "</td>"
                    + "<td class='text-center'>"
                        + "<button class='btn btn-sm btn-secondary mr-1' onclick='editEdificio(" + v.id_edificio + ")' title='Editar'><i class='fas fa-edit'></i></button>"
                        + "<button class='btn btn-sm btn-danger' onclick='confirmDelete(" + v.id_edificio + ", \"" + v.nombre_edificio + "\")' title='Eliminar'><i class='fas fa-trash'></i></button>"
                    + "</td>"
                    + "</tr>";
            });
            $("#count-edificios").text(count);
            $("#tabla-edificios tbody").html(html || "<tr><td colspan='7' class='text-center'>Sin registros</td></tr>");
        }
    });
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
                loadEdificios();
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
                        if (res.success) { loadEdificios(); toastr.success("Edificio eliminado."); }
                        else toastr.error("No se pudo eliminar.");
                    }
                });
            }
        }
    });
}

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
