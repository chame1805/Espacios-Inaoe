var _CTRL = '../../controller/solicitudes/controller_solicitudes.php';
var _ROL_ACTUAL = (document.body.dataset.rol || '').toLowerCase();
var _ESPACIOS_DISPONIBLES = [];
var _NIVEL_USUARIO = '';

$(function () {
    $(".loader").fadeOut("slow");
    $("#info").removeClass("d-none");
    loadSolicitudes();
    cargarEspacios();
    cargarAsignaciones();
    cargarNivelAcademico();
    cargarPeriodosDisponibles();

    setInterval(function () {
        if ($('.modal.show').length === 0) loadSolicitudes();
    }, 30000);
});

var _LIMITE_VENCIDO       = false;
var _TIENE_ASIGNACION     = false;  // true si el alumno tiene al menos una asignación activa

function cargarNivelAcademico() {
    $.ajax({
        url: _CTRL,
        type: 'POST',
        dataType: 'JSON',
        data: { action: 6 },
        success: function (res) {
            _NIVEL_USUARIO    = String((res && res.nivel) ? res.nivel : '').toLowerCase();

            var fechaLimite = String((res && res.fecha_limite) ? res.fecha_limite : '');
            var hoy = new Date().toISOString().slice(0,10);
            _LIMITE_VENCIDO = fechaLimite && fechaLimite < hoy;

            // Mostrar aviso si el límite académico ya venció
            if (_LIMITE_VENCIDO) {
                var nivelLabel = (_NIVEL_USUARIO.indexOf('especialidad') !== -1) ? 'Especialidad (1 año)' : ((_NIVEL_USUARIO.indexOf('maestr') !== -1) ? 'Maestría (3 años)' : 'Doctorado (5 años)');
                var txt = 'Tu tiempo límite de ' + nivelLabel + ' venció el ' + fechaLimite + '. Ya no puedes solicitar ni renovar espacios.';
                $('#nuevo-limite-texto').text(txt);
                $('#nuevo-limite-aviso').show();
                $('#renov-limite-texto').text(txt);
                $('#renov-limite-aviso').show();
            }
        }
    });
}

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
    $('#tbody-solicitudes').html(renderTablaSolicitudes(filtrados, _ROL_ACTUAL));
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

            $('.sel-edificio-nuevo').html(renderOpcionesEdificiosSolicitud(edificios));
            $('.sel-espacio-nuevo').html(optPlaceholderEspacio());
        }
    });
}

$(document).on('change', '.sel-edificio-nuevo', function () {
    var idEdificio = $(this).val();
    $('.sel-espacio-nuevo').html(renderOpcionesEspaciosPorEdificio(_ESPACIOS_DISPONIBLES, idEdificio));
});


function cargarPeriodosDisponibles() {
    $.ajax({
        url: _CTRL, type: 'POST', dataType: 'JSON',
        data: { action: 7 },
        success: function (data) {
            var periodos = data || [];
            var hayPeriodos = periodos.length > 0;
            $('.sel-periodo').html(renderOpcionesPeriodosSolicitud(periodos)).prop('disabled', !hayPeriodos);
            $('#nuevo-periodo-vacio, #renov-periodo-vacio').toggleClass('d-none', hayPeriodos);
        }
    });
}

function cargarAsignaciones() {
    $.ajax({
        url: _CTRL, type: 'POST', dataType: 'JSON',
        data: { action: 5 },
        success: function (data) {
            // no mostrar asignaciones vencidas en el dropdown
            var vigentes = (data || []).filter(function (a) { return a.estado_asignacion !== 'vencido'; });
            _TIENE_ASIGNACION = vigentes.length > 0;
            $('.sel-asignacion').html(renderOpcionesAsignaciones(vigentes));
        }
    });
}

// ── Enviar solicitud ───────────────────────────────────────────────────────
function enviarSolicitud(tipo) {
    var data = { action: 1, tipo_solicitud: tipo };

    if (tipo === 'nueva_asignacion') {
        if (_LIMITE_VENCIDO) { toastr.error('Tu tiempo límite académico ha vencido. No puedes solicitar espacios.'); return; }
        data.id_espacio_solicitado = $('#nuevo-id-espacio').val();
        data.id_periodo    = $('#nuevo-id-periodo').val();
        data.fecha_inicio  = new Date().toISOString().slice(0, 10);
        data.hora_inicio   = null;
        data.hora_fin      = null;
        data.motivo        = '';
        if (!data.id_espacio_solicitado) { toastr.warning('Selecciona un espacio.'); return; }
        if (!data.id_periodo) { toastr.warning('Selecciona un periodo.'); return; }
        if (!$('#nuevo-acepta').is(':checked')) { toastr.warning('Debe aceptar los términos.'); return; }
    } else if (tipo === 'renovacion') {
        if (_LIMITE_VENCIDO) { toastr.error('Tu tiempo límite académico ha vencido. No puedes renovar espacios.'); return; }
        var sel = $('#renov-asignacion');
        data.id_asignacion_origen      = sel.val();
        data.id_espacio_solicitado     = sel.find(':selected').data('espacio');
        data.id_periodo    = $('#renov-id-periodo').val();
        data.fecha_inicio  = new Date().toISOString().slice(0, 10);
        data.hora_inicio   = null;
        data.hora_fin      = null;
        data.motivo        = $('#renov-motivo').val();
        if (!data.id_asignacion_origen) { toastr.warning('Selecciona la asignación a renovar.'); return; }
        if (!data.id_periodo) { toastr.warning('Selecciona un periodo.'); return; }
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
        title: tituloConfirmarCambioEstado(esAprobar),
        message: mensajeConfirmarCambioEstado(etiq),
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
                        toastr.error(res.message || 'No se pudo actualizar.');
                    }
                }
            });
        }
    });
}

function cancelarSolicitudPropia(id) {
    bootbox.confirm({
        title: tituloConfirmarRetirarSolicitud(),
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
