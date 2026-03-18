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
    <title>Oficinas - INAOE</title>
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
                <div class="seccionesEstatus"><li><a>Gestión de Oficinas</a></li></div>
            </nav>
        </div>

        <div id="info" class="d-none container-fluid mt-4 px-4">

            <!-- Encabezado -->
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0" style="color:#691C32;font-weight:700;">
                    <i class="fas fa-door-closed mr-2"></i>Gestión de Oficinas
                </h5>
                <button class="btn btn-success" onclick="nuevaOficina()">
                    <i class="fas fa-plus mr-1"></i> Nueva Oficina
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
                        <input type="text" id="filtro-oficina" class="form-control" placeholder="Buscar oficina..."
                               style="border-left:0;" oninput="filtrarOficinas()">
                    </div>
                </div>
                <select id="filtro-edificio-sel" class="form-control" style="max-width:250px;">
                    <option value="">Todos los edificios</option>
                </select>
            </div>

            <!-- Contenedor agrupado por edificio -->
            <div id="contenedor-oficinas"></div>

        </div>

        <br><br>
        <?php include '../components/footer/footer.php'; ?>
    </div>
</div>

<!-- MODAL OFICINA -->
<div class="modal fade" id="modalOficina" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background:#691C32;color:#fff;">
                <h5 class="modal-title" id="modalOficinaLabel">Oficina</h5>
                <button type="button" class="close" data-dismiss="modal" style="color:#fff;"><span>&times;</span></button>
            </div>
            <form id="form-oficina" onsubmit="event.preventDefault(); saveOficina();">
                <div class="modal-body">
                    <input type="hidden" id="id_oficina_edit">
                    
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Edificio <span class="text-danger">*</span></label>
                            <select class="form-control" id="inp-edificio" required>
                                <option value="">Seleccionar...</option>
                            </select>
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Código <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="inp-codigo-of" maxlength="20" required>
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Piso <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="inp-piso-of" min="1" value="1" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Nombre de la Oficina <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="inp-nombre-of" maxlength="100" required>
                    </div>

                    <div class="row">
                        <div class="col-md-8 form-group">
                            <label>Responsable</label>
                            <input type="text" class="form-control" id="inp-responsable" maxlength="200">
                        </div>
                        <div class="col-md-2 form-group">
                            <label>Capacidad</label>
                            <input type="number" class="form-control" id="inp-capacidad-of" min="1" value="1">
                        </div>
                        <div class="col-md-2 form-group">
                            <label>Teléfono</label>
                            <input type="text" class="form-control" id="inp-telefono" maxlength="20">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Equipamiento</label>
                        <div class="row">
                            <div class="col-md-3 form-group mb-2">
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input" id="ofi-proyector">
                                    <label class="custom-control-label" for="ofi-proyector">Proyector</label>
                                </div>
                            </div>
                            <div class="col-md-3 form-group mb-2">
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input" id="ofi-internet">
                                    <label class="custom-control-label" for="ofi-internet">Internet</label>
                                </div>
                            </div>
                            <div class="col-md-3 form-group mb-2">
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" class="custom-control-input" id="ofi-ac">
                                    <label class="custom-control-label" for="ofi-ac">Aire acondicionado</label>
                                </div>
                            </div>
                            <div class="col-md-3 form-group mb-2">
                                <input type="text" class="form-control" id="ofi-otros" maxlength="200" placeholder="Otros (lista libre)">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Descripción</label>
                        <textarea class="form-control" id="inp-desc-of" rows="3" maxlength="500"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btnCancel" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn" style="background:#691C32;color:#fff;">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL VER ESPACIOS DE OFICINA -->
<div class="modal fade" id="modalEspaciosOficina" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background:#691C32;color:#fff;">
                <h5 class="modal-title">Espacios de la Oficina</h5>
                <button type="button" class="close" data-dismiss="modal" style="color:#fff;"><span>&times;</span></button>
            </div>
            <div class="modal-body" id="modal-espacios-body">
                <!-- Se llena dinámicamente -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btnCancel" data-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL NUEVO ESPACIO DESDE OFICINA -->
<div class="modal fade" id="modalNuevoEspacioOficina" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background:#691C32;color:#fff;">
                <h5 class="modal-title">Nuevo Espacio</h5>
                <button type="button" class="close" data-dismiss="modal" style="color:#fff;"><span>&times;</span></button>
            </div>
            <form id="form-espacio-oficina">
                <div class="modal-body">
                    <input type="hidden" id="esp-id-edificio">
                    <input type="hidden" id="esp-id-oficina">

                    <div class="form-group mb-2">
                        <label class="mb-1">Edificio</label>
                        <input type="text" class="form-control" id="esp-edificio-label" readonly>
                    </div>
                    <div class="form-group mb-3">
                        <label class="mb-1">Oficina</label>
                        <input type="text" class="form-control" id="esp-oficina-label" readonly>
                    </div>

                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Tipo <span class="text-danger">*</span></label>
                            <select class="form-control" id="esp-tipo" required>
                                <option value="">Seleccionar...</option>
                                <option value="cubiculo">Cubículo</option>
                                <option value="aula">Aula</option>
                                <option value="laboratorio">Laboratorio</option>
                                <option value="auditorio">Auditorio</option>
                                <option value="sala_reuniones">Sala de Reuniones</option>
                                <option value="biblioteca">Biblioteca</option>
                                <option value="otro">Otro</option>
                            </select>
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Piso</label>
                            <input type="number" class="form-control" id="esp-piso" min="1" value="1">
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Capacidad</label>
                            <input type="number" class="form-control" id="esp-capacidad" min="1" value="1">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Estado inicial</label>
                        <select class="form-control" id="esp-estado">
                            <option value="disponible">Disponible</option>
                            <option value="mantenimiento">Mantenimiento</option>
                            <option value="reservado">Reservado</option>
                        </select>
                    </div>

                    <div class="form-group mb-0">
                        <label>Descripción</label>
                        <textarea class="form-control" id="esp-descripcion" rows="2" maxlength="300"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btnCancel" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn" style="background:#691C32;color:#fff;">Guardar espacio</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.14.7/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/js/bootstrap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
<script src="../../assets/js/sidebar.js"></script>
<script src="../../controller/oficinas/script_oficinas.js"></script>

</body>
</html>
