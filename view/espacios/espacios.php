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
        <ul class="nav sidebar-nav">
            <div class="sidebar-header">
                <div class="sidebar-brand">
                    <span style="color:white;font-weight:bold;font-size:18px;">INAOE</span>
                </div>
            </div>

            <li><a href="../home/home.php"><i class="fas fa-home mr-2"></i>Inicio</a></li>

            <?php if ($rol === 'admin'): ?>
            <li><a href="../espacios/espacios.php"  class="active-link"><i class="fas fa-door-open mr-2"></i>Espacios</a></li>
            <li><a href="../edificios/edificios.php"><i class="fas fa-building mr-2"></i>Edificios</a></li>
            <li><a href="../asignaciones/asignaciones.php"><i class="fas fa-calendar-check mr-2"></i>Asignaciones</a></li>
            <li><a href="../solicitudes/solicitudes.php"><i class="fas fa-file-alt mr-2"></i>Solicitudes</a></li>
            <li><a href="../usuarios/usuarios.php"><i class="fas fa-users mr-2"></i>Usuarios</a></li>
            <?php endif; ?>

            <?php if ($rol === 'alumno'): ?>
            <li><a href="../solicitudes/mis_solicitudes.php"><i class="fas fa-file-alt mr-2"></i>Mis Solicitudes</a></li>
            <li><a href="../asignaciones/mis_asignaciones.php"><i class="fas fa-calendar-check mr-2"></i>Mis Asignaciones</a></li>
            <?php endif; ?>

            <li>
                <a href="../usuarios/cuenta.php">
                    <i class="fas fa-user mr-2"></i><?= htmlspecialchars($corto) ?>
                </a>
            </li>
            <li><a href="#" id="btnLogout"><i class="fas fa-sign-out-alt mr-2"></i>Cerrar Sesión</a></li>
        </ul>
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
                <button class="btn btn-success" onclick="nuevoEspacio()">
                    <i class="fas fa-plus mr-1"></i> Nuevo Espacio
                </button>
                <?php endif; ?>
            </div>

            <!-- Tabla -->
            <div class="card shadow-sm">
                <div class="card-header" style="background:#691C32;color:#fff;">
                    <i class="fas fa-list mr-2"></i>Espacios registrados
                    <span id="count-espacios" class="badge badge-light ml-2">0</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered mb-0" id="tabla-espacios">
                            <thead style="background:#691C32;color:#fff;">
                                <tr>
                                    <th class="text-center">Código</th>
                                    <th>Nombre</th>
                                    <th class="text-center">Edificio</th>
                                    <th class="text-center">Piso</th>
                                    <th class="text-center">Cap.</th>
                                    <th class="text-center">Tipo</th>
                                    <th class="text-center">Estado</th>
                                    <th class="text-center">Proy/AC/Net</th>
                                    <?php if ($rol === 'admin'): ?>
                                    <th class="text-center">Acciones</th>
                                    <?php endif; ?>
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
                <h5 class="modal-title" id="modalEspacioLabel">Espacio</h5>
                <button type="button" class="close" data-dismiss="modal" style="color:#fff;">
                    <span>&times;</span>
                </button>
            </div>
            <form id="form-espacio">
                <div class="modal-body">
                    <input type="hidden" id="id_espacio_edit">
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Edificio <span class="text-danger">*</span></label>
                            <select class="form-control select-edificio" id="sel-edificio" required></select>
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Código <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="inp-codigo" maxlength="20" required>
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Piso <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="inp-piso" min="1" value="1" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Nombre del espacio</label>
                            <input type="text" class="form-control" id="inp-nombre" maxlength="100">
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Capacidad <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="inp-capacidad" min="1" value="1" required>
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Tipo <span class="text-danger">*</span></label>
                            <select class="form-control" id="sel-tipo" required>
                                <option value="cubiculo">Cubículo</option>
                                <option value="aula">Aula</option>
                                <option value="laboratorio">Laboratorio</option>
                                <option value="auditorio">Auditorio</option>
                                <option value="sala_reuniones">Sala de Reuniones</option>
                                <option value="biblioteca">Biblioteca</option>
                                <option value="otro">Otro</option>
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Estado <span class="text-danger">*</span></label>
                            <select class="form-control" id="sel-estado" required>
                                <option value="disponible">Disponible</option>
                                <option value="ocupado">Ocupado</option>
                                <option value="reservado">Reservado</option>
                                <option value="mantenimiento">Mantenimiento</option>
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Descripción</label>
                            <textarea class="form-control" id="inp-descripcion" rows="2" maxlength="300"></textarea>
                        </div>
                        <div class="col-12 form-group">
                            <label class="mr-4">
                                <input type="checkbox" id="chk-proyector"> &nbsp;Proyector
                            </label>
                            <label class="mr-4">
                                <input type="checkbox" id="chk-ac"> &nbsp;Aire acondicionado
                            </label>
                            <label>
                                <input type="checkbox" id="chk-internet" checked> &nbsp;Internet
                            </label>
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
<script src="../../controller/espacios/script_espacios.js"></script>
</body>
</html>
