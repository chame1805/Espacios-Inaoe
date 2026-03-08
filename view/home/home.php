<?php
date_default_timezone_set("America/Mexico_City");
session_start();

header("Cache-Control: no-cache, must-revalidate");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");

if (!isset($_SESSION['username'])) {
    header("Location: ../../index.php");
    exit();
}

// Datos de sesión
$nombreUsuario = $_SESSION['name']     ?? 'Usuario';
$username      = $_SESSION['username'] ?? '';
$tipo          = $_SESSION['type']     ?? 0;

// Obtener nombre del tipo desde la BD
require_once '../../model/db_connection.php';
$tipoNombre = 'Usuario';
try {
    $con = new DBconnection();
    $con->openDB();
    $res = $con->query("SELECT name FROM type_users WHERE id_type_users = " . intval($tipo));
    if ($res) {
        $row = pg_fetch_assoc($res);
        if ($row) $tipoNombre = $row['name'];
    }
    $con->closeDB();
} catch (Exception $e) {}

$fechaHora = date('j \d\e F \d\e Y, g:i:s a');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home - INAOE</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { background-color: #f5f5f5; font-family: 'Segoe UI', Arial, sans-serif; }

        /* ---- Navbar gob.mx ---- */
        .nav-gob {
            background-color: #691C32;
            padding: 7px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .nav-gob img { height: 28px; }
        .nav-gob .links { display: flex; align-items: center; gap: 20px; }
        .nav-gob .links a {
            color: #fff;
            text-decoration: none;
            font-size: 13.5px;
        }
        .nav-gob .links a:hover { text-decoration: underline; }
        .nav-gob .links .sep { color: #555; }

        /* ---- Navbar INAOE ---- */
        .nav-inaoe {
            background-color: #A57F2C;
            padding: 10px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .nav-inaoe .brand {
            color: #fff;
            font-size: 17px;
            font-weight: 600;
            text-decoration: none;
        }
        .nav-inaoe .right-links { display: flex; align-items: center; gap: 18px; }
        .nav-inaoe .right-links a {
            color: #fff;
            font-size: 14px;
            text-decoration: none;
        }
        .nav-inaoe .right-links a:hover { text-decoration: underline; }
        .btn-salir {
            background: transparent;
            border: 1px solid rgba(255,255,255,0.7);
            color: #fff;
            padding: 4px 14px;
            border-radius: 4px;
            font-size: 13px;
            cursor: pointer;
        }
        .btn-salir:hover { background: rgba(255,255,255,0.15); }

        /* ---- Contenido ---- */
        .main { padding: 30px 24px; max-width: 900px; margin: 0 auto; }

        /* ---- Card bienvenida ---- */
        .card-bienvenida {
            background-color: #6B1030;
            color: #fff;
            border-radius: 10px;
            padding: 32px 36px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            gap: 24px;
        }
        .card-bienvenida .icon-circle {
            width: 60px; height: 60px;
            border: 3px solid rgba(255,255,255,0.5);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
            font-size: 24px;
            color: rgba(255,255,255,0.8);
        }
        .card-bienvenida h2 {
            font-size: 26px;
            font-weight: 700;
            margin-bottom: 4px;
        }
        .card-bienvenida .sub-name {
            font-size: 15px;
            opacity: 0.85;
            margin-bottom: 4px;
        }
        .card-bienvenida .sub-msg {
            font-size: 13.5px;
            opacity: 0.7;
            margin: 0;
        }

        /* ---- Card info ---- */
        .card-info {
            background: #fff;
            border-radius: 10px;
            padding: 28px 30px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.07);
        }
        .card-info .section-title {
            font-size: 17px;
            font-weight: 600;
            color: #333;
            margin-bottom: 22px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .card-info .section-title i { color: #6B1030; font-size: 20px; }

        .info-row {
            display: flex;
            align-items: flex-start;
            gap: 16px;
            padding: 16px 0;
            border-bottom: 1px solid #eee;
        }
        .info-row:last-child { border-bottom: none; }
        .info-row .icon-box {
            width: 40px; height: 40px;
            background: #f0e6eb;
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
            color: #6B1030;
            font-size: 17px;
        }
        .info-row .label {
            font-size: 13px;
            color: #888;
            margin-bottom: 2px;
        }
        .info-row .value {
            font-size: 15px;
            color: #222;
            font-weight: 500;
        }
        .info-row h6 { color: #6B1030; font-size: 14px; font-weight: 600; margin-bottom: 2px; }

        /* ---- Cards inferiores ---- */
        .cards-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-top: 24px;
        }
        @media (max-width: 700px) {
            .cards-grid { grid-template-columns: 1fr; }
        }
        .card-bottom {
            background: #fff;
            border-radius: 10px;
            padding: 22px 22px 18px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.07);
            border-left: 4px solid #6B1030;
        }
        .card-bottom .cb-title {
            font-size: 15px;
            font-weight: 700;
            color: #6B1030;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .card-bottom .cb-title i { font-size: 16px; }
        .card-bottom .cb-text {
            font-size: 13.5px;
            color: #555;
            line-height: 1.55;
            margin-bottom: 14px;
        }
        .card-bottom .cb-footer {
            font-size: 12px;
            color: #999;
        }
    </style>
</head>
<body>

<!-- Navbar gob.mx -->
<div class="nav-gob">
    <a href="https://www.gob.mx/">
        <img src="https://framework-gb.cdn.gob.mx/landing/img/logoheader.svg" alt="Gobierno de México">
    </a>
    <div class="links">
        <a href="https://www.gob.mx/tramites">Trámites</a>
        <span class="sep">|</span>
        <a href="https://www.gob.mx/gobierno">Gobierno</a>
        <span class="sep">|</span>
        <a href="https://www.gob.mx/busqueda"><i class="fa fa-search"></i></a>
    </div>
</div>

<!-- Navbar INAOE -->
<div class="nav-inaoe">
    <a class="brand" href="#">INAOE</a>
    <div class="right-links">
        <a href="#">Home</a>
        <button class="btn-salir" id="btnLogout">Salir</button>
    </div>
</div>

<!-- Contenido -->
<div class="main">

    <!-- Card bienvenida -->
    <div class="card-bienvenida">
        <div class="icon-circle">
            <i class="fa-regular fa-circle-question"></i>
        </div>
        <div>
            <h2>¡Bienvenido!</h2>
            <p class="sub-name"><?php echo htmlspecialchars($nombreUsuario); ?></p>
            <p class="sub-msg">Gracias por utilizar el sistema de gestión del INAOE</p>
        </div>
    </div>

    <!-- Card info -->
    <div class="card-info">
        <div class="section-title">
            <i class="fa-solid fa-circle-user"></i> Tu Información
        </div>

        <div class="info-row">
            <div class="icon-box"><i class="fa-solid fa-id-badge"></i></div>
            <div>
                <h6>Usuario</h6>
                <div class="value"><?php echo htmlspecialchars($username); ?></div>
            </div>
        </div>

        <div class="info-row">
            <div class="icon-box"><i class="fa-solid fa-tag"></i></div>
            <div>
                <h6>Tipo de Usuario</h6>
                <div class="value"><?php echo htmlspecialchars($tipoNombre); ?></div>
            </div>
        </div>

        <div class="info-row">
            <div class="icon-box"><i class="fa-solid fa-building"></i></div>
            <div>
                <h6>Institución</h6>
                <div class="value">Instituto Nacional de Astrofísica, Óptica y Electrónica</div>
            </div>
        </div>

        <div class="info-row">
            <div class="icon-box"><i class="fa-solid fa-calendar-days"></i></div>
            <div>
                <h6>Fecha y Hora</h6>
                <div class="value"><?php echo $fechaHora; ?></div>
            </div>
        </div>
    </div>

    <!-- Tarjetas inferiores -->
    <div class="cards-grid">

        <div class="card-bottom">
            <div class="cb-title"><i class="fa-solid fa-chart-line"></i> Sistema</div>
            <p class="cb-text">Sistema de gestión integral para procesos académicos y administrativos del INAOE.</p>
            <div class="cb-footer">Último acceso: Hoy</div>
        </div>

        <div class="card-bottom">
            <div class="cb-title"><i class="fa-solid fa-shield-halved"></i> Seguridad</div>
            <p class="cb-text">Tu sesión está protegida. Recuerda cerrar sesión cuando termines.</p>
            <div class="cb-footer">Estado: Activo</div>
        </div>

        <div class="card-bottom">
            <div class="cb-title"><i class="fa-solid fa-headset"></i> Soporte</div>
            <p class="cb-text">¿Necesitas ayuda? Contacta al equipo de soporte técnico del INAOE.</p>
            <div class="cb-footer">Disponible: 24/7</div>
        </div>

    </div>

</div>

<?php include '../../view/components/footer/footer.php'; ?>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/js/bootstrap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootbox.js/5.3.2/bootbox.min.js"></script>
<script>
    window.history.pushState(null, null, window.location.href);
    window.onpopstate = function () { window.history.pushState(null, null, window.location.href); };

    $("#btnLogout").click(function () {
        bootbox.confirm({
            title: "<h4>Cerrar sesión</h4>",
            message: "<h5>¿Está seguro que desea cerrar la sesión?</h5>",
            buttons: {
                cancel:  { label: 'Cancelar', className: 'btn-secondary' },
                confirm: { label: 'Aceptar',  className: 'btn-danger' }
            },
            closeButton: false,
            callback: function (result) {
                if (result) {
                    $.ajax({
                        url: "../../controller/signin/controller_login.php",
                        type: 'POST',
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
