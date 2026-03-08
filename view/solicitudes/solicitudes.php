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
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css"
          integrity="sha512-KfkfwYDsLkIlwQp6LFnl8zNdLGxu9YAA1QvwINks4PhcElQSvqcyVLLD9aMhXd13uQjoXtEKNosOWaZqXgel0g=="
          crossorigin="anonymous" referrerpolicy="no-referrer">
    <link rel="stylesheet" href="../../assets/css/estilos.css">
    <link rel="stylesheet" href="../../assets/css/sidebar.css">
    <link rel="stylesheet" href="../../assets/css/navInaoe.css">
</head>
<body>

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
            <li><a href="../espacios/espacios.php"><i class="fas fa-door-open mr-2"></i>Espacios</a></li>
            <li><a href="../edificios/edificios.php"><i class="fas fa-building mr-2"></i>Edificios</a></li>
            <li><a href="../asignaciones/asignaciones.php"><i class="fas fa-calendar-check mr-2"></i>Asignaciones</a></li>
            <li><a href="../solicitudes/solicitudes.php" class="active-link"><i class="fas fa-file-alt mr-2"></i>Solicitudes</a></li>
            <li><a href="../usuarios/usuarios.php"><i class="fas fa-users mr-2"></i>Usuarios</a></li>
            <?php elseif ($rol === 'alumno'): ?>
            <li><a href="../solicitudes/mis_solicitudes.php"><i class="fas fa-file-alt mr-2"></i>Mis Solicitudes</a></li>
            <li><a href="../asignaciones/asignaciones.php"><i class="fas fa-calendar-check mr-2"></i>Mis Asignaciones</a></li>
            <?php endif; ?>
            <li><a href="../usuarios/cuenta.php"><i class="fas fa-user mr-2"></i><?= htmlspecialchars($corto) ?></a></li>
            <li><a href="#" id="btnLogout"><i class="fas fa-sign-out-alt mr-2"></i>Cerrar Sesión</a></li>
        </ul>
    </nav>

    <div id="page-content-wrapper">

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
                <div class="seccionesEstatus"><li><a>Solicitudes</a></li></div>
            </nav>
        </div>

        <div class="container mt-4">
            <h5 style="color:#691C32;font-weight:700;"><i class="fas fa-file-alt mr-2"></i>Solicitudes</h5>
            <div class="alert alert-info mt-4">
                <i class="fas fa-info-circle mr-2"></i>
                Módulo de solicitudes en desarrollo. Próximamente podrás gestionar solicitudes de espacios.
            </div>
        </div>

        <br><br>
        <?php include '../components/footer/footer.php'; ?>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.14.7/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/js/bootstrap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootbox.js/5.3.2/bootbox.min.js"></script>
<script src="../../assets/js/sidebar.js"></script>
<script src="../../controller/signin/script_login.js"></script>
</body>
</html>
