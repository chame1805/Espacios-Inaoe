var _CTRL = '../../controller/solicitudes/controller_solicitudes.php';
var _ROL_ACTUAL = (window.ROL_ACTUAL || '').toLowerCase();
var _ESPACIOS_DISPONIBLES = [];
var _NIVEL_USUARIO = '';

$(function () {
    $(".loader").fadeOut("slow");
    $("#info").removeClass("d-none");
    loadSolicitudes();
    cargarEspacios();
    cargarAsignaciones();
    cargarNivelAcademico();

    setInterval(function () {
        if ($('.modal.show').length === 0) loadSolicitudes();
    }, 30000);
});

var _FECHA_FIN_PERIODO  = '';
var _FECHA_INI_PERIODO  = '';
var _FECHA_FIN_ACTIVO   = '';   // fecha_fin del periodo activo (no próximo) — para ventana de renovación
var _PERIODO_ACTIVO_STR = '';
var _LIMITE_VENCIDO       = false;
var _RENOVACION_PERMITIDA = false;
var _TIENE_ASIGNACION     = false;  // true si el alumno tiene al menos una asignación activa

function diasRestantesPeriodo() {
    // Usar la fecha del periodo activo actual para la ventana de renovación,
    // no la del próximo (que puede estar muy lejana)
    var fechaRef = _FECHA_FIN_ACTIVO || _FECHA_FIN_PERIODO;
    if (!fechaRef) return null;
    var hoy = new Date(); hoy.setHours(0,0,0,0);
    var fin = new Date(fechaRef + 'T00:00:00');
    return Math.round((fin - hoy) / 86400000);
}

