<?php
date_default_timezone_set("America/Mexico_City");
session_start();
header("Cache-Control: no-cache, must-revalidate");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");

if (!isset($_SESSION['username'])) {
    header("Location: ../../index.php");
    exit();
}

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

<div class="loader"></div>

<div id="wrapper">
    <div class="overlay"></div>

    <!-- SIDEBAR -->
    <nav class="navbar navbar-inverse fixed-top" id="sidebar-wrapper" role="navigation">
        <ul class="nav sidebar-nav">
            <div class="sidebar-header">
                <div class="sidebar-brand">
                    <span style="color:white;font-weight:bold;font-size:18px;">INAOE</span>
                </div>
            </div>
            <li><a href="../home/home.php"><i class="fas fa-home mr-2"></i>Inicio</a></li>
            <?php if ($rol === 'admin'): ?>
            <li><a href="../espacios/espacios.php"><i class="fas fa-door-open mr-2"></i>Espacios</a></li>
            <li><a href="../edificios/edificios.php"><i class="fas fa-building mr-2"></i>Edificios</a></li>
            <li><a href="../asignaciones/asignaciones.php" class="active-link"><i class="fas fa-calendar-check mr-2"></i>Asignaciones</a></li>
            <li><a href="../solicitudes/solicitudes.php"><i class="fas fa-file-alt mr-2"></i>Solicitudes</a></li>
            <li><a href="../usuarios/usuarios.php"><i class="fas fa-users mr-2"></i>Usuarios</a></li>
            <?php elseif ($rol === 'alumno'): ?>
            <li><a href="../solicitudes/mis_solicitudes.php"><i class="fas fa-file-alt mr-2"></i>Mis Solicitudes</a></li>
            <li><a href="../asignaciones/asignaciones.php" class="active-link"><i class="fas fa-calendar-check mr-2"></i>Mis Asignaciones</a></li>
            <?php endif; ?>
            <li><a href="../usuarios/cuenta.php"><i class="fas fa-user mr-2"></i><?= htmlspecialchars($corto) ?></a></li>
            <li><a href="#" id="btnLogout"><i class="fas fa-sign-out-alt mr-2"></i>Cerrar Sesión</a></li>
        </ul>
    </nav>

    <!-- PAGE CONTENT -->
    <div id="page-content-wrapper">

        <!-- Nav gob.mx -->
        <div class="container-fluid p-0">
            <nav class="navbar" style="background-color:#691C32;padding:7px 24px;">
                <a href="https://www.gob.mx/">
                    <img src="https://framework-gb.cdn.gob.mx/landing/img/logoheader.svg" height="28" alt="Gobierno de México">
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
                            <label>Usuario *</label>
                            <select class="form-control" id="sel-usuario" required>
                                <option value="">Seleccionar usuario...</option>
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Espacio *</label>
                            <select class="form-control" id="sel-espacio" required>
                                <option value="">Seleccionar espacio...</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label>Fecha inicio *</label>
                            <input type="date" class="form-control" id="inp-finicio" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Fecha fin *</label>
                            <input type="date" class="form-control" id="inp-ffin" required>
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

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.14.7/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/js/bootstrap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootbox.js/5.3.2/bootbox.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
<script src="../../assets/js/sidebar.js"></script>
<script src="../../controller/signin/script_login.js"></script>
<script src="../../controller/asignaciones/script_asignaciones.js"></script>
</body>
</html>
