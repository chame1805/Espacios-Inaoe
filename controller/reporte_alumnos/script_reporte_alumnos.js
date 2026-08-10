var _CTRL_REP_ALU  = '../../controller/reporte_alumnos/controller_reporte_alumnos.php';
var _datosReporte  = [];

$(function () {
    $.post(_CTRL_REP_ALU, { action: 16 });

    $(".loader").fadeOut("slow");
    $("#info").removeClass("d-none");

    cargarReporteAlumnos();

    $("#form-edit-alumno-rep").on("submit", submitEditAlumnoRep);
    $('#rf-estatus, #rf-grado, #rf-estatus-est').on('change', function () {
        renderReporteAlumnos(_datosReporte);
    });
    $('#rf-buscar').on('keyup', function () {
        renderReporteAlumnos(_datosReporte);
    });
    $('.periodo-slot-anio').on('change', function () {
        guardarPeriodoSlot($(this).data('slot'));
    });
});

// Rellena el año de un slot sin pisar lo que el usuario esté escribiendo en ese momento.
function llenarAnioSiNoTieneFoco(slot, anio) {
    var $anio = $('.periodo-slot-anio[data-slot="' + slot + '"]');
    if (!$anio.is(':focus')) $anio.val(anio || '');
}

// Guarda el año de la columna "Enero-Julio" (slot=activo) o "Agosto-Diciembre" (slot=proximo).
// El nombre queda fijo por columna, solo el año se captura a mano.
function guardarPeriodoSlot(slot) {
    var anio = $('.periodo-slot-anio[data-slot="' + slot + '"]').val();
    if (!anio) { toastr.warning('Ingresa el año del periodo.'); return; }

    $.ajax({
        url: _CTRL_REP_ALU, type: 'POST', dataType: 'JSON',
        data: { action: 17, slot: slot, anio: anio },
        success: function (r) {
            if (r && r.success) {
                toastr.success('Periodo actualizado.');
                cargarReporteAlumnos(false);
            } else {
                toastr.error(r && r.error ? r.error : 'No se pudo actualizar el periodo.');
                cargarReporteAlumnos(false);
            }
        },
        error: function () { toastr.error('Error al actualizar el periodo.'); }
    });
}

// Pone el foco en el campo de año para corregirlo (el propio input ya es editable,
// esto solo hace más visible la acción desde el menú de tres puntos).
function editarPeriodoSlot(slot) {
    $('.periodo-slot-anio[data-slot="' + slot + '"]').focus().select();
}

// Refleja en el botón si el periodo de esa columna está habilitado para registro/renovación.
function pintarBotonHabilitado(slot, habilitado) {
    var $btn = $('.btn-periodo-toggle[data-slot="' + slot + '"]');
    $btn.data('habilitado', habilitado ? '1' : '0');
    $btn.toggleClass('is-on', !!habilitado).toggleClass('is-off', !habilitado);
    $btn.text(habilitado ? 'Desactivar periodo' : 'Activar periodo');
}

// Único interruptor que decide si el periodo de esa columna aparece como opción al
// solicitar/renovar espacio — ya no depende de fechas, solo de esta acción del admin.
// Solo un periodo puede estar activo a la vez: al activar uno, el otro se desactiva solo
// (por eso siempre se recarga el reporte para reflejar el estado real de ambas columnas).
function togglePeriodoHabilitado(slot) {
    var $btn = $('.btn-periodo-toggle[data-slot="' + slot + '"]');
    var habilitadoActual = $btn.data('habilitado') === '1';
    var nuevoValor = habilitadoActual ? 0 : 1;

    $.ajax({
        url: _CTRL_REP_ALU, type: 'POST', dataType: 'JSON',
        data: { action: 22, slot: slot, habilitado: nuevoValor },
        success: function (r) {
            if (r && r.success) {
                toastr.success(nuevoValor === 1 ? 'Periodo activado para registro/renovación.' : 'Periodo desactivado.');
                cargarReporteAlumnos(false);
            } else {
                toastr.error(r && r.error ? r.error : 'No se pudo cambiar el estado del periodo.');
            }
        },
        error: function () { toastr.error('Error de conexión al cambiar el estado del periodo.'); }
    });
}

