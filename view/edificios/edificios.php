<?php
date_default_timezone_set("America/Mexico_City");
session_start();
header("Cache-Control: no-cache, must-revalidate");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");

if (!isset($_SESSION['username'])) { header("Location: ../../index.php"); exit(); }
if ($_SESSION['rol'] !== 'admin')  { header("Location: ../home/home.php"); exit(); }

$nombre = $_SESSION['name'] ?? 'Usuario';
$rol    = $_SESSION['rol']  ?? '';
$corto  = strlen($nombre) > 20 ? substr($nombre, 0, 20) . '...' : $nombre;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edificios - INAOE</title>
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

    <nav class="navbar navbar-inverse fixed-top" id="sidebar-wrapper" role="navigation">
        <?php include '../components/nav/sidebar.php'; ?>
    </nav>

    <div id="page-content-wrapper">

        <div class="container-fluid p-0">
            <nav class="navbar" style="background-color:#691C32;padding:7px 24px;">
                <a href="https://www.gob.mx/"><img src="https://framework-gb.cdn.gob.mx/landing/img/logoheader.svg" height="28" alt="Gobierno de México"></a>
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
                <div class="seccionesEstatus"><li><a>Edificios</a></li></div>
            </nav>
        </div>

        <div id="info" class="d-none container-fluid mt-4 px-4">

            <!-- Encabezado -->
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0" style="color:#691C32;font-weight:700;">
                    <i class="fas fa-table mr-2"></i>Tabla general de oficinas y solicitudes aceptadas
                </h5>
                <button class="btn btn-success" onclick="abrirFormularioEspacio()">
                    <i class="fas fa-plus mr-1"></i> Nuevo Espacio
                </button>
            </div>

            <!-- Filtros -->
            <div class="d-flex align-items-center mb-4" style="gap:12px;flex-wrap:wrap;">
                <div style="flex:1;min-width:200px;">
                    <div class="input-group">
                        <div class="input-group-prepend">
                            <span class="input-group-text" style="background:#f5f5f5;border-right:0;">
                                <i class="fas fa-search text-muted"></i>
                            </span>
                        </div>
                        <input type="text" id="filtro-oficina" class="form-control" placeholder="Buscar oficina o edificio..."
                               style="border-left:0;">
                    </div>
                </div>
                <select id="filtro-edificio-sel" class="form-control" style="max-width:260px;">
                    <option value="">Todos los edificios</option>
                </select>
            </div>

            <!-- Contenedor agrupado por edificio -->
            <div id="contenedor-edificios"></div>

        </div>

        <br><br>
        <?php include '../components/footer/footer.php'; ?>
    </div>
</div>

<!-- MODAL ESPACIO -->
<div class="modal fade" id="modalEspacio" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background:#1a1a2e;color:#fff;">
                <h5 class="modal-title" id="modalEspacioLabel">Espacio</h5>
                <button type="button" class="close" data-dismiss="modal" style="color:#fff;"><span>&times;</span></button>
            </div>
            <form id="form-espacio">
                <div class="modal-body">
                    <input type="hidden" id="id_espacio_edit">
                    <input type="hidden" id="id_edificio_espacio">
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Edificio <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="esp-edificio" maxlength="100" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Oficina <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="esp-oficina" maxlength="100" required>
                        </div>
                        <div class="col-md-8 form-group">
                            <label>Nombre del espacio <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="esp-nombre" maxlength="100" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Capacidad <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="esp-capacidad" min="1" value="1" required>
                        </div>
                        <input type="hidden" id="esp-codigo">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btnCancel" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success-guardar"><i class="fas fa-save mr-1"></i> Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js" integrity="sha256-/xUj+3OJU5yExlq6GSYGSHk7tPXikynS7ogEvDej/m4=" crossorigin="anonymous"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.14.7/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/js/bootstrap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootbox.js/5.3.2/bootbox.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
<script src="../../assets/js/sidebar.js"></script>
<script src="../../controller/edificios/script_edificios.js?v=<?= time() ?>"></script>
</body>
</html>
