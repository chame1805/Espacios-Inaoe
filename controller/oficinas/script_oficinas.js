// Script para gestión de oficinas
var datosOficinas = [];
var _CTRL_ESP = "../../controller/espacios/controller_espacios.php";

$(function () {
    $(".loader").fadeOut("slow");
    $("#info").removeClass("d-none");
    loadOficinasAgrupadas();
    loadEdificiosSelect(null);
    $("#filtro-oficina").on("input", filtrarOficinas);
    $("#filtro-edificio-sel").on("change", filtrarOficinas);
    $("#form-espacio-oficina").on("submit", function (e) {
        e.preventDefault();
        saveEspacioOficina();
    });

    setInterval(function () {
        if ($('.modal.show').length === 0) loadOficinasAgrupadas();
    }, 30000);
});

function loadOficinasAgrupadas() {
    $.ajax({
        url: "../../controller/oficinas/controller_oficinas.php",
        type: "POST",
        dataType: "JSON",
        data: { action: 1 },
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

    $("#contenedor-oficinas").html(renderOficinasHtml(grupos));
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
                $("#inp-capacidad-of").val(data.capacidad || 1);
                $("#inp-desc-of").val(data.descripcion);
                $("#inp-responsable").val(data.responsable);
                $("#inp-telefono").val(data.telefono_oficina);
                $("#ofi-proyector").prop("checked", !!data.tiene_proyector);
                $("#ofi-internet").prop("checked", !!data.tiene_internet);
                $("#ofi-ac").prop("checked", !!data.tiene_ac);
                $("#ofi-otros").val(data.equipamiento_otro || "");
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
        capacidad: $("#inp-capacidad-of").val() || 1,
        descripcion: $("#inp-desc-of").val().trim(),
        responsable: $("#inp-responsable").val().trim(),
        telefono_oficina: $("#inp-telefono").val().trim(),
        tiene_proyector: $("#ofi-proyector").is(":checked"),
        tiene_internet: $("#ofi-internet").is(":checked"),
        tiene_ac: $("#ofi-ac").is(":checked"),
        equipamiento_otro: $("#ofi-otros").val().trim()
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
                    toastr.error(res.message || "Error al eliminar");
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
            $("#modal-espacios-body").html(renderModalEspaciosOficina(nombre_oficina, data));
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
            $("#inp-edificio").html(renderOpcionesEdificioOficina(data, selectedId));
            $("#filtro-edificio-sel").html(renderOpcionesFiltroEdificio(data));
            if (typeof callback === "function") callback();
        }
    });
}

function generarCodigoEspacio() {
    var seed = Date.now().toString().slice(-6);
    return "ESP-" + seed;
}

function nuevoEspacioDesdeOficina(idOficina, idEdificio, nombreOficina, nombreEdificio) {
    $("#form-espacio-oficina")[0].reset();
    $("#esp-id-oficina").val(idOficina);
    $("#esp-id-edificio").val(idEdificio);
    $("#esp-oficina-label").val(nombreOficina || "");
    $("#esp-edificio-label").val(nombreEdificio || "");
    $("#modalNuevoEspacioOficina").modal("show");
}

function saveEspacioOficina() {
    var idOficina = $("#esp-id-oficina").val();
    var idEdificio = $("#esp-id-edificio").val();
    var tipo = $("#esp-tipo").val();
    var codigo = generarCodigoEspacio();

    if (!idOficina || !idEdificio || !tipo) {
        toastr.warning("Completa los campos obligatorios");
        return;
    }

    var nombreAuto = (tipo.replace("_", " ").toUpperCase()) + " " + codigo;

    $.ajax({
        url: _CTRL_ESP,
        type: "POST",
        dataType: "JSON",
        data: {
            action: 3,
            id_edificio: idEdificio,
            id_oficina: idOficina,
            codigo_espacio: codigo,
            nombre_espacio: nombreAuto,
            piso: $("#esp-piso").val() || 1,
            capacidad: $("#esp-capacidad").val() || 1,
            tipo_espacio: tipo,
            estado_actual: $("#esp-estado").val() || "disponible",
            descripcion: $("#esp-descripcion").val().trim()
        },
        success: function (res) {
            if (res.success || res.id) {
                toastr.success("Espacio creado en la oficina");
                $("#modalNuevoEspacioOficina").modal("hide");
                loadOficinasAgrupadas();
            } else {
                toastr.error("No se pudo crear el espacio");
            }
        },
        error: function () {
            toastr.error("Error de conexión al crear espacio");
        }
    });
}