// Borra el periodo de esa columna por si se metió un año equivocado. También borra
// la asistencia ya registrada de los alumnos en ese periodo (alumno_periodos).
function eliminarPeriodoSlot(slot) {
    var label = slot === 'proximo' ? 'Agosto-Diciembre' : 'Enero-Julio';
    bootbox.confirm({
        title: tituloConfirmarEliminarPeriodo(),
        message: mensajeConfirmarEliminarPeriodo(label),
        buttons: {
            cancel:  { label: 'No', className: 'btnCancel' },
            confirm: { label: 'Sí, eliminar', className: 'btn btn-danger' }
        },
        closeButton: false,
        callback: function (result) {
            if (!result) return;
            $.ajax({
                url: _CTRL_REP_ALU, type: 'POST', dataType: 'JSON',
                data: { action: 18, slot: slot },
                success: function (r) {
                    if (r && r.success) {
                        toastr.success('Periodo eliminado.');
                        $('.periodo-slot-anio[data-slot="' + slot + '"]').val('');
                        cargarReporteAlumnos(false);
                    } else {
                        toastr.error(r && r.error ? r.error : 'No se pudo eliminar el periodo.');
                    }
                },
                error: function () { toastr.error('Error de conexión al eliminar el periodo.'); }
            });
        }
    });
}

// mostrarSpinner=false evita el parpadeo de "Cargando..." cuando ya hay datos en pantalla
// (por ejemplo tras marcar Sí/No o editar un año) — solo se usa en la carga inicial.
function cargarReporteAlumnos(mostrarSpinner) {
    if (mostrarSpinner !== false) {
        $('#tbody-reporte-alumnos').html(rowReporteCargando());
    }
    $.ajax({
        url: _CTRL_REP_ALU, type: 'POST', dataType: 'JSON',
        data: { action: 13 },
        success: function (data) {
            _datosReporte = data || [];
            if (_datosReporte.length) {
                var r0 = _datosReporte[0];
                llenarAnioSiNoTieneFoco('activo',  r0.periodo_activo_anio);
                llenarAnioSiNoTieneFoco('proximo', r0.periodo_proximo_anio);
                pintarBotonHabilitado('activo',  r0.periodo_activo_habilitado  === true || r0.periodo_activo_habilitado  === '1' || r0.periodo_activo_habilitado  === 't');
                pintarBotonHabilitado('proximo', r0.periodo_proximo_habilitado === true || r0.periodo_proximo_habilitado === '1' || r0.periodo_proximo_habilitado === 't');
                if (r0.periodo_activo_nombre) {
                    $('#periodo-nombre-label').text(r0.periodo_activo_nombre + ' ' + r0.periodo_activo_anio);
                    $('#periodo-info-bar').show();
                }
            } else {
                pintarBotonHabilitado('activo', false);
                pintarBotonHabilitado('proximo', false);
            }
            renderReporteAlumnos(_datosReporte);
        },
        error: function () { toastr.error('Error al cargar el reporte de alumnos.'); }
    });
}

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
    $('#tbody-reporte-alumnos').html(renderTablaReporteAlumnos(filtrados));
}

function toggleAsistioPeriodo(idUsuario, idPeriodo, nuevoValor) {
    $.ajax({
        url: _CTRL_REP_ALU, type: 'POST', dataType: 'JSON',
        data: { action: 20, id_usuario: idUsuario, id_periodo: idPeriodo, asistio: nuevoValor },
        success: function (r) {
            if (r && r.success) {
                cargarReporteAlumnos(false);
            } else {
                toastr.error(r && r.error ? r.error : 'No se pudo actualizar el periodo.');
            }
        },
        error: function () { toastr.error('Error de conexión al actualizar el periodo.'); }
    });
}

function abrirEditAlumnoRep(idUsuario, nombre, estatusActual, idAsig, fechaAsignacion, fechaLlave, modo) {
    modo = modo || 'estatus';
    $('#rep-edit-id-usuario').val(idUsuario);
    $('#rep-edit-id-asignacion').val(idAsig || 0);
    $('#rep-edit-modo').val(modo);
    $('#rep-edit-nombre-label').text(nombre);
    $('#rep-edit-estatus').val(estatusActual || 'Activo');
    $('#rep-edit-fecha-asignacion').val(fechaAsignacion || '');
    $('#rep-edit-fecha-llave').val(fechaLlave || '');

    // Cada columna solo edita su propio dato: se muestra únicamente el campo que corresponde al modo.
    var titulos = {
        estatus:           'Editar estatus del estudiante',
        fecha_asignacion:  'Editar fecha de asignación de espacio',
        fecha_llave:       'Editar fecha de entrega de llave'
    };
    $('#rep-edit-modal-title').text(titulos[modo] || 'Editar datos del alumno');
    $('#rep-edit-estatus-wrap').toggle(modo === 'estatus');
    $('#rep-edit-fecha-asignacion-wrap').toggle(modo === 'fecha_asignacion' && !!idAsig);
    $('#rep-edit-fecha-llave-wrap').toggle(modo === 'fecha_llave' && !!idAsig);

    $('#modalEditAlumnoRep').modal('show');
}

