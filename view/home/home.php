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

// Stats desde BD
require_once '../../model/db_connection.php';
$statsEsp  = ['total'=>0,'disponibles'=>0,'ocupados'=>0,'reservados'=>0];
$statsAsig = ['activas'=>0,'vencidas'=>0];
try {
    $con = new DBconnection();
    $con->openDB();
    $r = $con->query("SELECT COUNT(*) AS total,
                             COUNT(*) FILTER (WHERE estado_actual='disponible') AS disponibles,
                             COUNT(*) FILTER (WHERE estado_actual='ocupado')    AS ocupados,
                             COUNT(*) FILTER (WHERE estado_actual='reservado')  AS reservados
                      FROM espacios WHERE activo=true");
    if ($r) $statsEsp = pg_fetch_assoc($r);

    $r2 = $con->query("SELECT COUNT(*) FILTER (WHERE estado_asignacion='aprobado' AND fecha_fin >= CURRENT_DATE) AS activas,
                              COUNT(*) FILTER (WHERE fecha_fin < CURRENT_DATE)                                   AS vencidas
                       FROM asignaciones_espacios");
    if ($r2) $statsAsig = pg_fetch_assoc($r2);
    $con->closeDB();
} catch (Exception $e) {}

$fechaHora = date('j \d\e F \d\e Y');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inicio - INAOE</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css"
          integrity="sha512-KfkfwYDsLkIlwQp6LFnl8zNdLGxu9YAA1QvwINks4PhcElQSvqcyVLLD9aMhXd13uQjoXtEKNosOWaZqXgel0g=="
          crossorigin="anonymous" referrerpolicy="no-referrer">
    <link rel="stylesheet" href="../../assets/css/estilos.css">
    <link rel="stylesheet" href="../../assets/css/sidebar.css">
    <link rel="stylesheet" href="../../assets/css/navInaoe.css">
    <style>
        .stat-card {
            border-left: 5px solid #691C32;
            border-radius: 8px;
            background: #fff;
            padding: 20px 24px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.07);
        }
        .stat-card .stat-num {
            font-size: 36px;
            font-weight: 700;
            color: #691C32;
            line-height: 1;
        }
        .stat-card .stat-label {
            font-size: 13px;
            color: #666;
            margin-top: 4px;
        }
        .stat-card .stat-icon {
            font-size: 34px;
            color: #A57F2C;
            opacity: 0.7;
        }
        .stat-card.green  { border-left-color: #28a745; }
        .stat-card.green  .stat-num { color: #28a745; }
        .stat-card.gold   { border-left-color: #A57F2C; }
        .stat-card.gold   .stat-num { color: #A57F2C; }
        .stat-card.red    { border-left-color: #dc3545; }
        .stat-card.red    .stat-num { color: #dc3545; }
        .stat-card.orange { border-left-color: #fd7e14; }
        .stat-card.orange .stat-num { color: #fd7e14; }

        .module-card {
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.09);
            transition: transform .18s, box-shadow .18s;
            text-decoration: none !important;
            color: inherit;
            display: block;
        }
        .module-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 6px 18px rgba(0,0,0,0.14);
        }
        .module-card .mc-header {
            background: #691C32;
            color: #fff;
            padding: 20px;
            text-align: center;
        }
        .module-card .mc-header i { font-size: 36px; }
        .module-card .mc-body {
            background: #fff;
            padding: 16px;
            text-align: center;
        }
        .module-card .mc-title {
            font-weight: 700;
            font-size: 15px;
            color: #333;
        }
        .module-card .mc-desc {
            font-size: 12px;
            color: #777;
            margin-top: 4px;
        }
        .card-bienvenida {
            background: linear-gradient(135deg, #691C32 0%, #9e2a47 100%);
            color: #fff;
            border-radius: 12px;
            padding: 28px 32px;
            margin-bottom: 28px;
        }
    </style>
</head>
<body>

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
            <li><a href="../home/home.php" class="active-link"><i class="fas fa-home mr-2"></i>Inicio</a></li>

            <?php if ($rol === 'admin'): ?>
            <li><a href="../espacios/espacios.php"><i class="fas fa-door-open mr-2"></i>Espacios</a></li>
            <li><a href="../edificios/edificios.php"><i class="fas fa-building mr-2"></i>Edificios</a></li>
            <li><a href="../asignaciones/asignaciones.php"><i class="fas fa-calendar-check mr-2"></i>Asignaciones</a></li>
            <li><a href="../solicitudes/solicitudes.php"><i class="fas fa-file-alt mr-2"></i>Solicitudes</a></li>
            <li><a href="../usuarios/usuarios.php"><i class="fas fa-users mr-2"></i>Usuarios</a></li>
            <?php elseif ($rol === 'alumno'): ?>
            <li><a href="../solicitudes/mis_solicitudes.php"><i class="fas fa-file-alt mr-2"></i>Mis Solicitudes</a></li>
            <li><a href="../asignaciones/asignaciones.php"><i class="fas fa-calendar-check mr-2"></i>Mis Asignaciones</a></li>
            <?php elseif ($rol === 'tutor' || $rol === 'comite'): ?>
            <li><a href="../espacios/espacios.php"><i class="fas fa-door-open mr-2"></i>Ver Espacios</a></li>
            <?php endif; ?>

            <li><a href="../usuarios/cuenta.php"><i class="fas fa-user mr-2"></i><?= htmlspecialchars($corto) ?></a></li>
            <li><a href="#" id="btnLogout"><i class="fas fa-sign-out-alt mr-2"></i>Cerrar Sesión</a></li>
        </ul>
    </nav>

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
                    <li><a>Sistema de Administración de Espacios</a></li>
                </div>
            </nav>
        </div>

        <!-- CONTENIDO -->
        <div class="container-fluid mt-4 px-4">

            <!-- Bienvenida -->
            <div class="card-bienvenida">
                <div class="d-flex align-items-center" style="gap:20px;">
                    <div style="width:60px;height:60px;border:3px solid rgba(255,255,255,0.4);border-radius:50%;
                                display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                        <i class="fas fa-user" style="font-size:24px;opacity:.85;"></i>
                    </div>
                    <div>
                        <h4 class="mb-1" style="font-weight:700;">Bienvenido, <?= htmlspecialchars($nombre) ?></h4>
                        <p class="mb-0" style="opacity:.8;font-size:14px;">
                            Rol: <span class="gov-style-label" style="font-size:11px;padding:2px 10px;"><?= htmlspecialchars(strtoupper($rol)) ?></span>
                            &nbsp;·&nbsp; <?= $fechaHora ?>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Tarjetas de estadísticas -->
            <?php if ($rol === 'admin' || $rol === 'tutor' || $rol === 'comite'): ?>
            <div class="row mb-4">
                <div class="col-6 col-md-3 mb-3">
                    <div class="stat-card">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="stat-num"><?= intval($statsEsp['total']) ?></div>
                                <div class="stat-label">Total espacios</div>
                            </div>
                            <i class="fas fa-door-open stat-icon"></i>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3 mb-3">
                    <div class="stat-card green">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="stat-num"><?= intval($statsEsp['disponibles']) ?></div>
                                <div class="stat-label">Disponibles</div>
                            </div>
                            <i class="fas fa-check-circle stat-icon" style="color:#28a745;"></i>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3 mb-3">
                    <div class="stat-card gold">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="stat-num"><?= intval($statsAsig['activas']) ?></div>
                                <div class="stat-label">Asignaciones activas</div>
                            </div>
                            <i class="fas fa-calendar-check stat-icon" style="color:#A57F2C;"></i>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3 mb-3">
                    <div class="stat-card orange">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="stat-num"><?= intval($statsAsig['vencidas']) ?></div>
                                <div class="stat-label">Asignaciones vencidas</div>
                            </div>
                            <i class="fas fa-exclamation-triangle stat-icon" style="color:#fd7e14;"></i>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Módulos de acceso rápido -->
            <h6 style="color:#691C32;font-weight:700;margin-bottom:16px;">
                <i class="fas fa-th mr-2"></i>Acceso rápido
            </h6>
            <div class="row">

                <?php if ($rol === 'admin'): ?>
                <div class="col-6 col-md-3 mb-4">
                    <a href="../espacios/espacios.php" class="module-card">
                        <div class="mc-header"><i class="fas fa-door-open"></i></div>
                        <div class="mc-body">
                            <div class="mc-title">Espacios</div>
                            <div class="mc-desc">Cubículos, aulas, laboratorios</div>
                        </div>
                    </a>
                </div>
                <div class="col-6 col-md-3 mb-4">
                    <a href="../edificios/edificios.php" class="module-card">
                        <div class="mc-header"><i class="fas fa-building"></i></div>
                        <div class="mc-body">
                            <div class="mc-title">Edificios</div>
                            <div class="mc-desc">Administrar edificios del instituto</div>
                        </div>
                    </a>
                </div>
                <div class="col-6 col-md-3 mb-4">
                    <a href="../asignaciones/asignaciones.php" class="module-card">
                        <div class="mc-header"><i class="fas fa-calendar-check"></i></div>
                        <div class="mc-body">
                            <div class="mc-title">Asignaciones</div>
                            <div class="mc-desc">Gestión de asignaciones activas</div>
                        </div>
                    </a>
                </div>
                <div class="col-6 col-md-3 mb-4">
                    <a href="../solicitudes/solicitudes.php" class="module-card">
                        <div class="mc-header"><i class="fas fa-file-alt"></i></div>
                        <div class="mc-body">
                            <div class="mc-title">Solicitudes</div>
                            <div class="mc-desc">Revisar solicitudes pendientes</div>
                        </div>
                    </a>
                </div>
                <div class="col-6 col-md-3 mb-4">
                    <a href="../usuarios/usuarios.php" class="module-card">
                        <div class="mc-header"><i class="fas fa-users"></i></div>
                        <div class="mc-body">
                            <div class="mc-title">Usuarios</div>
                            <div class="mc-desc">Administrar usuarios del sistema</div>
                        </div>
                    </a>
                </div>

                <?php elseif ($rol === 'alumno'): ?>
                <div class="col-6 col-md-4 mb-4">
                    <a href="../solicitudes/mis_solicitudes.php" class="module-card">
                        <div class="mc-header"><i class="fas fa-file-alt"></i></div>
                        <div class="mc-body">
                            <div class="mc-title">Mis Solicitudes</div>
                            <div class="mc-desc">Solicitar y ver estatus</div>
                        </div>
                    </a>
                </div>
                <div class="col-6 col-md-4 mb-4">
                    <a href="../asignaciones/asignaciones.php" class="module-card">
                        <div class="mc-header"><i class="fas fa-calendar-check"></i></div>
                        <div class="mc-body">
                            <div class="mc-title">Mis Asignaciones</div>
                            <div class="mc-desc">Espacios asignados a mí</div>
                        </div>
                    </a>
                </div>
                <div class="col-6 col-md-4 mb-4">
                    <a href="../usuarios/cuenta.php" class="module-card">
                        <div class="mc-header"><i class="fas fa-user-circle"></i></div>
                        <div class="mc-body">
                            <div class="mc-title">Mi Cuenta</div>
                            <div class="mc-desc">Ver y editar mi perfil</div>
                        </div>
                    </a>
                </div>

                <?php else: ?>
                <div class="col-6 col-md-4 mb-4">
                    <a href="../espacios/espacios.php" class="module-card">
                        <div class="mc-header"><i class="fas fa-door-open"></i></div>
                        <div class="mc-body">
                            <div class="mc-title">Ver Espacios</div>
                            <div class="mc-desc">Consultar disponibilidad</div>
                        </div>
                    </a>
                </div>
                <div class="col-6 col-md-4 mb-4">
                    <a href="../usuarios/cuenta.php" class="module-card">
                        <div class="mc-header"><i class="fas fa-user-circle"></i></div>
                        <div class="mc-body">
                            <div class="mc-title">Mi Cuenta</div>
                            <div class="mc-desc">Ver mi perfil</div>
                        </div>
                    </a>
                </div>
                <?php endif; ?>

            </div>
            <!-- fin módulos -->

        </div>
        <!-- fin container -->

        <br><br>
        <?php include '../components/footer/footer.php'; ?>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js" integrity="sha256-/xUj+3OJU5yExlq6GSYGSHk7tPXikynS7ogEvDej/m4=" crossorigin="anonymous"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.14.7/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/js/bootstrap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootbox.js/5.3.2/bootbox.min.js"></script>
<script src="../../assets/js/sidebar.js"></script>
<script>
$("#btnLogout").click(function () {
    bootbox.confirm({
        title: "<h4>Cerrar sesión</h4>",
        message: "<h5>¿Desea cerrar la sesión?</h5>",
        buttons: {
            cancel:  { label: "Cancelar", className: "btnCancel" },
            confirm: { label: "Aceptar",  className: "btn-success" }
        },
        closeButton: false,
        callback: function (result) {
            if (result) {
                $.ajax({
                    url: "../../controller/signin/controller_login.php",
                    type: "POST",
                    data: { action: 2 },
                    success: function () { location.href = "../../index.php"; }
                });
            }
        }
    });
});
</script>
</body>
</html>