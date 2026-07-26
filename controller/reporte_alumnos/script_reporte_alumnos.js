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
        title: '<h5>Eliminar periodo</h5>',
        message: '¿Eliminar el periodo <strong>' + label + '</strong>? También se borrará la asistencia ya registrada de los alumnos en ese periodo. Esta acción no se puede deshacer.',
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
        $('#tbody-reporte-alumnos').html(
            '<tr><td colspan="15" class="text-center py-3"><i class="fas fa-spinner fa-spin mr-2"></i>Cargando...</td></tr>'
        );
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
        if (r.dias_restantes_limite !== null && r.dias_restantes_limite !== '') {
            var d = parseInt(r.dias_restantes_limite);
            var cls = d < 0 ? 'dias-rojo' : d <= 30 ? 'dias-naranja' : 'dias-verde';
            diasHtml = '<span class="' + cls + '">' + d + ' días</span>';
        }

        // Sí (verde) si el alumno solicitó ese periodo, No (rojo) si no — no es obligatorio, solo se marca.
        // Se muestra el periodo que esté elegido en el selector (activo, o próximo si ya está disponible).
        var periodoActivoHtml  = periodoCellHtml(r.id_usuario, r.periodo_activo_id,  r.periodo_activo_asistio);
        var periodoProximoHtml = periodoCellHtml(r.id_usuario, r.periodo_proximo_id, r.periodo_proximo_asistio);

        var gradoBadge = '';
        if (r.grado) {
            var g = r.grado.toLowerCase();
            if (g.indexOf('maestr') !== -1)
                gradoBadge = '<span class="badge" style="background:#003876;color:#fff;">Maestría</span>';
            else if (g.indexOf('doctor') !== -1)
                gradoBadge = '<span class="badge" style="background:#1a1a2e;color:#fff;">Doctorado</span>';
            else gradoBadge = r.grado;
        }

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
            + rTd(r.fecha_ingreso ? formatFechaMX(r.fecha_ingreso) : '—')
            + rTd(r.fecha_limite_academico ? formatFechaMX(r.fecha_limite_academico) : '—')
            + rTd(r.id_asignacion
                ? '<span class="editable-cell" title="Clic para editar" onclick="abrirEditAlumnoRep('
                    + r.id_usuario + ',\'' + escJs(r.nombre_completo) + '\',\''
                    + escJs(r.estatus_estudiante || 'Activo') + '\','
                    + r.id_asignacion + ',\'' + escJs(r.fecha_asignacion_espacio || '') + '\',\''
                    + escJs(r.fecha_entrega_llave || '') + '\',\'fecha_asignacion\''
                    + ')">' + (r.fecha_asignacion_espacio ? escHtml(formatFechaMX(r.fecha_asignacion_espacio)) : '—')
                    + ' <i class="fas fa-pencil-alt" style="font-size:10px;color:#aaa;"></i></span>'
                : (r.fecha_asignacion_espacio ? formatFechaMX(r.fecha_asignacion_espacio) : '—')
              )
            + rTd(r.id_asignacion
                ? '<span class="editable-cell" title="Clic para editar" onclick="abrirEditAlumnoRep('
                    + r.id_usuario + ',\'' + escJs(r.nombre_completo) + '\',\''
                    + escJs(r.estatus_estudiante || 'Activo') + '\','
                    + r.id_asignacion + ',\'' + escJs(r.fecha_asignacion_espacio || '') + '\',\''
                    + escJs(r.fecha_entrega_llave || '') + '\',\'fecha_llave\''
                    + ')">' + (r.fecha_entrega_llave ? escHtml(formatFechaMX(r.fecha_entrega_llave)) : '—')
                    + ' <i class="fas fa-pencil-alt" style="font-size:10px;color:#aaa;"></i></span>'
                : (r.fecha_entrega_llave ? formatFechaMX(r.fecha_entrega_llave) : '—')
              )
            + rTd(diasHtml)
            + rTd(periodoActivoHtml)
            + rTd(periodoProximoHtml)
            + rTd('<span class="editable-cell" title="Clic para editar" onclick="abrirEditAlumnoRep('
                + r.id_usuario + ',\''
                + escJs(r.nombre_completo) + '\',\'' + escJs(r.estatus_estudiante || 'Activo') + '\','
                + (r.id_asignacion || 0) + ',\'' + escJs(r.fecha_asignacion_espacio || '') + '\',\''
                + escJs(r.fecha_entrega_llave || '') + '\',\'estatus\''
                + ')"><span class="estatus-badge ' + estatusBadgeClass(r.estatus_estudiante) + '">'
                + escHtml(r.estatus_estudiante || 'Activo') + '</span> <i class="fas fa-pencil-alt" style="font-size:10px;color:#aaa;"></i></span>')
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

// Activo=verde, Semipresencial=verde oscuro, Permiso=rojo, Estancia=azul, Trabaja modalidad remota=amarillo claro,
// Baja=rojo, Graduado=verde.
function estatusBadgeClass(estatus) {
    var e = (estatus || '').toLowerCase();
    if (e.indexOf('baja') !== -1)                                       return 'estatus-baja';
    if (e.indexOf('graduado') !== -1)                                   return 'estatus-graduado';
    if (e.indexOf('permiso') !== -1)                                    return 'estatus-permiso';
    if (e.indexOf('semipresencial') !== -1)                             return 'estatus-semipresencial';
    if (e.indexOf('estancia') !== -1)                                   return 'estatus-estancia';
    if (e.indexOf('remota') !== -1 || e.indexOf('remoto') !== -1)       return 'estatus-remoto';
    return 'estatus-activo';
}

// Celda Sí/No de un periodo: no es obligatorio, solo marca si el alumno lo solicitó. Clic para alternar.
function periodoCellHtml(idUsuario, idPeriodo, asistio) {
    if (!idPeriodo) return '<span class="text-muted">—</span>';
    var esSi = asistio === '1';
    var cls  = esSi ? 'periodo-si' : 'periodo-no';
    var txt  = esSi ? 'Sí' : 'No';
    return '<span class="' + cls + ' editable-cell" title="Clic para cambiar" '
        + 'onclick="toggleAsistioPeriodo(' + idUsuario + ',' + idPeriodo + ',' + (esSi ? 0 : 1) + ')">'
        + txt + '</span>';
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
