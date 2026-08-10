var _CTRL_EDI = "../../controller/edificios/controller_edificios.php";
var _CTRL_OFI = "../../controller/oficinas/controller_oficinas.php";

var edificiosData = [];
var oficinasData  = [];

$(function () {
    loadJerarquia();

    setInterval(function () {
        if ($('.modal.show').length === 0) loadJerarquia();
    }, 30000);

    $("#form-edificio").on("submit", function (e) {
        e.preventDefault();
        saveEdificioSimple();
    });

    $("#form-oficina").on("submit", function (e) {
        e.preventDefault();
        saveOficinaSimple();
    });

    $(document).on("input", "#filtro-oficina", function () {
        renderJerarquia();
    });
});

// ─── carga principal ──────────────────────────────────────────────────────────

function loadJerarquia() {
    $.when(
        $.ajax({ url: _CTRL_EDI, type: "POST", dataType: "JSON", data: { action: 1 } }),
        $.ajax({ url: _CTRL_OFI, type: "POST", dataType: "JSON", data: { action: 1 } })
    ).done(function (edificiosRes, oficinasRes) {
        edificiosData = edificiosRes[0] || [];
        oficinasData  = oficinasRes[0]  || [];

        $(".loader").fadeOut("slow");
        $("#info").removeClass("d-none");

        renderJerarquia();
    }).fail(function () {
        $(".loader").fadeOut("slow");
        $("#info").removeClass("d-none");
        $("#contenedor-edificios").html(renderErrorCargaJerarquia());
    });
}

// ─── helpers ──────────────────────────────────────────────────────────────────

function parseBool(val) {
    return val === true || val === "t" || val === "1" || val === 1;
}

// ─── render ───────────────────────────────────────────────────────────────────

function renderJerarquia() {
    var filtro = ($("#filtro-oficina").val() || "").toLowerCase().trim();

    if (!edificiosData.length) {
        $("#contenedor-edificios").html(rowEdificiosVacio());
        return;
    }

    var entradas = [];
    $.each(edificiosData, function (_, edificio) {
        var oficinas = oficinasData.filter(function (ofi) {
            if (String(ofi.id_edificio) !== String(edificio.id_edificio)) return false;
            if (!filtro) return true;
            var codigo = (ofi.codigo_oficina || "").toLowerCase();
            var nombre = (ofi.nombre_oficina  || "").toLowerCase();
            return codigo.indexOf(filtro) !== -1 || nombre.indexOf(filtro) !== -1;
        });

        if (filtro && !oficinas.length) return;

        entradas.push({ edificio: edificio, oficinas: oficinas });
    });

    $("#contenedor-edificios").html(renderJerarquiaHtml(entradas));
}

// ─── modales edificio ─────────────────────────────────────────────────────────

function openModalEdificio() {
    $("#form-edificio")[0].reset();
    $("#ed-id-edit").val("");
    $("#modalEdificioLabel").text("Nuevo Edificio");
    $("#ed-pisos").val(1);
    $("#modalEdificio").modal("show");
}

function editEdificio(idEdificio) {
    $.ajax({
        url: _CTRL_EDI, type: "POST", dataType: "JSON",
        data: { action: 2, id_edificio: idEdificio },
        success: function (r) {
            if (!r || !r.id_edificio) { toastr.error("No se encontró el edificio."); return; }
            $("#ed-id-edit").val(r.id_edificio);
            $("#ed-nombre").val(r.nombre_edificio || "");
            $("#modalEdificioLabel").text("Editar Edificio");
            $("#modalEdificio").modal("show");
        },
        error: function () { toastr.error("Error al cargar el edificio."); }
    });
}

function saveEdificioSimple() {
    var idEdit = $("#ed-id-edit").val();
    var nombre = $("#ed-nombre").val().trim();
    if (!nombre) { toastr.warning("Ingresa el nombre del edificio"); return; }

    var clave = "ED" + Date.now().toString().slice(-6);

    var action = idEdit ? 4 : 3;
    var payload = {
        action:               action,
        nombre_edificio:      nombre,
        clave_edificio:       clave,
        num_pisos:            1,
        descripcion:          "",
        ubicacion_referencia: ""
    };
    if (idEdit) payload.id_edificio = idEdit;

    $.ajax({
        url: _CTRL_EDI, type: "POST", dataType: "JSON",
        data: payload,
        success: function (res) {
            if (res.success) {
                toastr.success(res.message || (idEdit ? "Edificio actualizado" : "Edificio creado correctamente"));
                $("#modalEdificio").modal("hide");
                loadJerarquia();
            } else {
                toastr.error(res.message || "No se pudo guardar el edificio");
            }
        },
        error: function () { toastr.error("Error de conexión al guardar edificio"); }
    });
}

// ─── modales oficina ──────────────────────────────────────────────────────────

