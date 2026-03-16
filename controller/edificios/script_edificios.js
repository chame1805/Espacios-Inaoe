var datosTabla = [];
var _CTRL_EDI = "../../controller/edificios/controller_edificios.php";
var _CTRL_OFI = "../../controller/oficinas/controller_oficinas.php";
var _CTRL_ESP = "../../controller/espacios/controller_espacios.php";

$(function () {
    $(".loader").fadeOut("slow");
    $("#info").removeClass("d-none");

    loadTablaGeneral();

    $("#filtro-oficina").on("input", filtrarTabla);
    $("#filtro-edificio-sel").on("change", filtrarTabla);

    $("#form-espacio").on("submit", function (e) {
        e.preventDefault();
        saveEspacio();
    });
});

function loadTablaGeneral() {
    $.ajax({
        url: _CTRL_OFI,
        type: "POST",
        dataType: "JSON",
        data: { action: 7 },
        success: function (data) {
            datosTabla = Array.isArray(data) ? data : [];
            buildFiltroEdificio(datosTabla);
            renderTabla(datosTabla);
        },
        error: function () {
            $("#contenedor-edificios").html("<div class='alert alert-danger text-center'>No se pudo cargar la información.</div>");
        }
    });
}

function buildFiltroEdificio(data) {
    var mapa = {};
    $.each(data, function (_, row) {
        if (row.id_edificio && row.nombre_edificio) {
            mapa[row.id_edificio] = row.nombre_edificio;
        }
    });

    var html = "<option value=''>Todos los edificios</option>";
    Object.keys(mapa)
        .sort(function (a, b) { return mapa[a].localeCompare(mapa[b]); })
        .forEach(function (id) {
            html += "<option value='" + id + "'>" + mapa[id] + "</option>";
        });

    $("#filtro-edificio-sel").html(html);
}

function filtrarTabla() {
    renderTabla(datosTabla);
}

function renderTabla(data) {
    var buscar = ($("#filtro-oficina").val() || "").toLowerCase();
    var edificio = $("#filtro-edificio-sel").val();

    var rows = (data || []).filter(function (row) {
        if (edificio && String(row.id_edificio) !== String(edificio)) return false;

        if (!buscar) return true;
        var txt = [
            row.nombre_edificio || "",
            row.codigo_oficina || "",
            row.nombre_oficina || "",
            row.codigo_espacio || "",
            row.nombre_espacio || "",
            row.solicitante || "",
            row.matricula || ""
        ].join(" ").toLowerCase();

        return txt.indexOf(buscar) !== -1;
    });

    if (rows.length === 0) {
        $("#contenedor-edificios").html("<div class='alert alert-secondary text-center mt-3'>No se encontraron registros.</div>");
        return;
    }

    var html = "";
    html += "<div style='background:#fff;border:1px solid #e0e0e0;border-radius:8px;box-shadow:0 1px 4px rgba(0,0,0,.07);overflow:hidden;'>";
    html += "<table class='table table-sm table-hover mb-0' style='font-size:13px;'>";
    html += "<thead style='background:#f8f9fa;'><tr>";
    html += "<th>Edificio</th>";
    html += "<th>Oficina</th>";
    html += "<th style='text-align:center;'>Piso</th>";
    html += "<th style='text-align:center;'>Capacidad</th>";
    html += "<th>Espacio</th>";
    html += "<th>Nombre Alumno</th>";
    html += "<th>Matrícula</th>";
    html += "<th style='text-align:center;'>Fecha inicio</th>";
    html += "<th style='text-align:center;'>Fecha fin</th>";
    html += "<th style='text-align:center;'>Estado</th>";
    html += "</tr></thead><tbody>";

    $.each(rows, function (_, row) {
        var estado = row.estado_visual || row.estado_actual || "disponible";
        var estadoColor = {
            disponible: "#28a745",
            ocupado: "#e74c3c",
            mantenimiento: "#8B8000",
            reservado: "#fd7e14",
            inactivo: "#6c757d"
        };

        var ofiLabel = [row.codigo_oficina || "", row.nombre_oficina || ""].join(" - ").replace(/^ - | - $/g, "");
        var espLabel = row.codigo_espacio ? (row.codigo_espacio + " / " + (row.nombre_espacio || "—")) : "—";

        html += "<tr>";
        html += "<td><strong>" + (row.nombre_edificio || "-") + "</strong></td>";
        html += "<td>" + (ofiLabel || "-") + "</td>";
        html += "<td style='text-align:center;'>" + (row.piso || "-") + "</td>";
        html += "<td style='text-align:center;'>" + (row.capacidad_oficina || row.capacidad || 1) + "</td>";
        html += "<td>" + espLabel + "</td>";
        html += "<td>" + (row.solicitante || "—") + "</td>";
        html += "<td>" + (row.matricula || "—") + "</td>";
        html += "<td style='text-align:center;'>" + (row.asignacion_fecha_inicio || "—") + "</td>";
        html += "<td style='text-align:center;'>" + (row.asignacion_fecha_fin || "—") + "</td>";
        html += "<td style='text-align:center;'><span style='background:" + (estadoColor[estado] || "#6c757d") + ";color:#fff;padding:3px 10px;border-radius:20px;font-size:11px;'>" + estado + "</span></td>";
        html += "</tr>";
    });

    html += "</tbody></table></div>";
    $("#contenedor-edificios").html(html);
}