function cargarNivelAcademico() {
    $.ajax({
        url: _CTRL,
        type: 'POST',
        dataType: 'JSON',
        data: { action: 6 },
        success: function (res) {
            _NIVEL_USUARIO      = String((res && res.nivel) ? res.nivel : '').toLowerCase();
            _PERIODO_ACTIVO_STR = String((res && res.periodo_activo)      ? res.periodo_activo      : '');
            _FECHA_INI_PERIODO  = String((res && res.fecha_inicio_periodo) ? res.fecha_inicio_periodo : '');
            _FECHA_FIN_PERIODO  = String((res && res.fecha_fin_periodo)    ? res.fecha_fin_periodo    : '');
            _FECHA_FIN_ACTIVO   = String((res && res.fecha_fin_activo)     ? res.fecha_fin_activo     : '');

            var fechaLimite = String((res && res.fecha_limite) ? res.fecha_limite : '');
            var hoy = new Date().toISOString().slice(0,10);
            _LIMITE_VENCIDO = fechaLimite && fechaLimite < hoy;

            // Renovación permitida: último día/día anterior del periodo, o cuando el periodo ya terminó
            var dias = diasRestantesPeriodo();
            var periodoTermino = !_FECHA_FIN_ACTIVO && !!_PERIODO_ACTIVO_STR;
            _RENOVACION_PERMITIDA = (dias !== null && dias <= 1) || periodoTermino;

            // Bloquear tab de renovación si no está en el rango permitido
            var $tabRenov = $('.nav-tab-gov[onclick*="renovacion"]');
            if (!_RENOVACION_PERMITIDA) {
                var sinPeriodo = !_PERIODO_ACTIVO_STR;
                var msgRenov = sinPeriodo
                    ? 'El periodo ha finalizado. Podrás renovar cuando el administrador registre el siguiente periodo.'
                    : 'La renovación solo está disponible el último día del periodo o el día anterior.';
                $tabRenov
                    .attr('data-bloqueado', msgRenov)
                    .css({ opacity: '.45', cursor: 'not-allowed' });
            } else {
                $tabRenov.removeAttr('data-bloqueado').css({ opacity: '1', cursor: 'pointer' });
            }

            // Aplicar fechas del periodo en ambos formularios
            if (_FECHA_INI_PERIODO) {
                $('#nuevo-fecha-inicio').val(_FECHA_INI_PERIODO);
                $('#renov-fecha-inicio').val(_FECHA_INI_PERIODO);
            }
            if (_FECHA_FIN_PERIODO) {
                $('#nuevo-fecha-fin').val(_FECHA_FIN_PERIODO);
                $('#renov-fecha-fin').val(_FECHA_FIN_PERIODO);
            }

            // Mostrar info del periodo en formularios
            var esProximo = res && res.periodo_es_proximo;
            if (_PERIODO_ACTIVO_STR) {
                var labelNuevo = (esProximo ? 'Próximo periodo: ' : 'Periodo activo: ') + _PERIODO_ACTIVO_STR;
                var labelRenov = (esProximo ? 'Renovando para el próximo periodo: ' : 'Renovando para el periodo: ') + _PERIODO_ACTIVO_STR;
                $('#nuevo-periodo-label').text(labelNuevo);
                $('#nuevo-periodo-info').show();
                $('#nuevo-sin-periodo').hide();

                $('#renov-periodo-label').text(labelRenov);
                $('#renov-periodo-info').show();
                $('#renov-sin-periodo').hide();
            } else {
                $('#nuevo-periodo-info').hide();
                $('#nuevo-sin-periodo').show();
                $('#renov-periodo-info').hide();
                $('#renov-sin-periodo').show();
            }

            // Mostrar aviso si el límite académico ya venció
            if (_LIMITE_VENCIDO) {
                var nivelLabel = (_NIVEL_USUARIO.indexOf('maestr') !== -1) ? 'Maestría (3 años)' : 'Doctorado (5 años)';
                var txt = 'Tu tiempo límite de ' + nivelLabel + ' venció el ' + fechaLimite + '. Ya no puedes solicitar ni renovar espacios.';
                $('#nuevo-limite-texto').text(txt);
                $('#nuevo-limite-aviso').show();
                $('#renov-limite-texto').text(txt);
                $('#renov-limite-aviso').show();
            }

            // Aviso en formulario de renovación si no está permitida aún
            if (!_RENOVACION_PERMITIDA && dias !== null) {
                var fechaRef = _FECHA_FIN_ACTIVO || _FECHA_FIN_PERIODO;
                var finFmt = fechaRef.split('-').reverse().join('/');
                $('#renov-limite-texto').text(
                    'La renovación solo está disponible el día anterior o el último día del periodo. '
                    + 'El periodo actual termina el ' + finFmt + ' (' + dias + ' días restantes).'
                );
                $('#renov-limite-aviso').show();
            }
        }
    });
}

// ── Tipos ──────────────────────────────────────────────────────────────────
var tipoConfig = {
    nueva_asignacion: { label: 'Nuevo espacio',  bg: '#1a1a2e', text: '#fff' },
    renovacion:       { label: 'Renovación',     bg: '#003876', text: '#fff' },
    cancelacion:      { label: 'Cancelación',    bg: '#691C32', text: '#fff' },
    cambio_espacio:   { label: 'Cambio espacio', bg: '#A57F2C', text: '#fff' }
};

var estadoConfig = {
    pendiente:          { label: 'Pendiente',         bg: '#fff',     text: '#fd7e14', border: '#fd7e14' },
    en_revision:        { label: 'En revisión',       bg: '#fff',     text: '#003876', border: '#003876' },
    aprobado:           { label: 'Aprobada',          bg: '#1a1a2e',  text: '#fff',    border: '#1a1a2e' },
    rechazado:          { label: 'Rechazada',         bg: '#691C32',  text: '#fff',    border: '#691C32' },
    completado:         { label: 'Completado',        bg: '#28a745',  text: '#fff',    border: '#28a745' },
    cancelado:          { label: 'Cancelado',         bg: '#6c757d',  text: '#fff',    border: '#6c757d' },
    vencido:            { label: 'Vencida',           bg: '#495057',  text: '#fff',    border: '#495057' },
    con_observaciones:  { label: 'Con observaciones', bg: '#fff',     text: '#A57F2C', border: '#A57F2C' }
};