function submitEditAlumnoRep(e) {
    e.preventDefault();
    var idUsuario = parseInt($('#rep-edit-id-usuario').val()) || 0;
    var idAsig     = parseInt($('#rep-edit-id-asignacion').val()) || 0;
    var modo       = $('#rep-edit-modo').val() || 'estatus';
    var $btn       = $('#form-edit-alumno-rep').find('button[type=submit]').prop('disabled', true);

    function terminar() {
        $btn.prop('disabled', false);
        cargarReporteAlumnos(false);
    }

    // Cada modo guarda únicamente el dato de su propia columna, sin tocar los otros dos.
    if (modo === 'fecha_asignacion') {
        $.ajax({
            url: _CTRL_REP_ALU, type: 'POST', dataType: 'json',
            data: { action: 21, id_asignacion: idAsig, fecha_inicio: $('#rep-edit-fecha-asignacion').val() },
            success: function (r) {
                if (r && r.success === false) {
                    toastr.error(r.error || 'No se pudo guardar la fecha de asignación.');
                } else {
                    toastr.success('Fecha de asignación actualizada.');
                    $('#modalEditAlumnoRep').modal('hide');
                }
            },
            error: function () { toastr.error('Error de conexión al guardar la fecha de asignación.'); },
            complete: terminar
        });
        return;
    }

    if (modo === 'fecha_llave') {
        $.ajax({
            url: _CTRL_REP_ALU, type: 'POST', dataType: 'json',
            data: { action: 15, id_asignacion: idAsig, fecha_entrega_llave: $('#rep-edit-fecha-llave').val() },
            success: function (r) {
                if (r && r.success === false) {
                    toastr.error(r.error || 'No se pudo guardar la fecha de entrega de llave.');
                } else {
                    toastr.success('Fecha de entrega de llave actualizada.');
                    $('#modalEditAlumnoRep').modal('hide');
                }
            },
            error: function () { toastr.error('Error de conexión al guardar la fecha de entrega de llave.'); },
            complete: terminar
        });
        return;
    }

    // modo === 'estatus'
    $.ajax({
        url: _CTRL_REP_ALU, type: 'POST', dataType: 'json',
        data: { action: 14, id_usuario: idUsuario, estatus_estudiante: $('#rep-edit-estatus').val() },
        success: function (r) {
            if (r && r.success === false) {
                toastr.error(r.error || 'No se pudo guardar el estatus.');
            } else {
                toastr.success('Estatus del alumno actualizado.');
                $('#modalEditAlumnoRep').modal('hide');
            }
        },
        error: function () { toastr.error('Error de conexión al guardar.'); },
        complete: terminar
    });
}

function exportarReporteCSV() {
    var labelActivo  = 'Periodo activo';
    var labelProximo = 'Periodo próximo';
    if (_datosReporte.length) {
        var r0 = _datosReporte[0];
        if (r0.periodo_activo_nombre)  labelActivo  = 'Periodo ' + r0.periodo_activo_nombre  + ' ' + r0.periodo_activo_anio;
        if (r0.periodo_proximo_nombre) labelProximo = 'Periodo ' + r0.periodo_proximo_nombre + ' ' + r0.periodo_proximo_anio;
    }
    var headers = ['Nombre','Estatus asignación','Espacio','Matrícula','Programa','Grado',
        'Ingreso','Fecha Límite del prestamo de oficina','F. Asignación','Fecha entrega de llave',
        'Días restantes', labelActivo, labelProximo, 'Estatus estudiante'];
    var rows = [headers.join(',')];
    $.each(_datosReporte, function (_, r) {
        rows.push([
            repCsv(r.nombre_completo), repCsv(r.estatus_asignacion), repCsv(r.espacio_codigo),
            repCsv(r.matricula), repCsv(r.programa), repCsv(r.grado), repCsv(formatFechaMX(r.fecha_ingreso)),
            repCsv(formatFechaMX(r.fecha_limite_academico)), repCsv(formatFechaMX(r.fecha_asignacion_espacio)),
            repCsv(formatFechaMX(r.fecha_entrega_llave)),
            repCsv(r.dias_restantes_limite),
            repCsv(r.periodo_activo_id  ? (r.periodo_activo_asistio  === '1' ? 'Sí' : 'No') : '—'),
            repCsv(r.periodo_proximo_id ? (r.periodo_proximo_asistio === '1' ? 'Sí' : 'No') : '—'),
            repCsv(r.estatus_estudiante)
        ].join(','));
    });
    var blob = new Blob(['\uFEFF' + rows.join('\n')], { type: 'text/csv;charset=utf-8;' });
    var a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'reporte_alumnos_' + new Date().toISOString().slice(0,10) + '.csv';
    document.body.appendChild(a); a.click(); document.body.removeChild(a);
}
function repCsv(v) { return '"' + String(v === null || v === undefined ? '' : v).replace(/"/g,'""') + '"'; }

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
