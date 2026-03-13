<?php
date_default_timezone_set("America/Mexico_City");
session_start();
header("Cache-Control: no-cache, must-revalidate");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");

if (!isset($_SESSION['username'])) {
    header("Location: ../../index.php");
    exit();
}

$nombre = $_SESSION['name']        ?? 'Usuario';
$rol    = $_SESSION['rol']         ?? '';
$corto  = strlen($nombre) > 20 ? substr($nombre, 0, 20) . '...' : $nombre;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Espacios Académicos - INAOE</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css"
          integrity="sha512-KfkfwYDsLkIlwQp6LFnl8zNdLGxu9YAA1QvwINks4PhcElQSvqcyVLLD9aMhXd13uQjoXtEKNosOWaZqXgel0g=="
          crossorigin="anonymous" referrerpolicy="no-referrer">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <link rel="stylesheet" href="../../assets/css/estilos.css">
    <link rel="stylesheet" href="../../assets/css/sidebar.css">
    <link rel="stylesheet" href="../../assets/css/navInaoe.css">
</head>
<body>

<!-- ░░░ LOADER ░░░ -->
<div class="loader"></div>

<!-- ░░░ SIDEBAR WRAPPER ░░░ -->
<div id="wrapper">
    <div class="overlay"></div>

    <nav class="navbar navbar-inverse fixed-top" id="sidebar-wrapper" role="navigation">
        <?php include '../components/nav/sidebar.php'; ?>
    </nav>

    <!-- ░░░ PAGE CONTENT ░░░ -->
    <div id="page-content-wrapper">

        <!-- Nav gob.mx -->
        <div class="container-fluid p-0">
            <nav class="navbar" style="background-color:#691C32;padding:7px 24px;">
                <a href="https://www.gob.mx/">
                    <img src="https://framework-gb.cdn.gob.mx/landing/img/logoheader.svg" height="28" alt="Gobierno de México">
                </a>
                <div class="d-flex align-items-center" style="gap:20px;">
                    <a href="https://www.gob.mx/tramites"  style="color:#fff;font-size:13px;text-decoration:none;">Trámites</a>
                    <a href="https://www.gob.mx/gobierno"  style="color:#fff;font-size:13px;text-decoration:none;">Gobierno</a>
                    <a href="https://www.gob.mx/busqueda"  style="color:#fff;font-size:13px;text-decoration:none;"><i class="fas fa-search"></i></a>
                </div>
            </nav>
            <!-- Nav INAOE -->
            <nav class="navbarINAOE" style="display:flex;align-items:center;justify-content:space-between;padding:0 24px;">
                <div class="d-flex align-items-center" style="gap:14px;">
                    <button type="button" class="hamburger animated fadeInLeft is-closed" data-toggle="offcanvas">
                        <span class="hamb-top"></span><span class="hamb-middle"></span><span class="hamb-bottom"></span>
                    </button>
                    <div class="seccionesINAOE">
                        <li><a href="https://www.inaoep.mx/">INAOE</a></li>
                    </div>
                </div>
                <div class="seccionesEstatus">
                    <li><a>Espacios Académicos</a></li>
                </div>
            </nav>
        </div>

        <!-- ░░░ CONTENIDO ░░░ -->
        <div id="info" class="d-none container-fluid mt-4 px-4">

            <!-- Encabezado -->
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0" style="color:#691C32;font-weight:700;">
                    <i class="fas fa-door-open mr-2"></i>Gestión de Espacios Académicos
                </h5>
                <?php if ($rol === 'admin'): ?>
                <button class="btn btn-success" onclick="nuevaReservacion()">
                    <i class="fas fa-plus mr-1"></i> Nueva Reservación
                </button>
                <?php endif; ?>
            </div>

            <!-- Tabla -->
            <div class="card shadow-sm">
                <div class="card-header" style="background:#691C32;color:#fff;">
                    <i class="fas fa-list mr-2"></i>Reservaciones recientes
                    <span id="count-espacios" class="badge badge-light ml-2">0</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered mb-0" id="tabla-espacios">
                            <thead style="background:#691C32;color:#fff;">
                                <tr>
                                    <th class="text-center">Espacio</th>
                                    <th class="text-center">Usuario</th>
                                    <th class="text-center">Horario</th>
                                    <th class="text-center">Estado</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <!-- fin #info -->

        <br><br>
        <?php include '../components/footer/footer.php'; ?>
    </div>
    <!-- fin #page-content-wrapper -->
</div>
<!-- fin #wrapper -->

<!-- ░░░ MODAL ESPACIO ░░░ -->
<div class="modal fade" id="modalEspacio" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background:#691C32;color:#fff;">
                <h5 class="modal-title" id="modalEspacioLabel">Nueva Reservación</h5>
                <button type="button" class="close" data-dismiss="modal" style="color:#fff;">
                    <span>&times;</span>
                </button>
            </div>
            <form id="form-espacio">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Espacio <span class="text-danger">*</span></label>
                            <select class="form-control" id="sel-espacio" required>
                                <option value="">Seleccionar...</option>
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Usuario <span class="text-danger">*</span></label>
                            <select class="form-control" id="sel-usuario" required>
                                <option value="">Seleccionar...</option>
                            </select>
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Hora inicio <span class="text-danger">*</span></label>
                            <input type="time" class="form-control" id="inp-hora-inicio" required>
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Hora fin <span class="text-danger">*</span></label>
                            <input type="time" class="form-control" id="inp-hora-fin" required>
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Fecha inicio <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="inp-fecha-inicio" required>
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Fecha fin <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="inp-fecha-fin" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Estado <span class="text-danger">*</span></label>
                            <select class="form-control" id="sel-estado-res" required>
                                <option value="aprobado">Activa</option>
                                <option value="pendiente">Pendiente</option>
                                <option value="en_revision">En revisión</option>
                                <option value="rechazado">Rechazado</option>
                                <option value="completado">Completado</option>
                                <option value="cancelado">Cancelado</option>
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Observaciones</label>
                            <textarea class="form-control" id="inp-observaciones" rows="2" maxlength="300"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btnCancel" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success-guardar">
                        <i class="fas fa-save mr-1"></i> Guardar
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js" integrity="sha256-/xUj+3OJU5yExlq6GSYGSHk7tPXikynS7ogEvDej/m4=" crossorigin="anonymous"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.14.7/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/js/bootstrap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootbox.js/5.3.2/bootbox.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
<script src="../../assets/js/sidebar.js"></script>
<script src="../../controller/espacios/script_espacios.js?v=<?= time() ?>"></script>
</body>
</html>
