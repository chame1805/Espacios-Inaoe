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
    <title>Edificios y Espacios - INAOE</title>
    <link rel="stylesheet" href="../../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../../assets/css/fontawesome.all.min.css">
    <link rel="stylesheet" href="../../assets/css/toastr.min.css">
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
                <a href="https://www.gob.mx/"><img src="../../assets/img/logoheader.svg" height="28" alt="Gobierno de México"></a>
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

            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0" style="color:#691C32;font-weight:700;">
                    <i class="fas fa-building mr-2"></i>Gestión jerárquica Edificio → Oficina → Espacios
                </h5>
                <button class="btn btn-success" onclick="openModalEdificio()">
                    <i class="fas fa-plus mr-1"></i> Nuevo Edificio
                </button>
            </div>

            <div class="mb-3">
                <div class="input-group" style="max-width:320px;">
                    <div class="input-group-prepend">
                        <span class="input-group-text" style="background:#691C32;border-color:#691C32;">
                            <i class="fas fa-search" style="color:#fff;"></i>
                        </span>
                    </div>
                    <input type="text" id="filtro-oficina" class="form-control"
                           placeholder="Buscar oficina..." autocomplete="off">
                    <div class="input-group-append">
                        <button class="btn btn-outline-secondary" type="button"
                                onclick="$('#filtro-oficina').val('').trigger('input')"
                                title="Limpiar">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            </div>

            <div id="contenedor-edificios"></div>

        </div>

        <br><br>
        <?php include '../components/footer/footer.php'; ?>
    </div>
</div>

<div class="modal fade" id="modalEdificio" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background:#691C32;color:#fff;">
                <h5 class="modal-title" id="modalEdificioLabel">Nuevo Edificio</h5>
                <button type="button" class="close" data-dismiss="modal" style="color:#fff;"><span>&times;</span></button>
            </div>
            <form id="form-edificio">
                <div class="modal-body">
                    <input type="hidden" id="ed-id-edit">
                    <div class="form-group mb-0">
                        <label>Nombre del edificio <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="ed-nombre" maxlength="100" required autofocus>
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

<div class="modal fade" id="modalOficina" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background:#691C32;color:#fff;">
                <h5 class="modal-title" id="modalOficinaLabel">Nueva Oficina</h5>
                <button type="button" class="close" data-dismiss="modal" style="color:#fff;"><span>&times;</span></button>
            </div>
            <form id="form-oficina">
                <div class="modal-body">
                    <input type="hidden" id="of-id-edit">
                    <input type="hidden" id="of-id-edificio">
                    <div class="form-group">
                        <label>Número de oficina <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="of-numero" maxlength="20" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Piso <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="of-piso" min="1" value="1" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Capacidad <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="of-capacidad" min="1" value="1" required>
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <label>Equipamiento</label>
                        <div class="d-flex justify-content-around flex-wrap" style="gap:10px;margin-top:8px;padding:12px 8px;background:#f8f9fa;border-radius:6px;">
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="of-proyector">
                                <label class="custom-control-label" for="of-proyector">Proyector</label>
                            </div>
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="of-internet">
                                <label class="custom-control-label" for="of-internet">Internet</label>
                            </div>
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="of-ac">
                                <label class="custom-control-label" for="of-ac">Aire acondicionado</label>
                            </div>
                        </div>
                        <label class="mt-3">Otros <small class="text-muted">(opcional)</small></label>
                        <textarea class="form-control" id="of-otros" rows="2" maxlength="500" placeholder="Escribe aquí cualquier otro equipamiento o nota adicional..."></textarea>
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

<script src="../../assets/js/jquery-3.6.0.min.js"></script>
<script src="../../assets/js/popper.min.js"></script>
<script src="../../assets/js/bootstrap.min.js"></script>
<script src="../../assets/js/bootbox.min.js"></script>
<script src="../../assets/js/toastr.min.js"></script>
<script src="../../assets/js/sidebar.js"></script>
<script src="../../controller/edificios/script_edificios.js?v=<?= time() ?>"></script>
</body>
</html>