function abrirFormularioEspacio() {
    $("#form-espacio")[0].reset();
    $("#id_espacio_edit").val("");
    $("#esp-capacidad").val(1);
    $("#modalEspacioLabel").text("Nuevo Espacio");
    $("#modalEspacio").modal("show");
}

function normalizeText(value) {
    return String(value || "").trim().toLowerCase();
}

function resolveOrCreateEdificio(nombreEdificio, callback) {
    $.ajax({
        url: _CTRL_EDI,
        type: "POST",
        dataType: "JSON",
        data: { action: 1 },
        success: function (data) {
            var nombreNorm = normalizeText(nombreEdificio);
            var existe = (data || []).find(function (ed) {
                return normalizeText(ed.nombre_edificio) === nombreNorm;
            });

            if (existe) {
                callback({ id: existe.id_edificio }, null);
                return;
            }

            var clave = "E" + Date.now().toString().slice(-6);
            $.ajax({
                url: _CTRL_EDI,
                type: "POST",
                dataType: "JSON",
                data: {
                    action: 3,
                    nombre_edificio: nombreEdificio.trim(),
                    clave_edificio: clave,
                    num_pisos: 1,
                    descripcion: "",
                    ubicacion_referencia: ""
                },
                success: function (res) {
                    if (res.success && res.id) callback({ id: res.id }, null);
                    else callback(null, "No se pudo crear el edificio.");
                },
                error: function () { callback(null, "Error al crear edificio."); }
            });
        },
        error: function () { callback(null, "No se pudo consultar edificios."); }
    });
}

function resolveOrCreateOficina(idEdificio, nombreOficina, callback) {
    $.ajax({
        url: _CTRL_OFI,
        type: "POST",
        dataType: "JSON",
        data: { action: 6, id_edificio: idEdificio },
        success: function (data) {
            var nombreNorm = normalizeText(nombreOficina);
            var existe = (data || []).find(function (ofi) {
                return normalizeText(ofi.nombre_oficina) === nombreNorm;
            });

            if (existe) {
                callback({ id: existe.id_oficina, piso: parseInt(existe.piso || 1, 10) }, null);
                return;
            }

            var codigo = "OF-" + Date.now().toString().slice(-6);
            $.ajax({
                url: _CTRL_OFI,
                type: "POST",
                dataType: "JSON",
                data: {
                    action: 3,
                    id_edificio: idEdificio,
                    codigo_oficina: codigo,
                    nombre_oficina: nombreOficina.trim(),
                    piso: 1,
                    capacidad: 1,
                    descripcion: "",
                    responsable: "",
                    telefono_oficina: ""
                },
                success: function (res) {
                    if (res.success && res.id) callback({ id: res.id, piso: 1 }, null);
                    else callback(null, "No se pudo crear la oficina.");
                },
                error: function () { callback(null, "Error al crear oficina."); }
            });
        },
        error: function () { callback(null, "No se pudo consultar oficinas."); }
    });
}

function saveEspacio() {
    var nombreEdificio = $("#esp-edificio").val().trim();
    var nombreOficina = $("#esp-oficina").val().trim();
    var nombre = $("#esp-nombre").val().trim();
    var capacidad = $("#esp-capacidad").val();

    if (!nombreEdificio || !nombreOficina || !nombre || !capacidad) {
        toastr.warning("Completa nombre de espacio, edificio, oficina y capacidad");
        return;
    }

    resolveOrCreateEdificio(nombreEdificio, function (edificio, errorEdificio) {
        if (errorEdificio || !edificio) {
            toastr.error(errorEdificio || "No se pudo resolver el edificio");
            return;
        }

        resolveOrCreateOficina(edificio.id, nombreOficina, function (oficina, errorOficina) {
            if (errorOficina || !oficina) {
                toastr.error(errorOficina || "No se pudo resolver la oficina");
                return;
            }

            var codigo = "ESP-" + Date.now().toString().slice(-6);
            $.ajax({
                url: _CTRL_ESP,
                type: "POST",
                dataType: "JSON",
                data: {
                    action: 3,
                    id_edificio: edificio.id,
                    id_oficina: oficina.id,
                    codigo_espacio: codigo,
                    nombre_espacio: nombre,
                    piso: oficina.piso || 1,
                    capacidad: capacidad,
                    tipo_espacio: "cubiculo",
                    estado_actual: "disponible",
                    descripcion: ""
                },
                success: function (res) {
                    if (res.success || res.id) {
                        toastr.success("Espacio creado correctamente");
                        $("#modalEspacio").modal("hide");
                        loadTablaGeneral();
                    } else {
                        toastr.error("No se pudo guardar el espacio");
                    }
                },
                error: function () {
                    toastr.error("Error de conexión al guardar");
                }
            });
        });
    });
}

$("#btnLogout").click(function () {
    bootbox.confirm({
        title: "<h4>Cerrar sesión</h4>",
        message: "<h5>¿Desea cerrar la sesión?</h5>",
        buttons: {
            cancel: { label: "Cancelar", className: "btnCancel" },
            confirm: { label: "Aceptar", className: "btn-success" }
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