// ── Filtro activo ───────────────────────────────────────────────────────────
var _filtroActivo = 'todos';

function filtrarSolicitudes(filtro, btn) {
    _filtroActivo = filtro;
    $('.btn-filtro').removeClass('active');
    $(btn).addClass('active');
    renderSolicitudes(_datosSolicitudes);
}

var _datosSolicitudes = [];

function renderSolicitudes(data) {
    var filtrados = _filtroActivo === 'todos' ? data : data.filter(function(s) { return s.estado === _filtroActivo; });
    var html = '';
    if (!filtrados || filtrados.length === 0) {
        html = '<tr><td colspan="9" class="text-center text-muted py-3">Sin solicitudes registradas</td></tr>';
    }
    $.each(filtrados, function (i, s) {
        var tc  = tipoConfig[s.tipo_solicitud]  || { label: s.tipo_solicitud, bg: '#6c757d', text: '#fff' };
        var ec  = estadoConfig[s.estado]        || { label: s.estado, bg: '#6c757d', text: '#fff', border: '#6c757d' };
        var partes = [];
        if (s.nombre_edificio) partes.push(s.nombre_edificio);
        if (s.nombre_oficina)  partes.push(s.nombre_oficina);
        if (s.nombre_espacio)  partes.push(String(s.nombre_espacio).toUpperCase());
        var esp = partes.length ? partes.join(' / ') : '—';
        var fechaS = s.fecha_solicitud ? s.fecha_solicitud.substring(0, 10) : '—';
        var acciones = '';
        if (_ROL_ACTUAL !== 'alumno' && (s.estado === 'pendiente' || s.estado === 'en_revision')) {
            acciones =
                '<button class="btn btn-sm mr-1" style="background:#1a1a2e;color:#fff;" '
                + 'onclick="cambiarEstado(' + s.id_solicitud + ',\'aprobado\')" title="Aprobar">'
                + '<i class="fas fa-check"></i> Aprobar</button>'
                + '<button class="btn btn-sm" style="background:#691C32;color:#fff;" '
                + 'onclick="cambiarEstado(' + s.id_solicitud + ',\'cancelado\')" title="Cancelar">'
                + '<i class="fas fa-times"></i> Cancelar</button>';
        } else if (_ROL_ACTUAL !== 'alumno' && s.estado === 'aprobado') {
            acciones =
                '<button class="btn btn-sm" style="background:#691C32;color:#fff;" '
                + 'onclick="cambiarEstado(' + s.id_solicitud + ',\'cancelado\')" title="Cancelar aprobación">'
                + '<i class="fas fa-times"></i> Cancelar</button>';
        } else if (_ROL_ACTUAL === 'alumno' && s.estado === 'pendiente') {
            acciones =
                '<button class="btn btn-sm" style="background:#6c757d;color:#fff;" '
                + 'onclick="cancelarSolicitudPropia(' + s.id_solicitud + ')" title="Retirar solicitud">'
                + '<i class="fas fa-times mr-1"></i> Retirar</button>';
        }
        var tdBase  = 'style="padding:10px 16px;vertical-align:middle;"';
        var tdCtr   = 'style="padding:10px 16px;vertical-align:middle;text-align:center;white-space:nowrap;"';
        var tdNowrap= 'style="padding:10px 16px;vertical-align:middle;white-space:nowrap;"';
        var rowBg   = (i % 2 === 0) ? '#fff' : '#fafafa';
        html += '<tr style="border-bottom:1px solid #ececec;background:' + rowBg + ';">'
            + '<td ' + tdNowrap + '><span style="background:' + tc.bg + ';color:' + tc.text + ';'
            + 'padding:3px 9px;border-radius:4px;font-size:11px;font-weight:600;">' + tc.label + '</span></td>'
            + '<td ' + tdBase + '>' + (s.solicitante || '—') + '</td>'
            + '<td ' + tdBase + '>' + esp + '</td>'
            + '<td ' + tdCtr + '>' + (s.fecha_inicio_solicitada ? s.fecha_inicio_solicitada.substring(0,10) : '—') + '</td>'
            + '<td ' + tdCtr + '>' + (s.fecha_fin_solicitada ? s.fecha_fin_solicitada.substring(0,10) : '—') + '</td>'
            + '<td ' + tdBase + '><span style="background:' + ec.bg + ';color:' + ec.text + ';border:1px solid ' + ec.border + ';'
            + 'padding:3px 9px;border-radius:4px;font-size:11px;font-weight:600;">' + ec.label + '</span></td>'
            + '<td ' + tdCtr + '>' + fechaS + '</td>'
            + '<td ' + tdCtr + '>' + acciones + '</td>'
            + '</tr>';
    });
    $('#tbody-solicitudes').html(html);
}

