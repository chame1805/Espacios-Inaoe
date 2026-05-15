var _CTRL_EDI = "../../controller/edificios/controller_edificios.php";
var _CTRL_OFI = "../../controller/oficinas/controller_oficinas.php";

var edificiosData = [];
var oficinasData  = [];

$(function () {
    // Disparar limpieza de vencimientos al cargar la página
    $.post(_CTRL_REP_ALU, { action: 16 });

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

// ─── Tabs ─────────────────────────────────────────────────────────────────────

function switchTab(tabId, btn) {
    $('.tab-panel').removeClass('active');
    $('.tab-btn').removeClass('active');
    $('#' + tabId).addClass('active');
    $(btn).addClass('active');
    if (tabId === 'tab-reporte' && _datosReporte.length === 0) {
        cargarReporteAlumnos();
    }
}

// ─── Reporte de Alumnos ───────────────────────────────────────────────────────

var _CTRL_REP_ALU  = '../../controller/espacios/controller_espacios.php';
var _datosReporte  = [];
var _periodoActivo = { id: null, nombre_periodo: '', anio: '' };

function abrirModalPeriodo() {
    // Reset del formulario
    var hoy = new Date();
    var mes = hoy.getMonth() + 1; // 1-12
    $('#per-nombre').val(mes <= 7 ? 'Enero-Julio' : 'Agosto-Diciembre');
    $('#per-anio').val(hoy.getFullYear());
    $('#per-activo').val('activo');
    $('#per-activo option[value="activo"]').prop('disabled', false); // resetear al abrir
    $('#per-lista-actual').hide();
    $('#per-lista-hr').hide();
    $('#per-alerta-encurso').hide();

    // Cargar periodos existentes para mostrarlos como referencia
    $.ajax({
        url: _CTRL_REP_ALU, type: 'POST', dataType: 'JSON',
        data: { action: 18 },
        success: function (periodos) {
            if (periodos && periodos.length > 0) {
                // Bloquear si existe cualquier periodo con activo=true (sea futuro o en curso)
                var enCurso = periodos.find(function(p) {
                    return p.activo === 't' || p.activo === true;
                });
                if (enCurso) {
                    var fechaFin = enCurso.fecha_fin
                        ? enCurso.fecha_fin.split('-').reverse().join('/') : '—';
                    $('#per-alerta-encurso-txt').text(
                        'Periodo activo: ' + enCurso.nombre_periodo + ' ' + enCurso.anio
                        + ' (termina el ' + fechaFin + '). Debe terminar ese periodo antes de poder activar otro.'
                    );
                    $('#per-alerta-encurso').show();
                    // Deshabilitar la opción "Activo" para que no pueda seleccionarse
                    $('#per-activo option[value="activo"]').prop('disabled', true);
                    $('#per-activo').val('inactivo');
                }

                var items = periodos.map(function (p) {
                    var esActivo  = (p.activo === 't'  || p.activo  === true);
                    var esProximo = (p.proximo === 't' || p.proximo === true);
                    var badge = esActivo
                        ? '<span class="badge badge-success ml-2">Activo</span>'
                        : esProximo
                            ? '<span class="badge ml-2" style="background:#fd7e14;color:#fff;">Próximo</span>'
                            : '<span class="badge badge-secondary ml-2">Inactivo</span>';
                    var fechas = (p.fecha_inicio && p.fecha_fin)
                        ? ' <small class="text-muted ml-1">'
                            + p.fecha_inicio.split('-').reverse().join('/') + ' → '
                            + p.fecha_fin.split('-').reverse().join('/') + '</small>'
                        : '';
                    return '<div class="d-flex align-items-center py-1" style="font-size:13px;">'
                        + '<i class="fas fa-calendar-check mr-2" style="color:#691C32;"></i>'
                        + '<strong>' + escHtml(p.nombre_periodo) + ' ' + p.anio + '</strong>'
                        + badge + fechas
                        + '</div>';
                }).join('');
                $('#per-lista-items').html(items);
                $('#per-lista-actual').show();
                $('#per-lista-hr').show();
            }
            $('#modalPeriodo').modal('show');
        },
        error: function () {
            $('#modalPeriodo').modal('show');
        }
    });
}

function cargarReporteAlumnos() {
    $('#tbody-reporte-alumnos').html(
        '<tr><td colspan="15" class="text-center py-3"><i class="fas fa-spinner fa-spin mr-2"></i>Cargando...</td></tr>'
    );
    $.ajax({
        url: _CTRL_REP_ALU, type: 'POST', dataType: 'JSON',
        data: { action: 13 },
        success: function (data) {
            _datosReporte = data || [];
            if (_datosReporte.length && _datosReporte[0].nombre_periodo) {
                _periodoActivo.nombre_periodo = _datosReporte[0].nombre_periodo;
                _periodoActivo.anio           = _datosReporte[0].periodo_anio;
                _periodoActivo.id             = _datosReporte[0].id_periodo;
                var label = _periodoActivo.nombre_periodo + ' ' + _periodoActivo.anio;
                $('#periodo-nombre-label').text(label);
                $('#periodo-info-bar').show();
            }
            renderReporteAlumnos(_datosReporte);
        },
        error: function () { toastr.error('Error al cargar el reporte de alumnos.'); }
    });
}

$('#form-periodo').on('submit', function (e) {
    e.preventDefault();
    var nombre = $('#per-nombre').val();
    var anio   = $('#per-anio').val();
    var activo = $('#per-activo').val();
    if (!nombre || !anio) { toastr.warning('Completa el periodo y el año.'); return; }
    if (activo === 'activo' && $('#per-activo option[value="activo"]').prop('disabled')) {
        toastr.error('Ya hay un periodo activo en curso. No puedes activar otro hasta que este termine.');
        return;
    }
    var $btn = $(this).find('button[type=submit]').prop('disabled', true);
    $.ajax({
        url: _CTRL_REP_ALU, type: 'POST', dataType: 'JSON',
        data: { action: 17, id_periodo: 0, nombre_periodo: nombre, anio: anio, activo: activo },
        success: function (r) {
            if (r && r.success) {
                toastr.success('Periodo registrado correctamente.');
                $('#modalPeriodo').modal('hide');
                _datosReporte = [];
                cargarReporteAlumnos();
            } else {
                toastr.error(r && r.error ? r.error : 'No se pudo registrar el periodo.');
            }
        },
        error: function () { toastr.error('Error al registrar periodo.'); },
        complete: function () { $btn.prop('disabled', false); }
    });
});

$('#rf-estatus, #rf-grado, #rf-estatus-est').on('change', function () {
    renderReporteAlumnos(_datosReporte);
});
$('#rf-buscar').on('keyup', function () {
    renderReporteAlumnos(_datosReporte);
});

function renderReporteAlumnos(data) {
    var filtEst    = $('#rf-estatus').val();
    var filtGrado  = $('#rf-grado').val().toLowerCase();
    var filtEstEst = $('#rf-estatus-est').val();
    var filtBuscar = $('#rf-buscar').val().toLowerCase().trim();

    var filtrados = data.filter(function (r) {
        if (filtEst    && r.estatus_asignacion !== filtEst) return false;
        if (filtEstEst && r.estatus_estudiante !== filtEstEst) return false;
        if (filtGrado) {
            var g = (r.grado || '').toLowerCase();
            if (filtGrado === 'maestria'  && g.indexOf('maestr') === -1) return false;
            if (filtGrado === 'doctorado' && g.indexOf('doctor') === -1) return false;
        }
        if (filtBuscar) {
            var h = ((r.nombre_completo || '') + ' ' + (r.matricula || '')).toLowerCase();
            if (h.indexOf(filtBuscar) === -1) return false;
        }
        return true;
    });

    $('#rep-cnt').text(filtrados.length);

    if (!filtrados.length) {
        $('#tbody-reporte-alumnos').html(
            '<tr><td colspan="15" class="text-center text-muted py-4">Sin registros</td></tr>'
        );
        return;
    }

    var html = '';
    $.each(filtrados, function (i, r) {
        var rowBg = i % 2 === 0 ? '#fff' : '#fafafa';

        var estadoBadge = r.estatus_asignacion === 'Asignado'
            ? '<span class="badge-asignado">Asignado</span>'
            : '<span class="badge-noasignado">No asignado</span>';

        var diasHtml = '—';
        if (r.dias_restantes_periodo !== null && r.dias_restantes_periodo !== '') {
            var d = parseInt(r.dias_restantes_periodo);
            var cls = d < 0 ? 'dias-rojo' : d <= 30 ? 'dias-naranja' : 'dias-verde';
            diasHtml = '<span class="' + cls + '">' + d + ' días</span>';
        }

        // verde = periodo activo | rojo = sin periodo activo
        var periodoHtml = r.nombre_periodo
            ? '<span class="periodo-si">' + escHtml(r.nombre_periodo) + ' ' + (r.periodo_anio || '') + '</span>'
            : '<span class="periodo-no">Sin periodo activo</span>';

        var gradoBadge = '';
        if (r.grado) {
            var g = r.grado.toLowerCase();
            if (g.indexOf('maestr') !== -1)
                gradoBadge = '<span class="badge" style="background:#003876;color:#fff;">Maestría</span>';
            else if (g.indexOf('doctor') !== -1)
                gradoBadge = '<span class="badge" style="background:#1a1a2e;color:#fff;">Doctorado</span>';
            else gradoBadge = r.grado;
        }

        var total = parseInt(r.total_renovaciones) || 0;
        var max   = parseInt(r.max_renovaciones)   || 0;
        var renovColor = total >= max ? '#dc3545' : total >= max * 0.8 ? '#fd7e14' : '#28a745';
        var renovHtml  = '<span style="font-weight:600;color:' + renovColor + ';">' + total + '/' + max + '</span>';

        var btnHistorial = '<button class="btn btn-sm" style="background:#691C32;color:#fff;padding:2px 8px;font-size:11px;" '
            + 'onclick="abrirHistorialPeriodos(' + r.id_usuario + ',\'' + escJs(r.nombre_completo) + '\')">'
            + '<i class="fas fa-history mr-1"></i>Periodos</button>';

        html += '<tr style="background:' + rowBg + ';border-bottom:1px solid #ececec;">'
            + rTd(r.nombre_completo)
            + rTd(estadoBadge)
            + rTd(r.espacio_codigo || '—')
            + rTd(r.matricula || '—')
            + rTd(r.programa  || '—')
            + rTd(gradoBadge  || '—')
            + rTd(r.fecha_ingreso || '—')
            + rTd(r.fecha_limite_academico   || '—')
            + rTd(r.fecha_asignacion_espacio || '—')
            + rTd(r.id_asignacion
                ? '<span class="editable-cell" title="Clic para registrar fecha de entrega" onclick="abrirEditAlumnoRep('
                    + r.id_usuario + ',\'' + escJs(r.nombre_completo) + '\',\''
                    + escJs(r.estatus_estudiante) + '\','
                    + (r.periodo_asistio === '1' ? 1 : 0) + ',\''
                    + escJs(r.fecha_entrega_llave || '') + '\','
                    + r.id_asignacion
                    + ', true)">'
                    + escHtml(r.fecha_entrega_llave || 'Sin registrar')
                    + ' <i class="fas fa-pencil-alt" style="font-size:10px;color:#aaa;"></i></span>'
                : (r.fecha_entrega_llave || '—')
              )
            + rTd(diasHtml)
            + rTd(periodoHtml)
            + rTd(renovHtml)
            + rTd('<span class="editable-cell" title="Clic para editar" onclick="abrirEditAlumnoRep('
                + r.id_usuario + ',\''
                + escJs(r.nombre_completo) + '\',\''
                + escJs(r.estatus_estudiante) + '\','
                + (r.periodo_asistio === '1' ? 1 : 0) + ',\''
                + escJs(r.fecha_entrega_llave || '') + '\','
                + (r.id_asignacion || 0)
                + ')">' + escHtml(r.estatus_estudiante || 'Activo') + ' <i class="fas fa-pencil-alt" style="font-size:10px;color:#aaa;"></i></span>')
            + rTd(btnHistorial)
            + '</tr>';
    });

    $('#tbody-reporte-alumnos').html(html);
}

function rTd(content) {
    return '<td style="padding:6px 10px;vertical-align:middle;">' + (content !== null && content !== undefined ? content : '—') + '</td>';
}
function escJs(s) { return String(s || '').replace(/\\/g,'\\\\').replace(/'/g,"\\'").replace(/"/g,'\\"'); }
function escHtml(s) {
    return String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function abrirEditAlumnoRep(idUsuario, nombre, estatusEst, periodoAsistio, fechaLlave, idAsig, focusLlave) {
    $('#rep-edit-id-usuario').val(idUsuario);
    $('#rep-edit-id-asignacion').val(idAsig);
    $('#rep-edit-nombre-label').text(nombre);
    $('#rep-edit-fecha-llave').val(fechaLlave || '');
    $('#modalEditAlumnoRep').modal('show');
    if (focusLlave) {
        $('#modalEditAlumnoRep').one('shown.bs.modal', function () {
            $('#rep-edit-fecha-llave').focus();
        });
    }
}

$('#form-edit-alumno-rep').on('submit', function (e) {
    e.preventDefault();
    var idAsig = parseInt($('#rep-edit-id-asignacion').val()) || 0;
    var $btn   = $(this).find('button[type=submit]').prop('disabled', true);

    if (idAsig <= 0) {
        toastr.warning('No hay asignación activa para este alumno.');
        $btn.prop('disabled', false);
        return;
    }

    $.ajax({
        url:      _CTRL_REP_ALU,
        type:     'POST',
        dataType: 'json',
        data: { action: 15, id_asignacion: idAsig, fecha_entrega_llave: $('#rep-edit-fecha-llave').val() },
        success: function (r) {
            if (r && r.success === false) {
                toastr.error(r.error || 'Error al guardar.');
            } else {
                toastr.success('Fecha de entrega de llave actualizada.');
                $('#modalEditAlumnoRep').modal('hide');
            }
        },
        error: function () {
            toastr.error('Error de conexión al guardar.');
        },
        complete: function () {
            $btn.prop('disabled', false);
            cargarReporteAlumnos();
        }
    });
});

function exportarReporteCSV() {
    var headers = ['Nombre','Estatus asignación','Espacio','Matrícula','Programa','Grado',
        'Ingreso','Límite académico','F. Asignación','F. Entrega llave',
        'Días rest. periodo','Periodo','Renovaciones','Estatus estudiante'];
    var rows = [headers.join(',')];
    $.each(_datosReporte, function (_, r) {
        var total = parseInt(r.total_renovaciones) || 0;
        var max   = parseInt(r.max_renovaciones)   || 0;
        rows.push([
            repCsv(r.nombre_completo), repCsv(r.estatus_asignacion), repCsv(r.espacio_codigo),
            repCsv(r.matricula), repCsv(r.programa), repCsv(r.grado), repCsv(r.fecha_ingreso),
            repCsv(r.fecha_limite_academico), repCsv(r.fecha_asignacion_espacio),
            repCsv(r.fecha_entrega_llave), repCsv(r.dias_restantes_periodo),
            repCsv(r.nombre_periodo ? (r.nombre_periodo + ' ' + r.periodo_anio) : 'Sin periodo activo'),
            repCsv(total + '/' + max), repCsv(r.estatus_estudiante)
        ].join(','));
    });
    var blob = new Blob(['\uFEFF' + rows.join('\n')], { type: 'text/csv;charset=utf-8;' });
    var a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'reporte_alumnos_' + new Date().toISOString().slice(0,10) + '.csv';
    document.body.appendChild(a); a.click(); document.body.removeChild(a);
}
function repCsv(v) { return '"' + String(v === null || v === undefined ? '' : v).replace(/"/g,'""') + '"'; }

// ─── Historial de periodos por alumno ─────────────────────────────────────────

function abrirHistorialPeriodos(idUsuario, nombreAlumno) {
    $('#hist-nombre-alumno').text(nombreAlumno);
    $('#tbody-historial-periodos').html(
        '<tr><td colspan="4" class="text-center py-3"><i class="fas fa-spinner fa-spin mr-2"></i>Cargando...</td></tr>'
    );
    $('#hist-resumen').text('');
    $('#modalHistorialPeriodos').modal('show');

    $.ajax({
        url: _CTRL_REP_ALU, type: 'POST', dataType: 'JSON',
        data: { action: 19, id_usuario: idUsuario },
        success: function (periodos) {
            if (!periodos || !periodos.length) {
                $('#tbody-historial-periodos').html(
                    '<tr><td colspan="4" class="text-center text-muted py-3">Sin periodos registrados en el sistema.</td></tr>'
                );
                $('#hist-resumen').text('No hay periodos registrados en el sistema.');
                return;
            }

            var totalRenovaciones = 0;
            var html = '';
            $.each(periodos, function (_, p) {
                var esActivo  = (p.activo  === 't' || p.activo  === true);
                var esProximo = (p.proximo === 't' || p.proximo === true);
                var renovo    = (p.asistio === 't' || p.asistio === true);
                if (renovo) totalRenovaciones++;

                var estadoPeriodoBadge = esActivo
                    ? '<span class="badge badge-success">Activo</span>'
                    : esProximo
                        ? '<span class="badge" style="background:#fd7e14;color:#fff;">Próximo</span>'
                        : '<span class="badge badge-secondary">Inactivo</span>';

                var renovoBadge = renovo
                    ? '<span style="background:#d4edda;color:#155724;padding:2px 10px;border-radius:4px;font-size:12px;font-weight:600;">Sí renovó</span>'
                    : '<span style="background:#f8d7da;color:#721c24;padding:2px 10px;border-radius:4px;font-size:12px;font-weight:600;">No renovó</span>';

                html += '<tr>'
                    + '<td><strong>' + escHtml(p.nombre_periodo) + '</strong></td>'
                    + '<td class="text-center">' + p.anio + '</td>'
                    + '<td class="text-center">' + estadoPeriodoBadge + '</td>'
                    + '<td class="text-center">' + renovoBadge + '</td>'
                    + '</tr>';
            });

            $('#tbody-historial-periodos').html(html);

            var total = periodos.length;
            var noRenovo = total - totalRenovaciones;
            var resumen = 'Renovó ' + totalRenovaciones + ' de ' + total + ' periodo(s).';
            if (noRenovo > 0) {
                resumen += ' No renovó en ' + noRenovo + ' periodo(s).';
            }
            $('#hist-resumen').html(
                '<i class="fas fa-chart-bar mr-2"></i>' + resumen
            );
        },
        error: function () {
            $('#tbody-historial-periodos').html(
                '<tr><td colspan="4" class="text-center text-danger py-3">Error al cargar historial.</td></tr>'
            );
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
