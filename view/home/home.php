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
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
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

            <?php if ($rol === 'admin' || $rol === 'tutor' || $rol === 'comite'): ?>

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
                                <div id="info-nombre" style="color:#333; font-weight:600; font-size:15px;">—</div>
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
                                <div id="info-rol" style="color:#333; font-weight:600; font-size:15px;">—</div>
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

            <!-- Solicitudes de Cambios -->
            <div class="row mb-4">
                <div class="col-12">
                    <div style="background:#fff; border-radius:12px; padding:32px; box-shadow:0 2px 8px rgba(0,0,0,0.07);">
                        <h5 style="color:#691C32; margin-bottom:24px; font-weight:700;">
                            <i class="fas fa-edit mr-2"></i>Solicitar Cambios en Espacios
                        </h5>
                        
                        <ul class="nav nav-tabs" style="border-bottom:2px solid #eee; margin-bottom:24px;">
                            <li class="nav-item">
                                <a class="nav-link active" href="#tab-renovacion" data-toggle="tab" style="color:#691C32; font-weight:600;">Renovación</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="#tab-nuevo" data-toggle="tab" style="color:#691C32; font-weight:600;">Nuevo Espacio</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="#tab-cancelacion" data-toggle="tab" style="color:#691C32; font-weight:600;">Cancelación</a>
                            </li>
                        </ul>

                        <div class="tab-content">
                            <!-- TAB: Renovación -->
                            <div id="tab-renovacion" class="tab-pane fade show active">
                                <form id="form-renovacion" style="max-width:500px;">
                                    <div class="form-group">
                                        <label style="font-weight:600; color:#333; margin-bottom:8px;">Espacio a Renovar *</label>
                                        <select class="form-control" id="renovar-espacio" required>
                                            <option value="">Seleccione un espacio...</option>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label style="font-weight:600; color:#333; margin-bottom:8px;">Nueva Fecha de Fin *</label>
                                        <input type="date" class="form-control" id="renovar-fecha-fin" required>
                                    </div>
                                    <div class="form-group">
                                        <label style="font-weight:600; color:#333; margin-bottom:8px;">Motivo (opcional)</label>
                                        <textarea class="form-control" id="renovar-motivo" rows="3" placeholder="Explique por qué necesita renovar..."></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-success">Solicitar Renovación</button>
                                </form>
                            </div>

                            <!-- TAB: Nuevo Espacio -->
                            <div id="tab-nuevo" class="tab-pane fade">
                                <form id="form-nuevo" style="max-width:500px;">
                                    <div class="form-group">
                                        <label style="font-weight:600; color:#333; margin-bottom:8px;">Espacio Solicitado *</label>
                                        <select class="form-control" id="nuevo-espacio" required>
                                            <option value="">Cargando espacios disponibles...</option>
                                        </select>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label style="font-weight:600; color:#333; margin-bottom:8px;">Fecha Inicio *</label>
                                                <input type="date" class="form-control" id="nuevo-fecha-inicio" required>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label style="font-weight:600; color:#333; margin-bottom:8px;">Fecha Fin *</label>
                                                <input type="date" class="form-control" id="nuevo-fecha-fin" required>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label style="font-weight:600; color:#333; margin-bottom:8px;">Motivo (opcional)</label>
                                        <textarea class="form-control" id="nuevo-motivo" rows="3" placeholder="Justifique su solicitud..."></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-success">Solicitar Espacio</button>
                                </form>
                            </div>

                            <!-- TAB: Cancelación -->
                            <div id="tab-cancelacion" class="tab-pane fade">
                                <form id="form-cancelacion" style="max-width:500px;">
                                    <div class="form-group">
                                        <label style="font-weight:600; color:#333; margin-bottom:8px;">Espacio a Cancelar *</label>
                                        <select class="form-control" id="cancelar-espacio" required>
                                            <option value="">Seleccione un espacio...</option>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label style="font-weight:600; color:#333; margin-bottom:8px;">Motivo (opcional)</label>
                                        <textarea class="form-control" id="cancelar-motivo" rows="3" placeholder="Motivo de la cancelación..."></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-danger">Solicitar Cancelación</button>
                                </form>
                            </div>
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