// ── Carga tabla ────────────────────────────────────────────────────────────
function loadSolicitudes() {
    $.ajax({
        url: _CTRL, type: 'POST', dataType: 'JSON',
        data: { action: 2 },
        success: function (data) {
            _datosSolicitudes = data || [];
            renderSolicitudes(_datosSolicitudes);
        }
    });
}


// ── Mostrar / ocultar formularios ─────────────────────────────────────────
function mostrarFormulario(tipo) {
    $('.form-solicitud').addClass('d-none');
    $('#tabla-solicitudes-wrapper').addClass('d-none');
    $('#form-' + tipo).removeClass('d-none');
    $('html, body').animate({ scrollTop: $('#form-' + tipo).offset().top - 80 }, 400);
}

function ocultarFormularios() {
    $('.form-solicitud').addClass('d-none');
    $('#tabla-solicitudes-wrapper').removeClass('d-none');
}

function activarTab(btn) {
    $('.nav-tab-gov').removeClass('active');
    $(btn).addClass('active');
}

// ── Cargar dropdowns ───────────────────────────────────────────────────────
function cargarEspacios() {
    $.ajax({
        url: _CTRL, type: 'POST', dataType: 'JSON',
        data: { action: 4 },
        success: function (data) {
            _ESPACIOS_DISPONIBLES = data || [];
            var edificios = {};
            $.each(_ESPACIOS_DISPONIBLES, function(i, e) {
                if (!edificios[e.id_edificio]) {
                    edificios[e.id_edificio] = e.nombre_edificio;
                }
            });

            var optsEd = '<option value="">— Seleccionar edificio —</option>';
            $.each(Object.keys(edificios), function(i, idEd) {
                optsEd += '<option value="' + idEd + '">' + edificios[idEd] + '</option>';
            });
            $('.sel-edificio-nuevo').html(optsEd);
            $('.sel-espacio-nuevo').html('<option value="">— Seleccionar espacio —</option>');
        }
    });
}

$(document).on('change', '.sel-edificio-nuevo', function () {
    var idEdificio = $(this).val();
    var opts = '<option value="">— Seleccionar espacio —</option>';
    $.each(_ESPACIOS_DISPONIBLES, function (i, e) {
        if (String(e.id_edificio) === String(idEdificio)) {
            opts += '<option value="' + e.id_espacio + '">'
                + (e.nombre_edificio ? (e.nombre_edificio + ' / ') : '')
                + (e.nombre_oficina ? (e.nombre_oficina + ' / ') : '')
                + String(e.nombre_espacio).toUpperCase()
                + '</option>';
        }
    });
    $('.sel-espacio-nuevo').html(opts);
});