function openModalOficina(idEdificio) {
    $("#form-oficina")[0].reset();
    $("#of-id-edit").val("");
    $("#of-id-edificio").val(idEdificio);
    $("#of-piso").val(1);
    $("#of-capacidad").val(1);
    $("#of-proyector, #of-internet, #of-ac").prop("checked", false);
    $("#modalOficinaLabel").text("Nueva Oficina");
    $("#modalOficina").modal("show");
}

function editOficina(idOficina) {
    $.ajax({
        url: _CTRL_OFI, type: "POST", dataType: "JSON",
        data: { action: 2, id_oficina: idOficina },
        success: function (r) {
            if (!r || !r.id_oficina) { toastr.error("No se encontró la oficina."); return; }
            $("#of-id-edit").val(r.id_oficina);
            $("#of-id-edificio").val(r.id_edificio);
            $("#of-numero").val(r.codigo_oficina || "");
            $("#of-piso").val(r.piso             || 1);
            $("#of-capacidad").val(r.capacidad   || 1);
            $("#of-proyector").prop("checked", r.tiene_proyector === "t" || r.tiene_proyector === true);
            $("#of-internet").prop("checked",  r.tiene_internet  === "t" || r.tiene_internet  === true);
            $("#of-ac").prop("checked",        r.tiene_ac        === "t" || r.tiene_ac        === true);
            $("#of-otros").val(r.equipamiento_otro || "");
            $("#modalOficinaLabel").text("Editar Oficina — " + (r.codigo_oficina || ""));
            $("#modalOficina").modal("show");
        },
        error: function () { toastr.error("Error al cargar la oficina."); }
    });
}

function saveOficinaSimple() {
    var idEdit     = $("#of-id-edit").val();
    var idEdificio = $("#of-id-edificio").val();
    var numero     = $("#of-numero").val().trim();
    var piso       = $("#of-piso").val();
    var capacidad  = $("#of-capacidad").val();

    if (!idEdificio || !numero || !piso || !capacidad) {
        toastr.warning("Completa número de oficina, piso y capacidad");
        return;
    }

    var action  = idEdit ? 4 : 3;
    var payload = {
        action:            action,
        id_edificio:       idEdificio,
        codigo_oficina:    numero,
        nombre_oficina:    "OFICINA " + numero,
        piso:              piso,
        capacidad:         capacidad,
        descripcion:       "",
        responsable:       "",
        telefono_oficina:  "",
        tiene_proyector:   $("#of-proyector").is(":checked"),
        tiene_internet:    $("#of-internet").is(":checked"),
        tiene_ac:          $("#of-ac").is(":checked"),
        equipamiento_otro: $("#of-otros").val().trim()
    };
    if (idEdit) payload.id_oficina = idEdit;

    $.ajax({
        url: _CTRL_OFI, type: "POST", dataType: "JSON",
        data: payload,
        success: function (res) {
            if (res.success) {
                toastr.success(idEdit ? "Oficina actualizada" : "Oficina creada correctamente");
                $("#modalOficina").modal("hide");
                loadJerarquia();
            } else {
                toastr.error(res.message || "No se pudo guardar la oficina");
            }
        },
        error: function () { toastr.error("Error de conexión al guardar oficina"); }
    });
}

// ─── eliminar ─────────────────────────────────────────────────────────────────

function deleteEdificio(idEdificio, nombreEdificio) {
    bootbox.confirm({
        title: "Eliminar edificio",
        message: mensajeConfirmarEliminarEdificio(nombreEdificio),
        buttons: {
            cancel:  { label: "Cancelar", className: "btnCancel" },
            confirm: { label: "Eliminar", className: "btn btn-danger" }
        },
        callback: function (ok) {
            if (!ok) return;
            $.ajax({
                url: _CTRL_EDI, type: "POST", dataType: "JSON",
                data: { action: 5, id_edificio: idEdificio },
                success: function (res) {
                    if (res.success) { toastr.success("Edificio eliminado"); loadJerarquia(); }
                    else             { toastr.error(res.message || "No se pudo eliminar el edificio"); }
                },
                error: function () { toastr.error("Error de conexión al eliminar edificio"); }
            });
        }
    });
}

function deleteOficina(idOficina, numero) {
    bootbox.confirm({
        title: "Eliminar oficina",
        message: mensajeConfirmarEliminarOficina(numero),
        buttons: {
            cancel:  { label: "Cancelar", className: "btnCancel" },
            confirm: { label: "Eliminar", className: "btn btn-danger" }
        },
        callback: function (ok) {
            if (!ok) return;
            $.ajax({
                url: _CTRL_OFI, type: "POST", dataType: "JSON",
                data: { action: 5, id_oficina: idOficina },
                success: function (res) {
                    if (res.success) { toastr.success("Oficina eliminada"); loadJerarquia(); }
                    else             { toastr.error(res.message || "No se pudo eliminar la oficina"); }
                },
                error: function () { toastr.error("Error de conexión al eliminar oficina"); }
            });
        }
    });
}

// ─── logout ───────────────────────────────────────────────────────────────────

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