<script src="https://code.jquery.com/jquery-3.6.0.min.js" integrity="sha256-/xUj+3OJU5yExlq6GSYGSHk7tPXikynS7ogEvDej/m4=" crossorigin="anonymous"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.14.7/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/js/bootstrap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootbox.js/5.3.2/bootbox.min.js"></script>
<script src="../../assets/js/sidebar.js"></script>

<?php if ($rol === 'alumno'): ?>
<script>
$(document).ready(function() {
    // Cargar información del usuario
    $.ajax({
        url: "../../controller/usuarios/controller_usuarios.php?action=11",
        cache: false,
        type: 'GET',
        dataType: 'JSON',
        success: function(response) {
            if (response) {
                $('#info-nombre').text(response.nombre_completo || '—');
                $('#info-correo').text(response.correo_institucional || '—');
                $('#info-matricula').text(response.matricula || '—');
                $('#info-rol').text(response.rol || '—');
                $('#info-programa').text(response.programa || '—');
                $('#info-telefono').text(response.telefono || '—');
            }
        }
    });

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
                    // Limpiar selectores de formularios
                    $('#renovar-espacio').html('<option value="">Seleccione un espacio...</option>');
                    $('#cancelar-espacio').html('<option value="">Seleccione un espacio...</option>');
                    return;
                }

                // Llenar tabla y selectores
                var opcionesRenovacion = '<option value="">Seleccione un espacio...</option>';
                var opcionesCancelacion = '<option value="">Seleccione un espacio...</option>';

                response.forEach(function(asig) {
                    var clase_fila = asig.vencida == 't' || asig.vencida === true ? 'style="background:#fff3cd;"' : '';
                    var estado_badge = asig.vencida == 't' || asig.vencida === true ? 
                        '<span style="background:#dc3545; color:#fff; padding:4px 12px; border-radius:20px; font-size:11px; font-weight:600;">VENCIDA</span>' :
                        '<span style="background:#28a745; color:#fff; padding:4px 12px; border-radius:20px; font-size:11px; font-weight:600;">ACTIVA</span>';

                    tbody.append(
                        '<tr '+clase_fila+'>' +
                        '  <td style="padding:12px 16px;">'+asig.nombre_espacio+'</td>' +
                        '  <td style="padding:12px 16px;">'+asig.nombre_edificio+'</td>' +
                        '  <td style="padding:12px 16px; text-align:center;">'+asig.fecha_inicio+'</td>' +
                        '  <td style="padding:12px 16px; text-align:center;">'+asig.fecha_fin+'</td>' +
                        '  <td style="padding:12px 16px; text-align:center;">'+estado_badge+'</td>' +
                        '</tr>'
                    );

                    if ((asig.vencida != 't' && asig.vencida !== true) || (asig.vencida == 't' || asig.vencida === true)) {
                        opcionesRenovacion += '<option value="'+asig.id_asignacion+'">'+asig.nombre_espacio+' ('+asig.nombre_edificio+')</option>';
                        opcionesCancelacion += '<option value="'+asig.id_asignacion+'">'+asig.nombre_espacio+' ('+asig.nombre_edificio+')</option>';
                    }
                });

                $('#renovar-espacio').html(opcionesRenovacion);
                $('#cancelar-espacio').html(opcionesCancelacion);
            }
        });
    }

    // Cargar espacios disponibles para nueva solicitud
    function cargarEspaciosDisponibles() {
        $.ajax({
            url: "../../controller/asignaciones/controller_asignaciones.php",
            cache: false,
            type: 'POST',
            data: { action: 6 },
            dataType: 'JSON',
            success: function(response) {
                var select = $('#nuevo-espacio');
                select.html('<option value="">Seleccione un espacio...</option>');
                
                if (response && response.length > 0) {
                    response.forEach(function(esp) {
                        select.append('<option value="'+esp.id_espacio+'">'+esp.nombre_espacio+' - '+esp.nombre_edificio+'</option>');
                    });
                } else {
                    select.html('<option value="">No hay espacios disponibles</option>');
                }
            }
        });
    }

    // Formulario Renovación
    $('#form-renovacion').on('submit', function(e) {
        e.preventDefault();
        var id_asignacion = $('#renovar-espacio').val();
        if (!id_asignacion) {
            alert('Por favor, seleccione un espacio');
            return;
        }
        
        $.ajax({
            url: "../../controller/solicitudes/controller_solicitudes.php",
            type: 'POST',
            data: {
                action: 1,
                id_asignacion_origen: id_asignacion,
                tipo_solicitud: 'renovacion',
                fecha_fin: $('#renovar-fecha-fin').val(),
                motivo: $('#renovar-motivo').val(),
                terminos_aceptados: 1
            },
            dataType: 'JSON',
            success: function(res) {
                if (res.success) {
                    alert('Solicitud de renovación enviada. El administrador la revisará pronto.');
                    $('#form-renovacion')[0].reset();
                } else {
                    alert('Error: ' + (res.message || 'No se pudo crear la solicitud'));
                }
            },
            error: function() {
                alert('Error al enviar la solicitud. Intente nuevamente.');
            }
        });
    });

    // Formulario Nuevo Espacio
    $('#form-nuevo').on('submit', function(e) {
        e.preventDefault();
        var id_espacio = $('#nuevo-espacio').val();
        if (!id_espacio) {
            alert('Por favor, seleccione un espacio');
            return;
        }

        $.ajax({
            url: "../../controller/solicitudes/controller_solicitudes.php",
            type: 'POST',
            data: {
                action: 1,
                id_espacio_solicitado: id_espacio,
                tipo_solicitud: 'nueva_asignacion',
                fecha_inicio: $('#nuevo-fecha-inicio').val(),
                fecha_fin: $('#nuevo-fecha-fin').val(),
                motivo: $('#nuevo-motivo').val(),
                terminos_aceptados: 1
            },
            dataType: 'JSON',
            success: function(res) {
                if (res.success) {
                    alert('Solicitud de nuevo espacio enviada. El administrador la revisará pronto.');
                    $('#form-nuevo')[0].reset();
                    cargarEspaciosDisponibles();
                } else {
                    alert('Error: ' + (res.message || 'No se pudo crear la solicitud'));
                }
            },
            error: function() {
                alert('Error al enviar la solicitud. Intente nuevamente.');
            }
        });
    });

    // Formulario Cancelación
    $('#form-cancelacion').on('submit', function(e) {
        e.preventDefault();
        var id_asignacion = $('#cancelar-espacio').val();
        if (!id_asignacion) {
            alert('Por favor, seleccione un espacio');
            return;
        }

        $.ajax({
            url: "../../controller/solicitudes/controller_solicitudes.php",
            type: 'POST',
            data: {
                action: 1,
                id_asignacion_origen: id_asignacion,
                tipo_solicitud: 'cancelacion',
                motivo: $('#cancelar-motivo').val(),
                terminos_aceptados: 1
            },
            dataType: 'JSON',
            success: function(res) {
                if (res.success) {
                    alert('Solicitud de cancelación enviada. El administrador la revisará pronto.');
                    $('#form-cancelacion')[0].reset();
                    cargarAsignaciones();
                } else {
                    alert('Error: ' + (res.message || 'No se pudo crear la solicitud'));
                }
            },
            error: function() {
                alert('Error al enviar la solicitud. Intente nuevamente.');
            }
        });
    });

    // Cargar datos al iniciar
    cargarAsignaciones();
    cargarEspaciosDisponibles();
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