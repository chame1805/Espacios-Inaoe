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
                    <i class="fas fa-building mr-2"></i>Gestión de oficinas, cubículos y salones
                </h5>
                <button class="btn btn-success" onclick="nuevoEdificio()">
                    <i class="fas fa-plus mr-1"></i> Nuevo Edificio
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
                        <input type="text" id="filtro-edificio" class="form-control" placeholder="Buscar por edificio..."
                               style="border-left:0;" oninput="filtrarEdificios()">
                    </div>
                </div>
                <select id="filtro-tipo" class="form-control" style="max-width:220px;" onchange="filtrarEdificios()">
                    <option value="">Todos los tipos</option>
                    <option value="cubiculo">Cubículo</option>
                    <option value="aula">Aula</option>
                    <option value="laboratorio">Laboratorio</option>
                    <option value="auditorio">Auditorio</option>
                    <option value="sala_reuniones">Sala de Reuniones</option>
                    <option value="biblioteca">Biblioteca</option>
                </select>
                <select id="filtro-estado" class="form-control" style="max-width:220px;" onchange="filtrarEdificios()">
                    <option value="">Todos los estados</option>
                    <option value="disponible">Disponible</option>
                    <option value="ocupado">Ocupado</option>
                    <option value="mantenimiento">Mantenimiento</option>
                    <option value="reservado">Reservado</option>
                </select>
            </div>

            <!-- Contenedor agrupado por edificio -->
            <div id="contenedor-edificios"></div>

        </div>

        <br><br>
        <?php include '../components/footer/footer.php'; ?>
    </div>
</div>

<!-- MODAL EDIFICIO -->
<div class="modal fade" id="modalEdificio" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background:#691C32;color:#fff;">
                <h5 class="modal-title" id="modalEdificioLabel">Edificio</h5>
                <button type="button" class="close" data-dismiss="modal" style="color:#fff;"><span>&times;</span></button>
            </div>
            <form id="form-edificio">
                <div class="modal-body">
                    <input type="hidden" id="id_edificio_edit">
                    <div class="form-group">
                        <label>Nombre <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="inp-nombre-ed" maxlength="100" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Clave <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="inp-clave-ed" maxlength="10" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Número de pisos</label>
                            <input type="number" class="form-control" id="inp-pisos" min="1" value="1">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Descripción</label>
                        <textarea class="form-control" id="inp-desc-ed" rows="2" maxlength="300"></textarea>
                    </div>
                    <div class="form-group">
                        <label>Ubicación de referencia</label>
                        <input type="text" class="form-control" id="inp-ubicacion" maxlength="200">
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
<!-- fin modal edificio -->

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
                        <div class="col-md-8 form-group">
                            <label>Nombre del espacio <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="esp-nombre" maxlength="100" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Oficina</label>
                            <input type="text" class="form-control" id="esp-oficina" maxlength="50" placeholder="Ej: 101">
                        </div>
                        <input type="hidden" id="esp-codigo">
                        <div class="col-md-3 form-group">
                            <label>Piso</label>
                            <input type="number" class="form-control" id="esp-piso" min="0" value="1">
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Tipo <span class="text-danger">*</span></label>
                            <select class="form-control" id="esp-tipo" required>
                                <option value="">— Seleccionar —</option>
                                <option value="cubiculo">Cubículo</option>
                                <option value="aula">Aula</option>
                                <option value="laboratorio">Laboratorio</option>
                                <option value="auditorio">Auditorio</option>
                                <option value="sala_reuniones">Sala de Reuniones</option>
                                <option value="biblioteca">Biblioteca</option>
                                <option value="otro">Otro</option>
                            </select>
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Capacidad</label>
                            <input type="number" class="form-control" id="esp-capacidad" min="1" value="1">
                        </div>
                        <div class="col-md-4 form-group">
                            <label>Estado inicial</label>
                            <select class="form-control" id="esp-estado">
                                <option value="disponible">Disponible</option>
                                <option value="mantenimiento">Mantenimiento</option>
                                <option value="inactivo">Inactivo</option>
                            </select>
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Fecha inicio</label>
                            <input type="date" class="form-control" id="esp-fecha-inicio">
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Fecha término</label>
                            <input type="date" class="form-control" id="esp-fecha-termino">
                        </div>
                        <div class="col-md-3 form-group">
                            <label>Horario</label>
                            <input type="text" class="form-control" id="esp-horario" placeholder="Ej: 08:00 - 18:00" maxlength="50">
                        </div>
                        <div class="col-12 form-group">
                            <label>Descripción</label>
                            <textarea class="form-control" id="esp-descripcion" rows="2" maxlength="300"></textarea>
                        </div>
                        <div class="col-12">
                            <label class="d-block mb-2" style="font-weight:600;">Equipamiento</label>
                            <div class="d-flex" style="gap:20px;margin-bottom:12px;">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="esp-proyector">
                                    <label class="form-check-label" for="esp-proyector">Proyector</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="esp-ac">
                                    <label class="form-check-label" for="esp-ac">Aire acondicionado</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="esp-internet" checked>
                                    <label class="form-check-label" for="esp-internet">Internet</label>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="agregarEquipoOtro()">
                                    <i class="fas fa-plus mr-1"></i>Otro
                                </button>
                            </div>
                            <div id="equipo-otro-container" style="display:none;margin-top:12px;">
                                <div class="input-group">
                                    <input type="text" id="equipo-otro-input" class="form-control" placeholder="Nombre del equipo" maxlength="50">
                                    <div class="input-group-append">
                                        <button class="btn btn-outline-success" type="button" onclick="confirmarOtroEquipo()">Agregar</button>
                                    </div>
                                </div>
                            </div>
                            <div id="equipo-otros-lista" style="margin-top:10px;"></div>
                        </div>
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
