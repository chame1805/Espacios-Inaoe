<?php
date_default_timezone_set("America/Mexico_City");
session_start();
header("Cache-Control: no-cache, must-revalidate");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");

if (!isset($_SESSION['username'])) {
    header("Location: ../../index.php");
    exit();
}

$nombre = $_SESSION['name'] ?? 'Usuario';
$rol    = $_SESSION['rol']  ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Espacios - INAOE</title>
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
                    <a href="https://www.gob.mx/tramites"  style="color:#fff;font-size:13px;text-decoration:none;">Trámites</a>
                    <a href="https://www.gob.mx/gobierno"  style="color:#fff;font-size:13px;text-decoration:none;">Gobierno</a>
                    <a href="https://www.gob.mx/busqueda"  style="color:#fff;font-size:13px;text-decoration:none;"><i class="fas fa-search"></i></a>
                </div>
            </nav>
            <nav class="navbarINAOE" style="display:flex;align-items:center;justify-content:space-between;padding:0 24px;">
                <div class="d-flex align-items-center" style="gap:14px;">
                    <button type="button" class="hamburger animated fadeInLeft is-closed" data-toggle="offcanvas">
                        <span class="hamb-top"></span><span class="hamb-middle"></span><span class="hamb-bottom"></span>
                    </button>
                    <div class="seccionesINAOE"><li><a href="https://www.inaoep.mx/">INAOE</a></li></div>
                </div>
                <div class="seccionesEstatus"><li><a>Espacios</a></li></div>
            </nav>
        </div>

        <div id="info" class="d-none container-fluid mt-4 px-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0" style="color:#691C32;font-weight:700;">
                    <i class="fas fa-door-open mr-2"></i>Gestión de Espacios por Oficina
                </h5>
                <button class="btn btn-success" id="btnNuevoEspacio">
                    <i class="fas fa-plus mr-1"></i> Nuevo Espacio
                </button>
            </div>

            <div class="alert alert-light border mb-3" id="resumen-oficina" style="display:none;"></div>

            <div class="card shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered mb-0" id="tabla-espacios">
                            <thead style="background:#691C32;color:#fff;">
                                <tr>
                                    <th>Espacio</th>
                                    <th>Estado</th>
                                    <th>Alumno</th>
                                    <th>Matrícula</th>
                                    <th>Programa</th>
                                    <th>Grado</th>
                                    <th>Ingreso</th>
                                    <th>F. Asignación</th>
                                    <th>F. Límite</th>
                                    <th>F. Entrega</th>
                                    <th>Días restantes</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <br><br>
        <?php include '../components/footer/footer.php'; ?>
    </div>
</div>

<div class="modal fade" id="modalEspacio" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background:#691C32;color:#fff;">
                <h5 class="modal-title" id="modalEspacioLabel">Nuevo Espacio</h5>
                <button type="button" class="close" data-dismiss="modal" style="color:#fff;"><span>&times;</span></button>
            </div>
            <form id="form-espacio">
                <div class="modal-body">
                    <input type="hidden" id="id_espacio_edit">
                    <input type="hidden" id="id_edificio_fixed">
                    <input type="hidden" id="id_oficina_fixed">
                    <input type="hidden" id="esp-codigo">
                    <input type="hidden" id="esp-estado-actual" value="disponible">
                    <input type="hidden" id="esp-tipo" value="cubiculo">

                    <div class="form-group">
                        <label>Nombre del espacio <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="esp-nombre" maxlength="100" required>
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

<script>
window.ID_OFICINA_PARAM = "<?= isset($_GET['id_oficina']) ? intval($_GET['id_oficina']) : 0 ?>";
window.ID_ADMIN         = "<?= isset($_SESSION['id_usuario']) ? intval($_SESSION['id_usuario']) : 0 ?>";
</script>
<!-- MODAL ASIGNAR ALUMNO A ESPACIO -->
<div class="modal fade" id="modalAsignarAlumno" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background:#691C32;color:#fff;">
                <h5 class="modal-title">Asignar Alumno a Espacio</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form id="form-asignar-alumno">
                <div class="modal-body">
                    <input type="hidden" id="asig-id-espacio">
                    <div class="form-group">
                        <label>Espacio</label>
                        <input type="text" class="form-control" id="asig-nombre-espacio" readonly>
                    </div>
                    <div class="form-group">
                        <label>Alumno <span class="text-danger">*</span></label>
                        <select class="form-control" id="asig-id-alumno" required>
                            <option value="">Seleccionar alumno...</option>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Fecha inicio <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="asig-fecha-inicio" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Fecha fin <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="asig-fecha-fin" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Observaciones</label>
                        <textarea class="form-control" id="asig-observaciones" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btnCancel" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success"><i class="fas fa-user-check mr-1"></i>Asignar</button>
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
<script src="../../controller/espacios/script_espacios.js?v=<?= time() ?>"></script>
</body>
</html>