function cargarAsignaciones() {
    $.ajax({
        url: _CTRL, type: 'POST', dataType: 'JSON',
        data: { action: 5 },
        success: function (data) {
            var opts = '<option value="">— Seleccionar asignación —</option>';
            var tieneVencida = false;
            $.each(data, function (i, a) {
                if (a.estado_asignacion === 'vencido') {
                    tieneVencida = true;
                    return; // no mostrar vencidas en el dropdown
                }
                var partes = [];
                if (a.nombre_edificio) partes.push(a.nombre_edificio);
                if (a.nombre_oficina)  partes.push(a.nombre_oficina);
                if (a.nombre_espacio)  partes.push(a.nombre_espacio);
                opts += '<option value="' + a.id_asignacion + '" data-espacio="' + a.id_espacio + '">'
                      + partes.join(' / ') + '</option>';
            });
            // Tiene asignación activa solo si hay opciones más allá del placeholder
            _TIENE_ASIGNACION = opts !== '<option value="">— Seleccionar asignación —</option>';
            $('.sel-asignacion').html(opts);

            // Si hay asignación vencida y hay periodo activo/próximo, habilitar renovación
            if (tieneVencida && _PERIODO_ACTIVO_STR) {
                _RENOVACION_PERMITIDA = true;
                var $tabRenov = $('.nav-tab-gov[onclick*="renovacion"]');
                $tabRenov.removeAttr('data-bloqueado').css({ opacity: '1', cursor: 'pointer' });
                $('#renov-limite-aviso').hide();
            }
        }
    });
}

// ── Enviar solicitud ───────────────────────────────────────────────────────
function enviarSolicitud(tipo) {
    var data = { action: 1, tipo_solicitud: tipo };

    if (tipo === 'nueva_asignacion') {
        if (_LIMITE_VENCIDO) { toastr.error('Tu tiempo límite académico ha vencido. No puedes solicitar espacios.'); return; }
        if (!_PERIODO_ACTIVO_STR) { toastr.error('No hay un periodo activo. Contacta al administrador.'); return; }
        data.id_espacio_solicitado = $('#nuevo-id-espacio').val();
        data.fecha_inicio  = _FECHA_INI_PERIODO;
        data.fecha_fin     = _FECHA_FIN_PERIODO;
        data.hora_inicio   = null;
        data.hora_fin      = null;
        data.motivo        = '';
        if (!data.id_espacio_solicitado) { toastr.warning('Selecciona un espacio.'); return; }
        if (!$('#nuevo-acepta').is(':checked')) { toastr.warning('Debe aceptar los términos.'); return; }
    } else if (tipo === 'renovacion') {
        if (_LIMITE_VENCIDO) { toastr.error('Tu tiempo límite académico ha vencido. No puedes renovar espacios.'); return; }
        if (!_RENOVACION_PERMITIDA) { toastr.error('La renovación solo está disponible el último día del periodo o el día anterior.'); return; }
        if (!_PERIODO_ACTIVO_STR) { toastr.error('No hay un periodo activo. Contacta al administrador.'); return; }
        var sel = $('#renov-asignacion');
        data.id_asignacion_origen      = sel.val();
        data.id_espacio_solicitado     = sel.find(':selected').data('espacio');
        data.fecha_inicio  = _FECHA_INI_PERIODO;
        data.fecha_fin     = _FECHA_FIN_PERIODO;
        data.hora_inicio   = null;
        data.hora_fin      = null;
        data.motivo        = $('#renov-motivo').val();
        if (!data.id_asignacion_origen) { toastr.warning('Selecciona la asignación a renovar.'); return; }
        if (!$('#renov-acepta').is(':checked')) { toastr.warning('Debe aceptar los términos.'); return; }
    } else if (tipo === 'cancelacion') {
        var selC = $('#cancel-asignacion');
        data.id_asignacion_origen = selC.val();
        data.id_espacio_solicitado    = selC.find(':selected').data('espacio');
        data.fecha_fin            = $('#cancel-fecha-fin').val();
        data.motivo               = $('#cancel-motivo').val();
        if (!data.id_asignacion_origen) { toastr.warning('Selecciona la asignación a cancelar.'); return; }
        if (!data.fecha_fin) { toastr.warning('Selecciona una fecha de cancelación.'); return; }
        if (!$('#cancel-acepta').is(':checked')) { toastr.warning('Debe aceptar los términos.'); return; }
    }

    $.ajax({
        url: _CTRL, type: 'POST', dataType: 'JSON',
        data: data,
        success: function (res) {
            if (res.success) {
                ocultarFormularios();
                loadSolicitudes();
                limpiarForm(tipo);
                $('#modalSolicitudEnviada').modal('show');
            } else {
                toastr.error(res.message || 'Error al enviar la solicitud.');
            }
        }
    });
}

