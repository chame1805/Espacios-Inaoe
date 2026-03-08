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
    <title>Usuarios - INAOE</title>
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
            <li><a href="../asignaciones/asignaciones.php"><i class="fas fa-calendar-check mr-2"></i>Asignaciones</a></li>
            <li><a href="../solicitudes/solicitudes.php"><i class="fas fa-file-alt mr-2"></i>Solicitudes</a></li>
            <li><a href="../usuarios/usuarios.php" class="active-link"><i class="fas fa-users mr-2"></i>Usuarios</a></li>
            <?php endif; ?>
            <li><a href="../usuarios/cuenta.php"><i class="fas fa-user mr-2"></i><?= htmlspecialchars($corto) ?></a></li>
            <li><a href="#" id="btnLogout"><i class="fas fa-sign-out-alt mr-2"></i>Cerrar Sesi&oacute;n</a></li>
        </ul>
    </nav>

    <!-- PAGE CONTENT -->
    <div id="page-content-wrapper">

        <!-- Nav gob.mx -->
        <div class="container-fluid p-0">
            <nav class="navbar" style="background-color:#691C32;padding:7px 24px;">
                <a href="https://www.gob.mx/">
                    <img src="https://framework-gb.cdn.gob.mx/landing/img/logoheader.svg" height="28" alt="Gobierno de M&eacute;xico">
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
                <div class="seccionesEstatus"><li><a>Usuarios</a></li></div>
            </nav>
        </div>

        <!-- CONTENIDO -->
        <div class="container mt-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 style="color:#691C32;font-weight:700;"><i class="fas fa-users mr-2"></i>Gesti&oacute;n de Usuarios</h5>
                <?php if ($rol === 'admin'): ?>
                <button class="btn btn-outline-dark" onclick="newUser()"><i class="fas fa-plus mr-1"></i> Nuevo Usuario</button>
                <?php endif; ?>
            </div>

            <div class="card shadow-sm">
                <div class="card-header" style="background:#691C32;color:#fff;">
                    <i class="fas fa-list mr-1"></i> Usuarios registrados <span id="pf" class="badge badge-light ml-1">0</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered mb-0">
                            <thead style="background:#691C32;color:#fff;">
                                <tr>
                                    <th class="text-center">ID</th>
                                    <th>Nombre</th>
                                    <th>Correo</th>
                                    <th class="text-center">Matr&iacute;cula</th>
                                    <th class="text-center">Rol</th>
                                    <th>Programa</th>
                                    <th class="text-center">Registro</th>
                                    <th class="text-center">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="table-users"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <br><br>
        <?php include '../components/footer/footer.php'; ?>
    </div>
</div>

<!-- MODAL NUEVO / EDITAR USUARIO -->
<div class="modal fade" id="modalUsuario" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background:#691C32;color:#fff;">
                <h5 class="modal-title" id="modalUsuarioLabel">Nuevo Usuario</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form id="formUsuario">
                <div class="modal-body">
                    <input type="hidden" id="formUserId">
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Nombre completo *</label>
                            <input type="text" class="form-control" id="formNombre" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Correo institucional *</label>
                            <input type="email" class="form-control" id="formCorreo" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label>Matr&iacute;cula *</label>
                            <input type="text" class="form-control" id="formMatricula" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Tel&eacute;fono</label>
                            <input type="text" class="form-control" id="formTelefono">
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Generaci&oacute;n</label>
                            <input type="text" class="form-control" id="formGeneracion" placeholder="Ej. 2024">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Rol *</label>
                            <select class="form-control" id="sel-rol" required>
                                <option value="">Seleccione...</option>
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Programa acad&eacute;mico</label>
                            <select class="form-control" id="sel-programa">
                                <option value="">Sin programa</option>
                            </select>
                        </div>
                    </div>
                    <div class="row" id="passwordGroup">
                        <div class="col-md-6 form-group">
                            <label>Contrase&ntilde;a *</label>
                            <input type="password" class="form-control" id="formPassword">
                            <small class="text-muted">M&iacute;n. 8 caracteres, 1 may&uacute;scula, 1 min&uacute;scula, 1 n&uacute;mero</small>
                        </div>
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
<script src="../../controller/usuarios/script_usuarios.js"></script>
</body>
</html>
