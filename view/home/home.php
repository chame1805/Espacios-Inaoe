<?php
date_default_timezone_set("America/Mexico_City");
require_once __DIR__ . '/../../vendor/autoload.php';
\Auth::bootstrap();
header("Cache-Control: no-cache, must-revalidate");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");

\Auth::requireLogin('../../index.php');

$nombre     = $_SESSION['name']       ?? 'Usuario';
$rol        = $_SESSION['rol']        ?? '';
$corto      = strlen($nombre) > 20 ? substr($nombre, 0, 20) . '...' : $nombre;
$fechaHora  = date('j \d\e F \d\e Y');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inicio - INAOE</title>
    <link rel="stylesheet" href="../../vendor/css/bootstrap.min.css">
    <link rel="stylesheet" href="../../vendor/css/fontawesome.all.min.css">
    <link rel="stylesheet" href="../../assets/css/estilos.css">
    <link rel="stylesheet" href="../../assets/css/sidebar.css">
    <link rel="stylesheet" href="../../assets/css/navInaoe.css">
    <script src="../../vendor/js/chart.min.js"></script>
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
        <?php include '../components/nav/sidebar.php'; ?>
    </nav>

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

            <?php if ($rol === 'admin' || $rol === 'tutor' || $rol === 'comite'): ?>

            <a href="../solicitudes/solicitudes.php" id="pendientes-banner" style="display:none;text-decoration:none;">
                <div style="background:#fff3cd;border:1px solid #ffc107;border-left:5px solid #ffc107;
                            border-radius:10px;padding:16px 24px;margin-bottom:24px;
                            display:flex;align-items:center;justify-content:space-between;
                            box-shadow:0 2px 8px rgba(255,193,7,.15);cursor:pointer;
                            transition:box-shadow .2s;" onmouseover="this.style.boxShadow='0 4px 16px rgba(255,193,7,.3)'"
                            onmouseout="this.style.boxShadow='0 2px 8px rgba(255,193,7,.15)'">
                    <div style="display:flex;align-items:center;gap:16px;">
                        <div style="width:46px;height:46px;background:#ffc107;border-radius:10px;
                                    display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                            <i class="fas fa-bell" style="font-size:20px;color:#fff;"></i>
                        </div>
                        <div>
                            <div style="font-weight:700;font-size:15px;color:#856404;">
                                Tienes solicitudes pendientes de revisión
                            </div>
                            <div style="font-size:13px;color:#a07800;margin-top:2px;">
                                Haz clic para ir al módulo de solicitudes y atenderlas.
                            </div>
                        </div>
                    </div>
                    <div style="display:flex;align-items:center;gap:12px;flex-shrink:0;">
                        <span id="pendientes-count" style="background:#ffc107;color:#fff;font-size:24px;font-weight:800;
                                     min-width:48px;height:48px;border-radius:10px;
                                     display:flex;align-items:center;justify-content:center;">
                        </span>
                        <i class="fas fa-chevron-right" style="color:#856404;font-size:14px;"></i>
                    </div>
                </div>
            </a>

            <!-- ── 2 Tarjetas grandes ─────────────────────────────────── -->
            <div class="row mb-4">
                <div class="col-md-6 mb-3">
                    <div style="background:#1a1a2e;border-radius:16px;padding:28px 32px;color:#fff;
                                display:flex;justify-content:space-between;align-items:center;">
                        <div>
                            <div style="font-size:13px;opacity:.7;margin-bottom:6px;">
                                <i class="fas fa-building mr-1"></i>Total de espacios académicos
                            </div>
                            <div id="stat-total-espacios" style="font-size:48px;font-weight:800;line-height:1;">
                                —
                            </div>
                            <a href="../edificios/edificios.php"
                               style="color:#aaa;font-size:12px;text-decoration:none;">
                                Ver más &rsaquo;
                            </a>
                        </div>
                        <div style="width:64px;height:64px;border-radius:50%;
                                    background:rgba(255,255,255,.1);
                                    display:flex;align-items:center;justify-content:center;">
                            <i class="fas fa-door-open" style="font-size:28px;opacity:.8;"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 mb-3">
                    <div style="background:#1a1a2e;border-radius:16px;padding:28px 32px;color:#fff;
                                display:flex;justify-content:space-between;align-items:center;">
                        <div>
                            <div style="font-size:13px;opacity:.7;margin-bottom:6px;">
                                <i class="fas fa-calendar-check mr-1"></i>Reservas activas en el Sistema
                            </div>
                            <div id="stat-reservas-activas" style="font-size:48px;font-weight:800;line-height:1;">
                                —
                            </div>
                            <a href="../solicitudes/solicitudes.php"
                               style="color:#aaa;font-size:12px;text-decoration:none;">
                                Ver más &rsaquo;
                            </a>
                        </div>
                        <div style="width:64px;height:64px;border-radius:50%;
                                    background:rgba(255,255,255,.1);
                                    display:flex;align-items:center;justify-content:center;">
                            <i class="fas fa-calendar-alt" style="font-size:28px;opacity:.8;"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ── Gráficas ───────────────────────────────────────────── -->
            <div class="row mb-4">
                <div class="col-md-6 mb-3">
                    <div style="background:#fff;border-left:4px solid #691C32;border-radius:6px;
                                padding:14px 18px;box-shadow:0 1px 4px rgba(0,0,0,.06);">
                        <p style="font-size:11px;font-weight:700;color:#691C32;text-transform:uppercase;
                                  letter-spacing:.05em;margin-bottom:10px;">Espacios por tipo</p>
                        <div style="position:relative;height:150px;">
                            <canvas id="chartBarTipos"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 mb-3">
                    <div style="background:#fff;border-left:4px solid #A57F2C;border-radius:6px;
                                padding:14px 18px;box-shadow:0 1px 4px rgba(0,0,0,.06);">
                        <p style="font-size:11px;font-weight:700;color:#A57F2C;text-transform:uppercase;
                                  letter-spacing:.05em;margin-bottom:10px;">Distribución de espacios</p>
                        <div style="position:relative;height:150px;">
                            <canvas id="chartPieDist"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ── Reservaciones recientes ─────────────────────────────── -->
            <div style="background:#fff;border-radius:12px;padding:20px 24px;
                        box-shadow:0 1px 6px rgba(0,0,0,.07);margin-bottom:28px;">
                <p style="font-size:13px;font-weight:600;color:#333;margin-bottom:14px;">Reservaciones recientes</p>
                <div class="table-responsive">
                    <table style="width:100%;border-collapse:collapse;font-size:13px;">
                        <thead>
                            <tr style="background:#f5f0f1;border-bottom:2px solid #691C32;">
                                <th style="padding:10px 16px;color:#691C32;">Espacio</th>
                                <th style="padding:10px 16px;color:#691C32;">Usuario</th>
                                <th style="padding:10px 16px;color:#691C32;text-align:center;">Horario</th>
                                <th style="padding:10px 16px;color:#691C32;text-align:center;">Estado</th>
                            </tr>
                        </thead>
                        <tbody id="reservaciones-tbody">
                        <tr><td colspan="4" style="padding:16px;text-align:center;color:#999;">Cargando...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php else: ?>
            <!-- Dashboard para alumnos -->
            <?php if ($rol === 'alumno'): ?>
            <div class="row mb-4">
                <div class="col-12">
                    <div style="background:#fff; border-radius:12px; padding:32px; box-shadow:0 2px 8px rgba(0,0,0,0.07);">
                        <h5 style="color:#691C32; margin-bottom:24px; font-weight:700;">
                            <i class="fas fa-user-circle mr-2"></i>Mi Información
                        </h5>
                        <div id="info-container" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap:24px;">
                            <div style="border-radius:8px; background:#f8f9fa; padding:20px; text-align:center;">
                                <div style="color:#999; font-size:13px; margin-bottom:8px;">Nombre completo</div>
                                <div id="info-nombre" style="color:#333; font-weight:600; font-size:15px;"><?= htmlspecialchars($nombre) ?></div>
                            </div>
                            <div style="border-radius:8px; background:#f8f9fa; padding:20px; text-align:center;">
                                <div style="color:#999; font-size:13px; margin-bottom:8px;">Correo institucional</div>
                                <div id="info-correo" style="color:#333; font-weight:600; font-size:15px;">—</div>
                            </div>
                            <div style="border-radius:8px; background:#f8f9fa; padding:20px; text-align:center;">
                                <div style="color:#999; font-size:13px; margin-bottom:8px;">Matrícula</div>
                                <div id="info-matricula" style="color:#333; font-weight:600; font-size:15px;">—</div>
                            </div>
                            <div style="border-radius:8px; background:#f8f9fa; padding:20px; text-align:center;">
                                <div style="color:#999; font-size:13px; margin-bottom:8px;">Rol</div>
                                <div id="info-rol" style="color:#333; font-weight:600; font-size:15px;"><?= htmlspecialchars(ucfirst($rol)) ?></div>
                            </div>
                            <div style="border-radius:8px; background:#f8f9fa; padding:20px; text-align:center;">
                                <div style="color:#999; font-size:13px; margin-bottom:8px;">Programa académico</div>
                                <div id="info-programa" style="color:#333; font-weight:600; font-size:15px;">—</div>
                            </div>
                            <div style="border-radius:8px; background:#f8f9fa; padding:20px; text-align:center;">
                                <div style="color:#999; font-size:13px; margin-bottom:8px;">Teléfono</div>
                                <div id="info-telefono" style="color:#333; font-weight:600; font-size:15px;">—</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Mis Asignaciones para alumnos -->
            <div class="row mb-4">
                <div class="col-12">
                    <div style="background:#fff; border-radius:12px; padding:32px; box-shadow:0 2px 8px rgba(0,0,0,0.07);">
                        <h5 style="color:#691C32; margin-bottom:24px; font-weight:700;">
                            <i class="fas fa-calendar-check mr-2"></i>Mis Asignaciones Actuales
                        </h5>
                        <div class="table-responsive">
                            <table style="width:100%; border-collapse:collapse; font-size:13px;">
                                <thead>
                                    <tr style="background:#f5f0f1; border-bottom:2px solid #691C32;">
                                        <th style="padding:12px 16px; color:#691C32; text-align:left;">Espacio</th>
                                        <th style="padding:12px 16px; color:#691C32; text-align:left;">Edificio</th>
                                        <th style="padding:12px 16px; color:#691C32; text-align:center;">Inicio</th>
                                        <th style="padding:12px 16px; color:#691C32; text-align:center;">Fin</th>
                                        <th style="padding:12px 16px; color:#691C32; text-align:center;">Estado</th>
                                    </tr>
                                </thead>
                                <tbody id="asignaciones-tbody">
                                    <tr><td colspan="5" style="padding:16px; text-align:center; color:#999;">Cargando...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <?php else: ?>
            <!-- Acceso rápido para otros roles -->
            <div class="row">
                <?php if ($rol === 'admin' || $rol === 'comite' || $rol === 'tutor'): ?>
                <div class="col-6 col-md-4 mb-4">
                    <a href="../espacios/espacios.php" class="module-card">
                        <div class="mc-header"><i class="fas fa-door-open"></i></div>
                        <div class="mc-body"><div class="mc-title">Ver Espacios</div></div>
                    </a>
                </div>
                <div class="col-6 col-md-4 mb-4">
                    <a href="../usuarios/cuenta.php" class="module-card">
                        <div class="mc-header"><i class="fas fa-user-circle"></i></div>
                        <div class="mc-body"><div class="mc-title">Mi Cuenta</div></div>
                    </a>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            <?php endif; ?>

        </div>
        <!-- fin container -->

        <br><br>
        <?php include '../components/footer/footer.php'; ?>
    </div>
</div>

<script src="../../vendor/js/jquery-3.6.0.min.js"></script>
<script src="../../vendor/js/popper.min.js"></script>
<script src="../../vendor/js/bootstrap.min.js"></script>
<script src="../../vendor/js/bootbox.min.js"></script>
<script src="../../assets/js/sidebar.js"></script>

<script>
window.ROL_USUARIO = "<?= htmlspecialchars($rol) ?>";
</script>
<script src="../../controller/home/script_home.js?v=<?= time() ?>"></script>
</body>
</html>