function limpiarForm(tipo) {
    $('#form-' + tipo + ' input:not([readonly]), #form-' + tipo + ' select, #form-' + tipo + ' textarea').val('');
    $('#form-' + tipo + ' input[type=checkbox]').prop('checked', false);
}

// ── Aprobar / Rechazar ─────────────────────────────────────────────────────
function cambiarEstado(id, estado) {
    var esAprobar = estado === 'aprobado';
    var etiq = esAprobar ? 'aprobar' : 'cancelar';
    bootbox.confirm({
        title: '<h5>' + (esAprobar ? 'Aprobar' : 'Cancelar') + ' solicitud</h5>',
        message: '¿Desea <b>' + etiq + '</b> esta solicitud?',
        buttons: {
            cancel:  { label: 'Cancelar', className: 'btnCancel' },
            confirm: { label: 'Confirmar', className: esAprobar ? 'btn btn-dark' : 'btn btn-danger' }
        },
        closeButton: false,
        callback: function (result) {
            if (!result) return;
            $.ajax({
                url: _CTRL, type: 'POST', dataType: 'JSON',
                data: { action: 3, id_solicitud: id, estado: estado, comentarios: '' },
                success: function (res) {
                    if (res.success) {
                        toastr.success('Solicitud ' + etiq + 'da.');
                        loadSolicitudes();
                    } else {
                        toastr.error('No se pudo actualizar.');
                    }
                }
            });
        }
    });
}

function cancelarSolicitudPropia(id) {
    bootbox.confirm({
        title: '<h5>Retirar solicitud</h5>',
        message: '¿Deseas retirar esta solicitud? Ya no será visible para el administrador.',
        buttons: {
            cancel:  { label: 'No, conservar', className: 'btn btn-secondary' },
            confirm: { label: 'Sí, retirar',   className: 'btn btn-danger' }
        },
        closeButton: false,
        callback: function (result) {
            if (!result) return;
            $.ajax({
                url: _CTRL, type: 'POST', dataType: 'JSON',
                data: { action: 3, id_solicitud: id, estado: 'cancelado', comentarios: 'Retirada por el solicitante.' },
                success: function (res) {
                    if (res.success) {
                        toastr.success('Solicitud retirada correctamente.');
                        loadSolicitudes();
                    } else {
                        toastr.error(res.message || 'No se pudo retirar la solicitud.');
                    }
                }
            });
        }
    });
}

function intentarRenovacion(btn) {
    if (!_TIENE_ASIGNACION) {
        toastr.options = { timeOut: 5000, positionClass: 'toast-top-center' };
        toastr.warning('No tienes ningún espacio asignado actualmente. Primero solicita un espacio nuevo.', 'Renovación no disponible');
        return;
    }
    var msg = $(btn).attr('data-bloqueado');
    if (msg) {
        toastr.options = { timeOut: 5000, positionClass: 'toast-top-center' };
        toastr.warning(msg, 'Renovación no disponible');
        return;
    }
    mostrarFormulario('renovacion');
    activarTab(btn);
}

function intentarCancelacion(btn) {
    if (!_TIENE_ASIGNACION) {
        toastr.options = { timeOut: 5000, positionClass: 'toast-top-center' };
        toastr.warning('No tienes ningún espacio asignado actualmente. No hay nada que cancelar.', 'Cancelación no disponible');
        return;
    }
    mostrarFormulario('cancelacion');
    activarTab(btn);
}

// ── Logout (manejado por script_login.js) ──────────────────────────────────
