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
        $("#contenedor-edificios").html(
            "<div class='alert alert-danger text-center'>" +
            "<i class='fas fa-exclamation-triangle mr-2'></i>" +
            "No se pudo cargar la información.</div>"
        );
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
        $("#contenedor-edificios").html(
            "<div class='alert alert-secondary text-center'>No hay edificios registrados.</div>"
        );
        return;
    }

    var html = "";
    var hayResultados = false;

    $.each(edificiosData, function (_, edificio) {
        var oficinas = oficinasData.filter(function (ofi) {
            if (String(ofi.id_edificio) !== String(edificio.id_edificio)) return false;
            if (!filtro) return true;
            var codigo = (ofi.codigo_oficina || "").toLowerCase();
            var nombre = (ofi.nombre_oficina  || "").toLowerCase();
            return codigo.indexOf(filtro) !== -1 || nombre.indexOf(filtro) !== -1;
        });

        if (filtro && !oficinas.length) return;

        hayResultados = true;

        html += "<div style='background:#fff;border:1px solid #e0e0e0;border-radius:8px;" +
                "box-shadow:0 1px 4px rgba(0,0,0,.07);margin-bottom:22px;overflow:hidden;'>";

        html += "<div style='background:#691C32;padding:14px 20px;display:flex;" +
                "justify-content:space-between;align-items:center;'>";
        html += "  <div>";
        html += "    <span style='color:#fff;font-size:15px;font-weight:700;'>" +
                (edificio.nombre_edificio || "") + "</span>";
        html += "    <span style='color:rgba(255,255,255,.75);font-size:12px;margin-left:12px;'>" +
                oficinas.length + " oficina(s)</span>";
        html += "  </div>";
        html += "  <div style='display:flex;gap:8px;'>";
        html += "    <button class='btn btn-sm' " +
                "style='background:rgba(255,255,255,.15);color:#fff;" +
                "border:1px solid rgba(255,255,255,.4);font-size:11px;' " +
                "onclick='openModalOficina(" + edificio.id_edificio + ")'>" +
                "<i class='fas fa-plus mr-1'></i>Oficina</button>";
        html += "    <button class='btn btn-sm' " +
                "style='background:rgba(255,255,255,.15);color:#fff;" +
                "border:1px solid rgba(255,255,255,.4);font-size:11px;' " +
                "onclick='editEdificio(" + edificio.id_edificio + ")'>" +
                "<i class='fas fa-edit'></i></button>";
        html += "    <button class='btn btn-sm' " +
                "style='background:rgba(255,255,255,.2);color:#fff;border:none;' " +
                "onclick='deleteEdificio(" + edificio.id_edificio + ",\"" +
                String(edificio.nombre_edificio || '').replace(/"/g, '&quot;').replace(/'/g, "\\'") +
                "\")'><i class='fas fa-trash'></i></button>";
        html += "  </div>";
        html += "</div>";

        if (!oficinas.length) {
            html += "<div style='padding:18px;color:#777;text-align:center;'>" +
                    "Este edificio aún no tiene oficinas.</div></div>";
            return;
        }

        html += "<table class='table table-sm table-hover mb-0' style='font-size:13px;'>";
        html += "<thead style='background:#f8f9fa;'><tr>";
        html += "<th>Número oficina</th>";
        html += "<th style='text-align:center;'>Piso</th>";
        html += "<th style='text-align:center;'>Capacidad</th>";
        html += "<th style='text-align:center;'>Espacios</th>";
        html += "<th style='text-align:center;'>Equipamiento</th>";
        html += "<th style='text-align:center;'>Acciones</th>";
        html += "</tr></thead><tbody>";

        $.each(oficinas, function (_, ofi) {
            var eq = [];
            if (parseBool(ofi.tiene_proyector)) eq.push("Proyector");
            if (parseBool(ofi.tiene_internet))  eq.push("Internet");
            if (parseBool(ofi.tiene_ac))        eq.push("A/C");
            if (ofi.equipamiento_otro && ofi.equipamiento_otro.trim() !== "") {
                eq.push(ofi.equipamiento_otro.trim());
            }

            html += "<tr>";
            html += "<td>" + (ofi.codigo_oficina || "-") + "</td>";
            html += "<td style='text-align:center;'>" + (ofi.piso      || 1) + "</td>";
            html += "<td style='text-align:center;'>" + (ofi.capacidad || 1) + "</td>";
            html += "<td style='text-align:center;'>" +
                    "<span style='background:#28a745;color:#fff;padding:2px 8px;" +
                    "border-radius:10px;font-size:11px;'>" +
                    (ofi.total_espacios || 0) + "</span></td>";
            html += "<td style='text-align:center;'>";
            if (eq.length) {
                $.each(eq, function (_, item) {
                    html += "<span style='background:#e9ecef;color:#495057;padding:2px 7px;" +
                            "border-radius:10px;font-size:11px;margin-right:3px;'>" +
                            item + "</span>";
                });
            } else {
                html += "<span style='color:#aaa;'>—</span>";
            }
            html += "</td>";
            html += "<td style='text-align:center;'>";
            html += "  <a class='btn btn-sm' style='background:#1a1a2e;color:#fff;padding:3px 8px;' " +
                    "href='../espacios/espacios.php?id_oficina=" + ofi.id_oficina + "'>" +
                    "<i class='fas fa-door-open mr-1'></i>Espacios</a>";
            html += "  <button class='btn btn-sm ml-1' style='background:#17a2b8;color:#fff;padding:3px 8px;' " +
                    "onclick='editOficina(" + ofi.id_oficina + ")' title='Editar oficina'>" +
                    "<i class='fas fa-edit'></i></button>";
            html += "  <button class='btn btn-sm ml-1' style='background:#691C32;color:#fff;padding:3px 8px;' " +
                    "onclick='deleteOficina(" + ofi.id_oficina + ",\"" +
                    String(ofi.codigo_oficina || '').replace(/"/g, '&quot;').replace(/'/g, "\\'") +
                    "\")'><i class='fas fa-trash'></i></button>";
            html += "</td>";
            html += "</tr>";
        });

        html += "</tbody></table></div>";
    });

    if (!hayResultados) {
        html = "<div class='alert alert-secondary text-center'>" +
               "<i class='fas fa-search mr-2'></i>" +
               "No se encontraron oficinas con ese criterio.</div>";
    }

    $("#contenedor-edificios").html(html);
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
        message: "¿Deseas eliminar el edificio <b>" + nombreEdificio + "</b>?",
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
        message: "¿Deseas eliminar la oficina <b>" + numero + "</b>?",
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
