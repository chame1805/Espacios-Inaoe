<?php
date_default_timezone_set("America/Mexico_City");
session_start();
header("Cache-Control: no-cache, must-revalidate");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");

if (!isset($_SESSION['username'])) {
    header("Location: ../../index.php");
    exit();
}

$nombre = $_SESSION['name']  ?? 'Usuario';
$rol    = $_SESSION['rol']   ?? '';
$corto  = strlen($nombre) > 20 ? substr($nombre, 0, 20) . '...' : $nombre;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitudes - INAOE</title>
    <link rel="stylesheet" href="../../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../../assets/css/fontawesome.all.min.css">
    <link rel="stylesheet" href="../../assets/css/estilos.css">
    <link rel="stylesheet" href="../../assets/css/sidebar.css">
    <link rel="stylesheet" href="../../assets/css/navInaoe.css">
    <link rel="stylesheet" href="../../assets/css/toastr.min.css">
    <style>
        .form-label-gov { font-size: 12px; font-weight: 600; color: #444; margin-bottom: 4px; display:block; }
        .btnCancel { background:#6d6e71; color:#fff; }
        .nav-tab-gov { background:none; border:none; color:rgba(255,255,255,.7); padding:14px 22px; font-size:13px; font-weight:600; cursor:pointer; border-bottom:3px solid transparent; transition:all .2s; outline:none; }
        .nav-tab-gov:hover, .nav-tab-gov.active { color:#fff; border-bottom-color:#fff; background:rgba(255,255,255,.1); }
        .btn-filtro { background:rgba(255,255,255,.12); border:1px solid rgba(255,255,255,.25); color:rgba(255,255,255,.8); padding:4px 12px; font-size:12px; font-weight:600; border-radius:4px; cursor:pointer; transition:all .2s; }
        .btn-filtro:hover, .btn-filtro.active { background:#fff; color:#1a1a2e; border-color:#fff; }
    </style>
</head>
<body>
<div class="loader"></div>

<div id="wrapper">
    <div class="overlay"></div>

    <nav class="navbar navbar-inverse fixed-top" id="sidebar-wrapper" role="navigation">
        <?php include '../components/nav/sidebar.php'; ?>
    </nav>

    <div id="page-content-wrapper">

        <div class="container-fluid p-0">
            <nav class="navbar" style="background-color:#691C32;padding:7px 24px;">
                <a href="https://www.gob.mx/">
                    <img src="../../assets/img/logoheader.svg" height="28" alt="Gobierno de México">
                </a>
                <div class="d-flex align-items-center" style="gap:20px;">
                    <a href="https://www.gob.mx/tramites" style="color:#fff;font-size:13px;text-decoration:none;">Trámites</a>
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
                <div class="seccionesEstatus"><li><a>Solicitudes</a></li></div>
            </nav>
        </div>

        <div id="info" class="d-none" style="background:#f2f4f7;min-height:calc(100vh - 180px);">

            <!-- ── Barra de tabs gobierno ──────────────────────────────── -->
            <div style="background:#691C32;padding:0 24px;display:flex;flex-wrap:wrap;box-shadow:0 2px 6px rgba(0,0,0,.18);">
                <button class="nav-tab-gov active" onclick="ocultarFormularios(); loadSolicitudes(); activarTab(this)">
                    <i class="fas fa-folder-open mr-1"></i> Mis Solicitudes
                </button>
                <?php if ($rol !== 'admin'): ?>
                <button class="nav-tab-gov" onclick="mostrarFormulario('renovacion'); activarTab(this)">
                    <i class="fas fa-redo mr-1"></i> Solicitar Renovación
                </button>
                <button class="nav-tab-gov" onclick="mostrarFormulario('nueva_asignacion'); activarTab(this)">
                    <i class="fas fa-plus-circle mr-1"></i> Solicitar Espacio
                </button>
                <button class="nav-tab-gov" onclick="mostrarFormulario('cancelacion'); activarTab(this)">
                    <i class="fas fa-ban mr-1"></i> Cancelar Espacio
                </button>
                <?php endif; ?>
            </div>

            <div class="px-4 py-4">

            <!-- Encabezado tarjeta -->
            <div style="background:#fff;border-radius:10px;border-left:5px solid #691C32;
                        padding:20px 24px;margin-bottom:24px;
                        box-shadow:0 1px 6px rgba(0,0,0,.08);display:flex;align-items:center;gap:18px;">
                <div style="width:52px;height:52px;background:#f5eaec;border-radius:10px;
                            display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                    <i class="fas fa-building" style="font-size:22px;color:#691C32;"></i>
                </div>
                <div>
                    <h5 style="color:#1a1a2e;font-weight:700;margin:0 0 4px;font-size:16px;">
                        <?= $rol === 'admin' ? 'Gestión de Solicitudes' : 'Gestión de Renovaciones y Solicitudes' ?>
                    </h5>
                    <p style="font-size:13px;color:#888;margin:0;">
                        <?= $rol === 'admin'
                            ? 'Revisa y gestiona todas las solicitudes de espacios'
                            : 'Consulta, solicita y administra tus espacios institucionales asignados' ?>
                    </p>
                </div>
            </div>

            <!-- Tabla de solicitudes -->
            <div id="tabla-solicitudes-wrapper" style="background:#fff;border-radius:8px;box-shadow:0 1px 4px rgba(0,0,0,.07);
                        overflow:hidden;margin-bottom:28px;">
                <div style="background:#1a1a2e;padding:12px 20px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
                    <div>
                        <span style="color:#fff;font-weight:700;font-size:14px;">
                            <i class="fas fa-folder mr-2"></i>
                            <?= $rol === 'admin' ? 'Todas las solicitudes' : 'Mis solicitudes' ?>
                        </span>
                        <small style="color:rgba(255,255,255,.6);margin-left:8px;font-size:12px;">
                            — <?= $rol === 'admin' ? 'Revisa y gestiona todas las solicitudes' : 'Consulta el estado de tus trámites registrados' ?>
                        </small>
                    </div>
                    <div style="display:flex;gap:6px;flex-wrap:wrap;">
                        <button class="btn-filtro active" data-filtro="todos" onclick="filtrarSolicitudes('todos',this)">Todas</button>
                        <button class="btn-filtro" data-filtro="pendiente" onclick="filtrarSolicitudes('pendiente',this)">Pendiente</button>
                        <button class="btn-filtro" data-filtro="aprobado" onclick="filtrarSolicitudes('aprobado',this)">Aprobadas</button>
                        <button class="btn-filtro" data-filtro="cancelado" onclick="filtrarSolicitudes('cancelado',this)">Cancelado</button>
                    </div>
                </div>
                <div class="table-responsive">
                    <table style="width:100%;border-collapse:collapse;font-size:13px;">
                        <thead>
                            <tr style="background:#691C32;">
                                <th style="padding:12px 16px;color:#fff;font-weight:600;white-space:nowrap;">Tipo</th>
                                <th style="padding:12px 16px;color:#fff;font-weight:600;white-space:nowrap;">Solicitante</th>
                                <th style="padding:12px 16px;color:#fff;font-weight:600;white-space:nowrap;">Espacio</th>
                                <th style="padding:12px 16px;color:#fff;font-weight:600;text-align:center;white-space:nowrap;">Fecha asignación de espacio</th>
                                <th style="padding:12px 16px;color:#fff;font-weight:600;text-align:center;white-space:nowrap;">Fecha límite del préstamo de oficina</th>
                                <th style="padding:12px 16px;color:#fff;font-weight:600;white-space:nowrap;">Estado</th>
                                <th style="padding:12px 16px;color:#fff;font-weight:600;text-align:center;white-space:nowrap;">Fecha solicitud</th>
                                <th style="padding:12px 16px;color:#fff;font-weight:600;text-align:center;white-space:nowrap;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-solicitudes">
                            <tr><td colspan="9" class="text-center py-3 text-muted">Cargando...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php if ($rol !== 'admin'): ?>

            <!-- ── FORMULARIO: Renovación ─────────────────────────────────── -->
            <div id="form-renovacion" class="form-solicitud d-none mb-4">
                <div style="background:#fff;border-radius:10px;box-shadow:0 1px 6px rgba(0,0,0,.09);overflow:hidden;">
                    <div style="background:#691C32;padding:16px 24px;display:flex;align-items:center;gap:14px;">
                        <div style="width:38px;height:38px;background:rgba(255,255,255,.15);border-radius:8px;
                                    display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                            <i class="fas fa-redo" style="color:#fff;font-size:15px;"></i>
                        </div>
                        <div>
                            <h6 style="color:#fff;font-weight:700;margin:0 0 2px;font-size:14px;">Solicitar renovación de espacio</h6>
                            <small style="color:rgba(255,255,255,.75);font-size:12px;">Complete los campos requeridos para continuar</small>
                        </div>
                    </div>
                    <div style="padding:24px;">
                    <!-- Info periodo activo -->
                    <div id="renov-periodo-info" class="alert alert-light border py-2 px-3 mb-3" style="font-size:13px;display:none;">
                        <i class="fas fa-calendar-check mr-1 text-success"></i>
                        <strong id="renov-periodo-label">—</strong>
                    </div>
                    <div id="renov-sin-periodo" class="alert alert-warning py-2 px-3 mb-3" style="font-size:13px;display:none;">
                        <i class="fas fa-exclamation-triangle mr-1"></i>
                        No hay un periodo activo. Contacta al administrador.
                    </div>
                    <div id="renov-limite-aviso" class="alert alert-danger py-2 px-3 mb-3" style="font-size:13px;display:none;">
                        <i class="fas fa-ban mr-1"></i>
                        <span id="renov-limite-texto"></span>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="form-label-gov">Quien lo solicita</label>
                            <input type="text" class="form-control form-control-sm" value="<?= htmlspecialchars($nombre) ?>" readonly style="background:#f5f5f5;">
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="form-label-gov">Asignación a renovar <span class="text-danger">*</span></label>
                            <select class="form-control form-control-sm sel-asignacion" id="renov-asignacion" required>
                                <option value="">— Seleccionar —</option>
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="form-label-gov">Fecha inicio del periodo <small class="text-muted">(automática)</small></label>
                            <input type="date" class="form-control form-control-sm" id="renov-fecha-inicio" readonly style="background:#f5f5f5;">
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="form-label-gov">Fecha fin del periodo <small class="text-muted">(automática)</small></label>
                            <input type="date" class="form-control form-control-sm" id="renov-fecha-fin" readonly style="background:#f5f5f5;">
                        </div>
                        <div class="col-md-12 form-group">
                            <label class="form-label-gov">Motivo</label>
                            <textarea class="form-control form-control-sm" id="renov-motivo" rows="3"
                                      placeholder="Motivo de la renovación"></textarea>
                        </div>
                    </div>
                    <?php include 'terminos.php'; ?>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="renov-acepta">
                        <label class="form-check-label" style="font-size:12px;" for="renov-acepta">
                            Acepto los términos y condiciones de uso <span class="text-danger">*</span>
                        </label>
                    </div>
                    <hr style="margin:0 0 16px;">
                    <div class="d-flex" style="gap:10px;">
                        <button class="btn btn-sm btnCancel" onclick="limpiarForm('renovacion')">
                            <i class="fas fa-eraser mr-1"></i> Limpiar
                        </button>
                        <button class="btn btn-sm" style="background:#691C32;color:#fff;"
                                onclick="enviarSolicitud('renovacion')">
                            <i class="fas fa-paper-plane mr-1"></i> Enviar solicitud
                        </button>
                    </div>
                    </div><!-- /padding -->
                </div>
            </div>

            <!-- ── FORMULARIO: Nuevo espacio ──────────────────────────────── -->
            <div id="form-nueva_asignacion" class="form-solicitud d-none mb-4">
                <div style="background:#fff;border-radius:10px;box-shadow:0 1px 6px rgba(0,0,0,.09);overflow:hidden;">
                    <div style="background:#003876;padding:16px 24px;display:flex;align-items:center;gap:14px;">
                        <div style="width:38px;height:38px;background:rgba(255,255,255,.15);border-radius:8px;
                                    display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                            <i class="fas fa-plus-circle" style="color:#fff;font-size:15px;"></i>
                        </div>
                        <div>
                            <h6 style="color:#fff;font-weight:700;margin:0 0 2px;font-size:14px;">Solicitar nuevo espacio</h6>
                            <small style="color:rgba(255,255,255,.75);font-size:12px;">Complete los campos requeridos para continuar</small>
                        </div>
                    </div>
                    <div style="padding:24px;">
                    <!-- Info periodo activo -->
                    <div id="nuevo-periodo-info" class="alert alert-light border py-2 px-3 mb-3" style="font-size:13px;display:none;">
                        <i class="fas fa-calendar-check mr-1 text-success"></i>
                        <strong id="nuevo-periodo-label">—</strong>
                    </div>
                    <div id="nuevo-sin-periodo" class="alert alert-warning py-2 px-3 mb-3" style="font-size:13px;display:none;">
                        <i class="fas fa-exclamation-triangle mr-1"></i>
                        No hay un periodo activo. Contacta al administrador.
                    </div>
                    <div id="nuevo-limite-aviso" class="alert alert-danger py-2 px-3 mb-3" style="font-size:13px;display:none;">
                        <i class="fas fa-ban mr-1"></i>
                        <span id="nuevo-limite-texto"></span>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="form-label-gov">Quien lo solicita</label>
                            <input type="text" class="form-control form-control-sm" value="<?= htmlspecialchars($nombre) ?>" readonly style="background:#f5f5f5;">
                        </div>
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
                        <div class="col-md-6 form-group">
                            <label class="form-label-gov">Fecha inicio del periodo <small class="text-muted">(automática)</small></label>
                            <input type="date" class="form-control form-control-sm" id="nuevo-fecha-inicio" readonly style="background:#f5f5f5;">
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="form-label-gov">Fecha fin del periodo <small class="text-muted">(automática)</small></label>
                            <input type="date" class="form-control form-control-sm" id="nuevo-fecha-fin" readonly style="background:#f5f5f5;">
                        </div>
                    </div>
                    <?php include 'terminos.php'; ?>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="nuevo-acepta">
                        <label class="form-check-label" style="font-size:12px;" for="nuevo-acepta">
                            Acepto los términos y condiciones de uso <span class="text-danger">*</span>
                        </label>
                    </div>
                    <hr style="margin:0 0 16px;">
                    <div class="d-flex" style="gap:10px;">
                        <button class="btn btn-sm btnCancel" onclick="limpiarForm('nueva_asignacion')">
                            <i class="fas fa-eraser mr-1"></i> Limpiar
                        </button>
                        <button class="btn btn-sm" style="background:#003876;color:#fff;"
                                onclick="enviarSolicitud('nueva_asignacion')">
                            <i class="fas fa-paper-plane mr-1"></i> Enviar solicitud
                        </button>
                    </div>
                    </div><!-- /padding -->
                </div>
            </div>

            <!-- ── FORMULARIO: Cancelar espacio ───────────────────────────── -->
            <div id="form-cancelacion" class="form-solicitud d-none mb-4">
                <div style="background:#fff;border-radius:10px;box-shadow:0 1px 6px rgba(0,0,0,.09);overflow:hidden;">
                    <div style="background:#A57F2C;padding:16px 24px;display:flex;align-items:center;gap:14px;">
                        <div style="width:38px;height:38px;background:rgba(255,255,255,.15);border-radius:8px;
                                    display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                            <i class="fas fa-ban" style="color:#fff;font-size:15px;"></i>
                        </div>
                        <div>
                            <h6 style="color:#fff;font-weight:700;margin:0 0 2px;font-size:14px;">Cancelar espacio</h6>
                            <small style="color:rgba(255,255,255,.75);font-size:12px;">Complete los campos requeridos para continuar</small>
                        </div>
                    </div>
                    <div style="padding:24px;">
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="form-label-gov">Quien lo solicita</label>
                            <input type="text" class="form-control form-control-sm" value="<?= htmlspecialchars($nombre) ?>" readonly style="background:#f5f5f5;">
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="form-label-gov">Asignación a cancelar <span class="text-danger">*</span></label>
                            <select class="form-control form-control-sm sel-asignacion" id="cancel-asignacion" required>
                                <option value="">— Seleccionar —</option>
                            </select>
                        </div>
                        <div class="col-md-3 form-group">
                            <label class="form-label-gov">Fecha de cancelación <span class="text-danger">*</span></label>
                            <input type="date" class="form-control form-control-sm" id="cancel-fecha-fin" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="form-label-gov">Motivo de cancelación</label>
                            <textarea class="form-control form-control-sm" id="cancel-motivo" rows="3"
                                      placeholder="Motivo de la cancelación"></textarea>
                        </div>
                    </div>
                    <?php include 'terminos.php'; ?>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="cancel-acepta">
                        <label class="form-check-label" style="font-size:12px;" for="cancel-acepta">
                            Acepto los términos y condiciones de uso <span class="text-danger">*</span>
                        </label>
                    </div>
                    <hr style="margin:0 0 16px;">
                    <div class="d-flex" style="gap:10px;">
                        <button class="btn btn-sm btnCancel" onclick="limpiarForm('cancelacion')">
                            <i class="fas fa-eraser mr-1"></i> Limpiar
                        </button>
                        <button class="btn btn-sm" style="background:#A57F2C;color:#fff;"
                                onclick="enviarSolicitud('cancelacion')">
                            <i class="fas fa-paper-plane mr-1"></i> Enviar solicitud
                        </button>
                    </div>
                    </div><!-- /padding -->
                </div>
            </div>

            <?php endif; ?>

            </div><!-- /px-4 -->
        </div>

        <br><br>
        <?php include '../components/footer/footer.php'; ?>
    </div>
</div>

<!-- Modal confirmación solicitud enviada -->
<div class="modal fade" id="modalSolicitudEnviada" tabindex="-1" role="dialog" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content" style="border:none;border-radius:16px;overflow:hidden;">
            <div style="background:#28a745;padding:32px 24px 20px;text-align:center;">
                <div style="width:70px;height:70px;background:#fff;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;margin-bottom:14px;">
                    <i class="fas fa-check" style="font-size:34px;color:#28a745;"></i>
                </div>
                <h4 style="color:#fff;font-weight:700;margin:0;">¡Solicitud enviada!</h4>
            </div>
            <div class="modal-body text-center" style="padding:28px 32px;">
                <p style="font-size:16px;color:#333;margin-bottom:8px;">
                    Tu solicitud de espacio ha sido recibida correctamente.
                </p>
                <p style="font-size:14px;color:#666;margin-bottom:20px;">
                    Queda <strong>en espera de confirmación</strong> por parte del administrador.<br>
                    Recibirás un correo cuando sea aprobada o rechazada.
                </p>
                <div class="alert alert-info py-2 px-3" style="font-size:13px;border-radius:8px;">
                    <i class="fas fa-envelope mr-1"></i>
                    También te enviamos un correo de confirmación a tu cuenta institucional.
                </div>
            </div>
            <div class="modal-footer justify-content-center" style="border:none;padding-bottom:24px;">
                <button type="button" class="btn btn-success px-5" data-dismiss="modal" style="border-radius:8px;font-size:15px;">
                    Entendido
                </button>
            </div>
        </div>
    </div>
</div>

<script src="../../assets/js/jquery-3.6.0.min.js"></script>
<script src="../../assets/js/popper.min.js"></script>
<script src="../../assets/js/bootstrap.min.js"></script>
<script src="../../assets/js/bootbox.min.js"></script>
<script src="../../assets/js/sidebar.js"></script>
<script src="../../controller/signin/script_login.js"></script>
<script src="../../assets/js/toastr.min.js"></script>
<script>
    window.ROL_ACTUAL = '<?= htmlspecialchars($rol, ENT_QUOTES, 'UTF-8') ?>';
</script>
<script src="../../controller/solicitudes/script_solicitudes.js?v=<?= time() ?>"></script>
</body>
</html>
