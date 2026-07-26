<?php
date_default_timezone_set("America/Mexico_City");
require_once __DIR__ . '/../../vendor/autoload.php';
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
    <title>Asignaciones - INAOE</title>
    <link rel="stylesheet" href="../../vendor/css/bootstrap.min.css">
    <link rel="stylesheet" href="../../vendor/css/fontawesome.all.min.css">
    <link rel="stylesheet" href="../../vendor/css/toastr.min.css">
    <link rel="stylesheet" href="../../assets/css/estilos.css">
    <link rel="stylesheet" href="../../assets/css/sidebar.css">
    <link rel="stylesheet" href="../../assets/css/navInaoe.css">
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
                <div class="seccionesEstatus"><li><a>Asignaciones</a></li></div>
            </nav>
        </div>

        <!-- CONTENIDO -->
        <div class="container mt-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 style="color:#691C32;font-weight:700;"><i class="fas fa-calendar-check mr-2"></i>Gestión de Asignaciones</h5>
                <?php if ($rol === 'admin'): ?>
                <button class="btn btn-outline-dark" onclick="nuevaAsignacion()"><i class="fas fa-plus mr-1"></i> Nueva Asignación</button>
                <?php endif; ?>
            </div>

            <input type="hidden" id="id_admin_session" value="<?= intval($id_usuario) ?>">

            <div class="card shadow-sm" id="info">
                <div class="card-header" style="background:#691C32;color:#fff;">
                    <i class="fas fa-list mr-1"></i> Asignaciones registradas <span id="count-asignaciones" class="badge badge-light ml-1">0</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered mb-0" id="tabla-asignaciones">
                            <thead style="background:#691C32;color:#fff;">
                                <tr>
                                    <th class="text-center">ID</th>
                                    <th>Alumno</th>
                                    <th class="text-center">Espacio</th>
                                    <th class="text-center">Inicio</th>
                                    <th class="text-center">Fin</th>
                                    <th class="text-center">Horario</th>
                                    <th class="text-center">Estado</th>
                                    <th class="text-center">Acciones</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <br><br>
        <?php include '../components/footer/footer.php'; ?>
    </div>
</div>

<!-- MODAL NUEVA ASIGNACIÓN -->
<div class="modal fade" id="modalAsignacion" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background:#691C32;color:#fff;">
                <h5 class="modal-title" id="modalAsignacionLabel">Nueva Asignación</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form id="form-asignacion">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Alumno <span class="text-danger">*</span></label>
                            <select class="form-control" id="sel-usuario" required>
                                <option value="">Seleccionar alumno...</option>
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Espacio <span class="text-danger">*</span></label>
                            <select class="form-control" id="sel-espacio" required>
                                <option value="">Seleccionar espacio...</option>
                            </select>
                        </div>
                    </div>

                    <!-- Info de la fórmula calculada -->
                    <div id="info-formula" class="alert alert-info py-2 px-3 mb-3" style="font-size:13px;display:none;"></div>

                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label>Fecha inicio</label>
                            <input type="date" class="form-control" id="inp-finicio" readonly>
                            <small class="text-muted">Se asigna la fecha de hoy</small>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Fecha límite <small class="text-muted">(automática)</small></label>
                            <input type="date" class="form-control" id="inp-ffin" readonly>
                            <small class="text-muted">Calculada según fecha de ingreso + nivel</small>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Días de horario</label>
                            <input type="text" class="form-control" id="inp-horario" placeholder="Ej. L-V">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label>Hora inicio</label>
                            <input type="time" class="form-control" id="inp-hinicio">
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Hora fin</label>
                            <input type="time" class="form-control" id="inp-hfin">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Observaciones</label>
                        <textarea class="form-control" id="inp-obs" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btnCancel" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success">Guardar</button>
                </div>
            </form>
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
<script src="../../controller/asignaciones/script_asignaciones.js"></script>
</body>
</html>
