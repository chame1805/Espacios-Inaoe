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
    <title>Mi Cuenta - INAOE</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css"
          integrity="sha512-KfkfwYDsLkIlwQp6LFnl8zNdLGxu9YAA1QvwINks4PhcElQSvqcyVLLD9aMhXd13uQjoXtEKNosOWaZqXgel0g=="
          crossorigin="anonymous" referrerpolicy="no-referrer">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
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
    </style>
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
            <li><a href="../usuarios/usuarios.php"><i class="fas fa-users mr-2"></i>Usuarios</a></li>
            <?php elseif ($rol === 'alumno'): ?>
            <li><a href="../solicitudes/mis_solicitudes.php"><i class="fas fa-file-alt mr-2"></i>Mis Solicitudes</a></li>
            <li><a href="../asignaciones/asignaciones.php"><i class="fas fa-calendar-check mr-2"></i>Mis Asignaciones</a></li>
            <?php endif; ?>
            <li><a href="../usuarios/cuenta.php" class="active-link"><i class="fas fa-user mr-2"></i><?= htmlspecialchars($corto) ?></a></li>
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
                    <input type="password" class="form-control" id="currentPassword">
                </div>
                <div class="form-group">
                    <label>Nueva contrase&ntilde;a</label>
                    <input type="password" class="form-control" id="newPassword">
                </div>
                <div class="form-group">
                    <label>Repetir contrase&ntilde;a</label>
                    <input type="password" class="form-control" id="confirmPassword">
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

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.14.7/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/js/bootstrap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootbox.js/5.3.2/bootbox.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
<script src="../../assets/js/sidebar.js"></script>
<script src="../../controller/signin/script_login.js"></script>
<script src="../../controller/usuarios/script_usuarios.js"></script>
<script>
    $(function () {
        $(".loader").fadeOut("slow");
        loadMiCuenta(<?= intval($id_usuario) ?>);
    });

    $("#modalPassword").on("hidden.bs.modal", function () {
        $(this).find("input[type='password']").val("");
    });
</script>
</body>
</html>
