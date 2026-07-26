<?php
date_default_timezone_set("America/Mexico_City");
require_once dirname(__DIR__, 2) . '/vendor/autoload.php';
\Auth::bootstrap();
header("Cache-Control: no-cache, must-revalidate");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");

\Auth::requireLogin('../../index.php');

$nombre     = $_SESSION['name']       ?? 'Usuario';
$rol        = $_SESSION['rol']        ?? '';
$id_usuario = $_SESSION['id_usuario'] ?? 0;
$corto      = strlen($nombre) > 20 ? substr($nombre, 0, 20) . '...' : $nombre;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Cuenta - INAOE</title>
    <link rel="stylesheet" href="../../vendor/css/bootstrap.min.css">
    <link rel="stylesheet" href="../../vendor/css/fontawesome.all.min.css">
    <link rel="stylesheet" href="../../vendor/css/toastr.min.css">
    <link rel="stylesheet" href="../../assets/css/estilos.css">
    <link rel="stylesheet" href="../../assets/css/sidebar.css">
    <link rel="stylesheet" href="../../assets/css/navInaoe.css">
    <style>
        .info-card { background:#fff; border-radius:10px; padding:28px 32px; box-shadow:0 2px 10px rgba(0,0,0,.07); }
        .info-row { display:flex; align-items:flex-start; gap:16px; padding:14px 0; border-bottom:1px solid #eee; }
        .info-row:last-child { border-bottom:none; }
        .info-row .icon-box { width:40px;height:40px;background:#f0e6eb;border-radius:8px;
                              display:flex;align-items:center;justify-content:center;flex-shrink:0;color:#691C32;font-size:17px; }
        .info-row .label { font-size:12px;color:#888;margin-bottom:2px; }
        .info-row .value { font-size:15px;color:#222;font-weight:500; }
        .form-label-gov { font-size: 12px; font-weight: 600; color: #444; margin-bottom: 4px; display:block; }
        .btnCancel { background:#6d6e71; color:#fff; }
    </style>
</head>
<body>

<div class="loader"></div>

<div id="wrapper">
    <div class="overlay"></div>

    <!-- SIDEBAR -->
    <nav class="navbar navbar-inverse fixed-top" id="sidebar-wrapper" role="navigation">
        <?php include '../components/nav/sidebar.php'; ?>
    </nav>

    <!-- PAGE CONTENT -->
    <div id="page-content-wrapper">

        <!-- Nav gob.mx -->
        <div class="container-fluid p-0">
            <nav class="navbar" style="background-color:#691C32;padding:7px 24px;">
                <a href="https://www.gob.mx/">
                    <img src="../../assets/img/logoheader.svg" height="28" alt="Gobierno de M&eacute;xico">
                </a>
                <div class="d-flex align-items-center" style="gap:20px;">
                    <a href="https://www.gob.mx/tramites" style="color:#fff;font-size:13px;text-decoration:none;">Tr&aacute;mites</a>
                    <a href="https://www.gob.mx/gobierno" style="color:#fff;font-size:13px;text-decoration:none;">Gobierno</a>
                    <a href="https://www.gob.mx/busqueda" style="color:#fff;font-size:13px;text-decoration:none;"><i class="fas fa-search"></i></a>
                </div>
            </nav>
            <nav class="navbarINAOE" style="display:flex;align-items:center;justify-content:space-between;padding:0 24px;">
                <div class="d-flex align-items-center" style="gap:14px;">
                    <button type="button" class="hamburger animated fadeInLeft is-closed" data-toggle="offcanvas">
                        <span class="hamb-top"></span><span class="hamb-middle"></span><span class="hamb-bottom"></span>
                    </button>
                    <div class="seccionesINAOE"><li><a href="https://www.inaoep.mx/">INAOE</a></li></div>
                </div>
                <div class="seccionesEstatus"><li><a>Mi Cuenta</a></li></div>
            </nav>
        </div>

        <!-- CONTENIDO -->
        <div class="container mt-4" style="max-width:800px;">

            <!-- Card bienvenida -->
            <div class="mb-4" style="background:linear-gradient(135deg,#691C32 0%,#9e2a47 100%);color:#fff;border-radius:12px;padding:28px 32px;">
                <div class="d-flex align-items-center" style="gap:20px;">
                    <div style="width:60px;height:60px;border:3px solid rgba(255,255,255,.4);border-radius:50%;
                                display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                        <i class="fas fa-user" style="font-size:24px;opacity:.85;"></i>
                    </div>
                    <div>
                        <h4 class="mb-1" style="font-weight:700;"><?= htmlspecialchars($nombre) ?></h4>
                        <p class="mb-0" style="opacity:.8;font-size:14px;">
                            Rol: <span style="background:rgba(255,255,255,.2);padding:2px 10px;border-radius:10px;font-size:11px;">
                                <?= htmlspecialchars(strtoupper($rol)) ?>
                            </span>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Informaci&oacute;n del usuario -->
            <div class="info-card mb-4">
                <h6 style="color:#691C32;font-weight:700;margin-bottom:20px;">
                    <i class="fas fa-id-card mr-2"></i>Mi Informaci&oacute;n
                </h6>

                <div class="info-row">
                    <div class="icon-box"><i class="fas fa-user"></i></div>
                    <div><div class="label">Nombre completo</div><div class="value" id="mi-nombre">&mdash;</div></div>
                </div>
                <div class="info-row">
                    <div class="icon-box"><i class="fas fa-envelope"></i></div>
                    <div><div class="label">Correo institucional</div><div class="value" id="mi-correo">&mdash;</div></div>
                </div>
                <div class="info-row">
                    <div class="icon-box"><i class="fas fa-id-badge"></i></div>
                    <div><div class="label">Matr&iacute;cula</div><div class="value" id="mi-matricula">&mdash;</div></div>
                </div>
                <div class="info-row">
                    <div class="icon-box"><i class="fas fa-shield-alt"></i></div>
                    <div><div class="label">Rol</div><div class="value" id="mi-rol">&mdash;</div></div>
                </div>
                <div class="info-row">
                    <div class="icon-box"><i class="fas fa-graduation-cap"></i></div>
                    <div><div class="label">Programa acad&eacute;mico</div><div class="value" id="mi-programa">&mdash;</div></div>
                </div>
                <div class="info-row">
                    <div class="icon-box"><i class="fas fa-phone"></i></div>
                    <div><div class="label">Tel&eacute;fono</div><div class="value" id="mi-telefono">&mdash;</div></div>
                </div>
                <div class="info-row">
                    <div class="icon-box"><i class="fas fa-calendar"></i></div>
                    <div><div class="label">Generaci&oacute;n</div><div class="value" id="mi-generacion">&mdash;</div></div>
                </div>
                <div class="info-row">
                    <div class="icon-box"><i class="fas fa-calendar-alt"></i></div>
                    <div><div class="label">Fecha de registro</div><div class="value" id="mi-fecha">&mdash;</div></div>
                </div>
            </div>

            <!-- Bot&oacute;n cambiar contrase&ntilde;a -->
            <div class="text-center mb-4">
                <button class="btn btn-outline-dark" onclick="$('#modalPassword').modal('show')">
                    <i class="fas fa-key mr-1"></i> Cambiar contrase&ntilde;a
                </button>
            </div>

            <?php if ($rol === 'alumno'): ?>
            <div id="mis-solicitudes" style="background:#fff;border-radius:10px;padding:24px 24px;box-shadow:0 2px 10px rgba(0,0,0,.07);">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0" style="color:#691C32;font-weight:700;">
                        <i class="fas fa-file-alt mr-2"></i>Mis Solicitudes
                    </h5>
                </div>

                <div class="d-flex flex-wrap mb-3" style="gap:10px;">
                    <button class="btn" style="background:#003876;color:#fff;font-weight:600;"
                            onclick="ocultarFormularios(); loadSolicitudes();">
                        <i class="fas fa-list mr-1"></i> Ver solicitudes
                    </button>
                    <button class="btn" style="background:#691C32;color:#fff;font-weight:600;"
                            onclick="mostrarFormulario('renovacion')">
                        <i class="fas fa-redo mr-1"></i> Solicitar renovaci&oacute;n
                    </button>
                    <button class="btn" style="background:#1a1a2e;color:#fff;font-weight:600;"
                            onclick="mostrarFormulario('nueva_asignacion')">
                        <i class="fas fa-plus mr-1"></i> Nuevo espacio
                    </button>
                    <button class="btn" style="background:#A57F2C;color:#fff;font-weight:600;"
                            onclick="mostrarFormulario('cancelacion')">
                        <i class="fas fa-ban mr-1"></i> Cancelar espacio
                    </button>
                </div>

                <div style="background:#fff;border-radius:8px;box-shadow:0 1px 4px rgba(0,0,0,.07);overflow:hidden;margin-bottom:24px;">
                    <div style="background:#1a1a2e;padding:12px 20px;">
                        <span style="color:#fff;font-weight:700;font-size:14px;">Historial de solicitudes</span>
                    </div>
                    <div class="table-responsive">
                        <table style="width:100%;border-collapse:collapse;font-size:13px;">
                            <thead>
                                <tr style="background:#f5f0f1;border-bottom:2px solid #691C32;">
                                    <th style="padding:10px 14px;color:#691C32;font-weight:600;">Tipo</th>
                                    <th style="padding:10px 14px;color:#691C32;font-weight:600;">Solicitante</th>
                                    <th style="padding:10px 14px;color:#691C32;font-weight:600;">Espacio</th>
                                    <th style="padding:10px 14px;color:#691C32;font-weight:600;text-align:center;">Fecha inicio</th>
                                    <th style="padding:10px 14px;color:#691C32;font-weight:600;text-align:center;">Fecha fin</th>
                                    <th style="padding:10px 14px;color:#691C32;font-weight:600;text-align:center;">Horario</th>
                                    <th style="padding:10px 14px;color:#691C32;font-weight:600;">Estado</th>
                                    <th style="padding:10px 14px;color:#691C32;font-weight:600;text-align:center;">Fecha solicitud</th>
                                    <th style="padding:10px 14px;color:#691C32;font-weight:600;text-align:center;">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tbody-solicitudes">
                                <tr><td colspan="9" class="text-center py-3 text-muted">Cargando...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div id="form-renovacion" class="form-solicitud d-none mb-4">
                    <div style="background:#fff;border-radius:8px;border-left:4px solid #691C32;box-shadow:0 1px 4px rgba(0,0,0,.07);padding:24px;">
                        <h6 style="font-weight:700;color:#691C32;margin-bottom:4px;">Solicitar renovaci&oacute;n de espacio</h6>
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label class="form-label-gov">Asignaci&oacute;n a renovar <span class="text-danger">*</span></label>
                                <select class="form-control form-control-sm sel-asignacion" id="renov-asignacion" required>
                                    <option value="">— Seleccionar —</option>
                                </select>
                            </div>
                            <div class="col-md-3 form-group">
                                <label class="form-label-gov">Fecha de inicio <span class="text-danger">*</span></label>
                                <input type="date" class="form-control form-control-sm" id="renov-fecha-inicio" required>
                            </div>
                            <div class="col-md-3 form-group">
                                <label class="form-label-gov">Fecha límite (automática)</label>
                                <input type="date" class="form-control form-control-sm" id="renov-fecha-fin" readonly>
                            </div>
                            <div class="col-md-3 form-group">
                                <label class="form-label-gov">Hora inicio</label>
                                <input type="time" class="form-control form-control-sm" id="renov-hora-inicio">
                            </div>
                            <div class="col-md-3 form-group">
                                <label class="form-label-gov">Hora fin</label>
                                <input type="time" class="form-control form-control-sm" id="renov-hora-fin">
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="form-label-gov">Motivo</label>
                                <textarea class="form-control form-control-sm" id="renov-motivo" rows="2"></textarea>
                            </div>
                        </div>
                        <?php include '../solicitudes/terminos.php'; ?>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="renov-acepta">
                            <label class="form-check-label" style="font-size:12px;" for="renov-acepta">
                                Acepto los t&eacute;rminos y condiciones de uso <span class="text-danger">*</span>
                            </label>
                        </div>
                        <div class="d-flex" style="gap:10px;">
                            <button class="btn btn-sm btnCancel" onclick="limpiarForm('renovacion')" type="button">
                                <i class="fas fa-eraser mr-1"></i> Limpiar
                            </button>
                            <button class="btn btn-sm" style="background:#691C32;color:#fff;" onclick="enviarSolicitud('renovacion')" type="button">
                                <i class="fas fa-paper-plane mr-1"></i> Enviar solicitud
                            </button>
                        </div>
                    </div>
                </div>

                <div id="form-nueva_asignacion" class="form-solicitud d-none mb-4">
                    <div style="background:#fff;border-radius:8px;border-left:4px solid #1a1a2e;box-shadow:0 1px 4px rgba(0,0,0,.07);padding:24px;">
                        <h6 style="font-weight:700;color:#1a1a2e;margin-bottom:4px;">Solicitar nuevo espacio</h6>
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label class="form-label-gov">Edificio <span class="text-danger">*</span></label>
                                <select class="form-control form-control-sm sel-edificio-nuevo" id="nuevo-id-edificio" required>
                                    <option value="">— Seleccionar —</option>
                                </select>
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="form-label-gov">Espacio solicitado <span class="text-danger">*</span></label>
                                <select class="form-control form-control-sm sel-espacio-nuevo" id="nuevo-id-espacio" required>
                                    <option value="">— Seleccionar —</option>
                                </select>
                            </div>
                            <div class="col-md-3 form-group">
                                <label class="form-label-gov">Fecha de inicio <span class="text-danger">*</span></label>
                                <input type="date" class="form-control form-control-sm" id="nuevo-fecha-inicio" required>
                            </div>
                            <div class="col-md-3 form-group">
                                <label class="form-label-gov">Fecha límite (automática)</label>
                                <input type="date" class="form-control form-control-sm" id="nuevo-fecha-fin" readonly>
                            </div>
                            <div class="col-md-3 form-group">
                                <label class="form-label-gov">Hora inicio</label>
                                <input type="time" class="form-control form-control-sm" id="nuevo-hora-inicio">
                            </div>
                            <div class="col-md-3 form-group">
                                <label class="form-label-gov">Hora fin</label>
                                <input type="time" class="form-control form-control-sm" id="nuevo-hora-fin">
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="form-label-gov">Motivo</label>
                                <textarea class="form-control form-control-sm" id="nuevo-motivo" rows="2"></textarea>
                            </div>
                        </div>
                        <?php include '../solicitudes/terminos.php'; ?>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="nuevo-acepta">
                            <label class="form-check-label" style="font-size:12px;" for="nuevo-acepta">
                                Acepto los t&eacute;rminos y condiciones de uso <span class="text-danger">*</span>
                            </label>
                        </div>
                        <div class="d-flex" style="gap:10px;">
                            <button class="btn btn-sm btnCancel" onclick="limpiarForm('nueva_asignacion')" type="button">
                                <i class="fas fa-eraser mr-1"></i> Limpiar
                            </button>
                            <button class="btn btn-sm" style="background:#1a1a2e;color:#fff;" onclick="enviarSolicitud('nueva_asignacion')" type="button">
                                <i class="fas fa-paper-plane mr-1"></i> Enviar solicitud
                            </button>
                        </div>
                    </div>
                </div>

                <div id="form-cancelacion" class="form-solicitud d-none mb-4">
                    <div style="background:#fff;border-radius:8px;border-left:4px solid #A57F2C;box-shadow:0 1px 4px rgba(0,0,0,.07);padding:24px;">
                        <h6 style="font-weight:700;color:#A57F2C;margin-bottom:4px;">Cancelar espacio</h6>
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label class="form-label-gov">Asignaci&oacute;n a cancelar <span class="text-danger">*</span></label>
                                <select class="form-control form-control-sm sel-asignacion" id="cancel-asignacion" required>
                                    <option value="">— Seleccionar —</option>
                                </select>
                            </div>
                            <div class="col-md-3 form-group">
                                <label class="form-label-gov">Fecha de cancelaci&oacute;n <span class="text-danger">*</span></label>
                                <input type="date" class="form-control form-control-sm" id="cancel-fecha-fin" required>
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="form-label-gov">Motivo de cancelaci&oacute;n</label>
                                <textarea class="form-control form-control-sm" id="cancel-motivo" rows="2"></textarea>
                            </div>
                        </div>
                        <?php include '../solicitudes/terminos.php'; ?>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="cancel-acepta">
                            <label class="form-check-label" style="font-size:12px;" for="cancel-acepta">
                                Acepto los t&eacute;rminos y condiciones de uso <span class="text-danger">*</span>
                            </label>
                        </div>
                        <div class="d-flex" style="gap:10px;">
                            <button class="btn btn-sm btnCancel" onclick="limpiarForm('cancelacion')" type="button">
                                <i class="fas fa-eraser mr-1"></i> Limpiar
                            </button>
                            <button class="btn btn-sm" style="background:#A57F2C;color:#fff;" onclick="enviarSolicitud('cancelacion')" type="button">
                                <i class="fas fa-paper-plane mr-1"></i> Enviar solicitud
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <br>
        <?php include '../components/footer/footer.php'; ?>
    </div>
</div>

<!-- MODAL CAMBIAR CONTRASE&Ntilde;A -->
<div class="modal fade" id="modalPassword" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background:#691C32;color:#fff;">
                <h5 class="modal-title">Cambiar contrase&ntilde;a</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Contrase&ntilde;a actual</label>
                    <div class="input-group">
                        <input type="password" class="form-control" id="currentPassword">
                        <div class="input-group-append">
                            <button class="btn btn-outline-secondary" type="button" onclick="togglePass('currentPassword')"><i class="fas fa-eye" id="eye-currentPassword"></i></button>
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label>Nueva contrase&ntilde;a</label>
                    <div class="input-group">
                        <input type="password" class="form-control" id="newPassword">
                        <div class="input-group-append">
                            <button class="btn btn-outline-secondary" type="button" onclick="togglePass('newPassword')"><i class="fas fa-eye" id="eye-newPassword"></i></button>
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label>Repetir contrase&ntilde;a</label>
                    <div class="input-group">
                        <input type="password" class="form-control" id="confirmPassword">
                        <div class="input-group-append">
                            <button class="btn btn-outline-secondary" type="button" onclick="togglePass('confirmPassword')"><i class="fas fa-eye" id="eye-confirmPassword"></i></button>
                        </div>
                    </div>
                </div>
                <small class="text-muted">M&iacute;n. 8 caracteres, 1 may&uacute;scula, 1 min&uacute;scula, 1 n&uacute;mero</small>
            </div>
            <div class="modal-footer">
                <button class="btn btnCancel" data-dismiss="modal">Cancelar</button>
                <button class="btn btn-success" onclick="saveMyPassword(<?= intval($id_usuario) ?>)">Guardar</button>
            </div>
        </div>
    </div>
</div>

<script src="../../vendor/js/jquery-3.6.0.min.js"></script>
<script src="../../vendor/js/popper.min.js"></script>
<script src="../../vendor/js/bootstrap.min.js"></script>
<script src="../../vendor/js/bootbox.min.js"></script>
<script src="../../vendor/js/toastr.min.js"></script>
<script src="../../assets/js/sidebar.js"></script>
<script src="../../controller/signin/script_login.js"></script>
<script src="../../controller/usuarios/script_usuarios.js"></script>
<?php if ($rol === 'alumno'): ?>
<script>
    window.ROL_ACTUAL = '<?= htmlspecialchars($rol, ENT_QUOTES, 'UTF-8') ?>';
</script>
<script src="../../controller/solicitudes/script_solicitudes.js?v=<?= time() ?>"></script>
<?php endif; ?>
<script>
    $(function () {
        $(".loader").fadeOut("slow");
        loadMiCuenta(<?= intval($id_usuario) ?>);
    });

    $("#modalPassword").on("hidden.bs.modal", function () {
        $(this).find("input[type='password']").val("");
        $(this).find("input[type='text']").attr("type", "password");
        $(this).find("[id^='eye-']").removeClass('fa-eye-slash').addClass('fa-eye');
    });

    function togglePass(id) {
        var inp = document.getElementById(id);
        var ico = document.getElementById('eye-' + id);
        if (inp.type === 'password') { inp.type = 'text'; ico.classList.replace('fa-eye', 'fa-eye-slash'); }
        else { inp.type = 'password'; ico.classList.replace('fa-eye-slash', 'fa-eye'); }
    }
</script>
</body>
</html>
