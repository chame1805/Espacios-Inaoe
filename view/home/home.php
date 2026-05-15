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

    $solPendientes = 0;
    $rPend = $con->query("SELECT COUNT(*) AS total FROM solicitudes_espacios WHERE estado IN ('pendiente','en_revision')");
    if ($rPend) { $rowP = pg_fetch_assoc($rPend); $solPendientes = intval($rowP['total']); }

    // Datos para gráficas
    $chartData = [];
    $rChart = $con->query("SELECT tipo_espacio,
                                  COUNT(*) AS total,
                                  COUNT(*) FILTER (WHERE estado_actual='ocupado') AS ocupadas
                           FROM espacios WHERE activo=true
                           GROUP BY tipo_espacio ORDER BY tipo_espacio");
    while ($row = pg_fetch_assoc($rChart)) $chartData[] = $row;

    // Reservaciones recientes
    $reservRecientes = [];
    $rRes = $con->query("SELECT e.nombre_espacio,
                                u.nombre_completo AS usuario,
                                CONCAT(TO_CHAR(a.hora_inicio,'HH24:MI'),' - ',TO_CHAR(a.hora_fin,'HH24:MI')) AS horario,
                                a.estado_asignacion
                         FROM asignaciones_espacios a
                         JOIN espacios e ON e.id_espacio = a.id_espacio
                         JOIN usuarios u ON u.id_usuario = a.id_usuario
                         ORDER BY a.created_at DESC LIMIT 5");
    while ($row = pg_fetch_assoc($rRes)) $reservRecientes[] = $row;

    $con->closeDB();
} catch (Exception $e) {}

$fechaHora = date('j \d\e F \d\e Y');

// Info directa del alumno (sin AJAX)
$alumnoInfo = [];
if ($rol === 'alumno' && $id_usuario) {
    try {
        $conA = new DBconnection();
        $conA->openDB();
        $rA = $conA->queryParams(
            "SELECT u.nombre_completo, u.correo_institucional, u.matricula,
                    u.telefono, r.nombre AS rol,
                    COALESCE(p.nombre_programa, 'Sin programa') AS programa
             FROM   usuarios u
             INNER  JOIN roles r ON u.id_rol = r.id_rol
             LEFT   JOIN programas_academicos p ON u.id_programa = p.id_programa
             WHERE  u.id_usuario = \$1",
            [$id_usuario]
        );
        if ($rA) $alumnoInfo = pg_fetch_assoc($rA) ?: [];
        $conA->closeDB();
    } catch (Exception $e) {}
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inicio - INAOE</title>
    <link rel="stylesheet" href="../../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../../assets/css/fontawesome.all.min.css">
    <link rel="stylesheet" href="../../assets/css/estilos.css">
    <link rel="stylesheet" href="../../assets/css/sidebar.css">
    <link rel="stylesheet" href="../../assets/css/navInaoe.css">
    <script src="../../assets/js/chart.min.js"></script>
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

            <?php if ($solPendientes > 0): ?>
            <a href="../solicitudes/solicitudes.php" style="text-decoration:none;">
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
                        <span style="background:#ffc107;color:#fff;font-size:24px;font-weight:800;
                                     min-width:48px;height:48px;border-radius:10px;
                                     display:flex;align-items:center;justify-content:center;">
                            <?= $solPendientes ?>
                        </span>
                        <i class="fas fa-chevron-right" style="color:#856404;font-size:14px;"></i>
                    </div>
                </div>
            </a>
            <?php endif; ?>

            <!-- ── 2 Tarjetas grandes ─────────────────────────────────── -->
            <div class="row mb-4">
                <div class="col-md-6 mb-3">
                    <div style="background:#1a1a2e;border-radius:16px;padding:28px 32px;color:#fff;
                                display:flex;justify-content:space-between;align-items:center;">
                        <div>
                            <div style="font-size:13px;opacity:.7;margin-bottom:6px;">
                                <i class="fas fa-building mr-1"></i>Total de espacios académicos
                            </div>
                            <div style="font-size:48px;font-weight:800;line-height:1;">
                                <?= intval($statsEsp['total']) ?>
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
                            <div style="font-size:48px;font-weight:800;line-height:1;">
                                <?= intval($statsAsig['activas']) ?>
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
                        <tbody>
                        <?php
                        $estadoColors = [
                            'aprobado'  => '#28a745',
                            'pendiente' => '#fd7e14',
                            'rechazado' => '#dc3545',
                        ];
                        foreach ($reservRecientes as $i => $rv):
                            $bg  = $i % 2 === 0 ? '#fff' : '#fafafa';
                            $est = htmlspecialchars($rv['estado_asignacion']);
                            $col = $estadoColors[$rv['estado_asignacion']] ?? '#6c757d';
                            $etq = ucfirst($est);
                        ?>
                        <tr style="background:<?= $bg ?>;border-bottom:1px solid #ececec;">
                            <td style="padding:10px 16px;"><?= htmlspecialchars($rv['nombre_espacio']) ?></td>
                            <td style="padding:10px 16px;"><?= htmlspecialchars($rv['usuario']) ?></td>
                            <td style="padding:10px 16px;text-align:center;color:#555;"><?= htmlspecialchars($rv['horario']) ?></td>
                            <td style="padding:8px 16px;text-align:center;">
                                <span style="background:<?= $col ?>;color:#fff;padding:4px 14px;
                                             border-radius:20px;font-size:11px;font-weight:600;">
                                    <?= $etq ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($reservRecientes)): ?>
                        <tr><td colspan="4" style="padding:16px;text-align:center;color:#999;">Sin reservaciones registradas</td></tr>
                        <?php endif; ?>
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
                                <div style="color:#333; font-weight:600; font-size:15px;"><?= htmlspecialchars($alumnoInfo['nombre_completo'] ?? $nombre) ?></div>
                            </div>
                            <div style="border-radius:8px; background:#f8f9fa; padding:20px; text-align:center;">
                                <div style="color:#999; font-size:13px; margin-bottom:8px;">Correo institucional</div>
                                <div style="color:#333; font-weight:600; font-size:15px;"><?= htmlspecialchars($alumnoInfo['correo_institucional'] ?? '—') ?></div>
                            </div>
                            <div style="border-radius:8px; background:#f8f9fa; padding:20px; text-align:center;">
                                <div style="color:#999; font-size:13px; margin-bottom:8px;">Matrícula</div>
                                <div style="color:#333; font-weight:600; font-size:15px;"><?= htmlspecialchars($alumnoInfo['matricula'] ?? '—') ?></div>
                            </div>
                            <div style="border-radius:8px; background:#f8f9fa; padding:20px; text-align:center;">
                                <div style="color:#999; font-size:13px; margin-bottom:8px;">Rol</div>
                                <div style="color:#333; font-weight:600; font-size:15px;"><?= htmlspecialchars(ucfirst($alumnoInfo['rol'] ?? $rol)) ?></div>
                            </div>
                            <div style="border-radius:8px; background:#f8f9fa; padding:20px; text-align:center;">
                                <div style="color:#999; font-size:13px; margin-bottom:8px;">Programa académico</div>
                                <div style="color:#333; font-weight:600; font-size:15px;"><?= htmlspecialchars(ucfirst($alumnoInfo['programa'] ?? '—')) ?></div>
                            </div>
                            <div style="border-radius:8px; background:#f8f9fa; padding:20px; text-align:center;">
                                <div style="color:#999; font-size:13px; margin-bottom:8px;">Teléfono</div>
                                <div style="color:#333; font-weight:600; font-size:15px;"><?= htmlspecialchars($alumnoInfo['telefono'] ?: '—') ?></div>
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

<script src="../../assets/js/jquery-3.6.0.min.js"></script>
<script src="../../assets/js/popper.min.js"></script>
<script src="../../assets/js/bootstrap.min.js"></script>
<script src="../../assets/js/bootbox.min.js"></script>
<script src="../../assets/js/sidebar.js"></script>

<?php if ($rol === 'alumno'): ?>
<script>
$(document).ready(function() {

    // Cargar asignaciones del alumno
    function cargarAsignaciones() {
        $.ajax({
            url: "../../controller/asignaciones/controller_asignaciones.php?action=8",
            cache: false,
            type: 'GET',
            dataType: 'JSON',
            success: function(response) {
                var tbody = $('#asignaciones-tbody');
                tbody.empty();

                if (!response || response.length === 0) {
                    tbody.append('<tr><td colspan="5" style="padding:16px; text-align:center; color:#999;">Sin asignaciones actuales</td></tr>');
                    return;
                }

                response.forEach(function(asig) {
                    var clase_fila = (asig.vencida == 't' || asig.vencida === true) ? 'style="background:#fff3cd;"' : '';
                    var estado_badge = (asig.vencida == 't' || asig.vencida === true) ?
                        '<span style="background:#dc3545; color:#fff; padding:4px 12px; border-radius:20px; font-size:11px; font-weight:600;">VENCIDA</span>' :
                        '<span style="background:#28a745; color:#fff; padding:4px 12px; border-radius:20px; font-size:11px; font-weight:600;">ACTIVA</span>';

                    tbody.append(
                        '<tr ' + clase_fila + '>' +
                        '  <td style="padding:12px 16px;">' + asig.nombre_espacio + '</td>' +
                        '  <td style="padding:12px 16px;">' + asig.nombre_edificio + '</td>' +
                        '  <td style="padding:12px 16px; text-align:center;">' + asig.fecha_inicio + '</td>' +
                        '  <td style="padding:12px 16px; text-align:center;">' + asig.fecha_fin + '</td>' +
                        '  <td style="padding:12px 16px; text-align:center;">' + estado_badge + '</td>' +
                        '</tr>'
                    );
                });
            }
        });
    }

    cargarAsignaciones();
});
</script>
<?php else: ?>
<?php
// Preparar datos para Chart.js
$chartLabels  = array_map(fn($r) => ucfirst($r['tipo_espacio']), $chartData);
$chartTotales = array_map(fn($r) => intval($r['total']),   $chartData);
$chartOcup    = array_map(fn($r) => intval($r['ocupadas']), $chartData);
// Paleta institucional gobierno de México
$palette = ['#691C32','#A57F2C','#6d6e71','#b5b5b5','#003876','#0066cc','#00a499'];
$pieColors = array_slice($palette, 0, count($chartLabels));
?>
<script>
Chart.defaults.font.family = "'Helvetica Neue', Arial, sans-serif";
Chart.defaults.font.size   = 11;
Chart.defaults.color       = '#555';

var _tickOpts = {
    color: '#777',
    font: { size: 10 },
    maxTicksLimit: 5
};
var _gridOpts = { color: 'rgba(0,0,0,.06)', drawBorder: false };

// ── Gráfica de barras ──────────────────────────────────────────────
var barCtx = document.getElementById('chartBarTipos');
if (barCtx) {
    new Chart(barCtx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($chartLabels) ?>,
            datasets: [
                {
                    label: 'Total',
                    data: <?= json_encode($chartTotales) ?>,
                    backgroundColor: '#691C32',
                    borderRadius: 3,
                    barPercentage: 0.6
                },
                {
                    label: 'Ocupadas',
                    data: <?= json_encode($chartOcup) ?>,
                    backgroundColor: '#A57F2C',
                    borderRadius: 3,
                    barPercentage: 0.6
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { font: { size: 10 }, boxWidth: 10, padding: 10 }
                }
            },
            scales: {
                x: { grid: _gridOpts, ticks: _tickOpts },
                y: { beginAtZero: true, grid: _gridOpts, ticks: { ..._tickOpts, stepSize: 1 } }
            }
        }
    });
}

// ── Gráfica de dona ────────────────────────────────────────────────
var pieCtx = document.getElementById('chartPieDist');
if (pieCtx) {
    new Chart(pieCtx, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($chartLabels) ?>,
            datasets: [{
                data: <?= json_encode($chartTotales) ?>,
                backgroundColor: <?= json_encode($pieColors) ?>,
                borderWidth: 2,
                borderColor: '#fff',
                hoverOffset: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '60%',
            plugins: {
                legend: {
                    position: 'right',
                    labels: { font: { size: 10 }, boxWidth: 10, padding: 8 }
                }
            }
        }
    });
}
</script>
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
<?php endif; ?>
</body>
</html>