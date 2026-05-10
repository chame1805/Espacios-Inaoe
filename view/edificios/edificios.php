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
    <style>
        .tab-inaoe { display:flex; border-bottom:2px solid #691C32; margin-bottom:20px; gap:4px; }
        .tab-inaoe .tab-btn {
            padding:8px 22px; border:none; background:#f0f0f0; cursor:pointer;
            font-size:13px; font-weight:600; border-radius:6px 6px 0 0;
            color:#691C32; border:1px solid #dee2e6; border-bottom:none;
        }
        .tab-inaoe .tab-btn.active { background:#691C32; color:#fff; border-color:#691C32; }
        .tab-panel { display:none; }
        .tab-panel.active { display:block; }

        /* Reporte */
        #tabla-reporte-alumnos th, #tabla-reporte-alumnos td {
            font-size: 12px; white-space: nowrap; vertical-align: middle; padding: 6px 10px;
        }
        #tabla-reporte-alumnos thead th {
            background: #691C32; color: #fff; position: sticky; top: 0; z-index: 2;
        }
        .rep-table-wrap { overflow-x: auto; max-width: 100%; }
        .badge-asignado   { background:#691C32; color:#fff; padding:2px 8px; border-radius:4px; font-size:11px; }
        .badge-noasignado { background:#6c757d; color:#fff; padding:2px 8px; border-radius:4px; font-size:11px; }
        .periodo-si { background:#d4edda; color:#155724; font-weight:600; border-radius:4px; padding:2px 8px; font-size:11px; }
        .periodo-no { background:#f8d7da; color:#721c24; font-weight:600; border-radius:4px; padding:2px 8px; font-size:11px; }
        .dias-rojo   { color:#691C32; font-weight:700; }
        .dias-naranja{ color:#e67e22; font-weight:700; }
        .dias-verde  { color:#27ae60; font-weight:600; }
        .rep-filter-bar { background:#f8f9fa; border-radius:8px; padding:12px 16px; margin-bottom:14px; border:1px solid #dee2e6; }
        .editable-cell { cursor:pointer; border-bottom:1px dashed #999; }
        .editable-cell:hover { background:#fffbe6; }
    </style>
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

            <!-- Pestañas -->
            <div class="tab-inaoe">
                <button class="tab-btn active" onclick="switchTab('tab-edificios', this)">
                    <i class="fas fa-building mr-1"></i> Edificios y Espacios
                </button>
                <button class="tab-btn" onclick="switchTab('tab-reporte', this)">
                    <i class="fas fa-table mr-1"></i> Reporte de Alumnos
                </button>
            </div>

            <!-- ══ TAB 1: Gestión Edificios ══ -->
            <div id="tab-edificios" class="tab-panel active">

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

            <!-- ══ TAB 2: Reporte de Alumnos ══ -->
            <div id="tab-reporte" class="tab-panel">

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0" style="color:#691C32;font-weight:700;">
                        <i class="fas fa-table mr-2"></i>Reporte de Asignación de Espacios por Alumno
                    </h5>
                    <div style="display:flex;gap:8px;">
                        <button class="btn btn-outline-primary btn-sm" onclick="abrirModalPeriodo()">
                            <i class="fas fa-calendar-alt mr-1"></i> Registrar Periodo
                        </button>
                        <button class="btn btn-outline-secondary btn-sm" onclick="exportarReporteCSV()">
                            <i class="fas fa-file-csv mr-1"></i> Exportar CSV
                        </button>
                    </div>
                </div>
                <!-- Info periodo activo -->
                <div id="periodo-info-bar" class="alert alert-light border py-2 px-3 mb-3" style="font-size:13px;display:none;">
                    <i class="fas fa-calendar-check mr-1 text-primary"></i>
                    Periodo activo: <strong id="periodo-nombre-label">—</strong>
                </div>

                <!-- Filtros -->
                <div class="rep-filter-bar">
                    <div class="row align-items-end">
                        <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                            <label class="mb-1" style="font-size:12px;font-weight:600;">Estatus asignación</label>
                            <select class="form-control form-control-sm" id="rf-estatus">
                                <option value="">Todos</option>
                                <option value="Asignado">Asignado</option>
                                <option value="No asignado">No asignado</option>
                            </select>
                        </div>
                        <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                            <label class="mb-1" style="font-size:12px;font-weight:600;">Grado</label>
                            <select class="form-control form-control-sm" id="rf-grado">
                                <option value="">Todos</option>
                                <option value="maestria">Maestría</option>
                                <option value="doctorado">Doctorado</option>
                            </select>
                        </div>
                        <div class="col-md-3 col-sm-6 mb-2 mb-md-0">
                            <label class="mb-1" style="font-size:12px;font-weight:600;">Estatus estudiante</label>
                            <select class="form-control form-control-sm" id="rf-estatus-est">
                                <option value="">Todos</option>
                                <option value="Activo">Activo</option>
                                <option value="Estancia">Estancia</option>
                                <option value="Trabaja modalidad remota">Trabaja modalidad remota</option>
                                <option value="Baja">Baja</option>
                            </select>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <label class="mb-1" style="font-size:12px;font-weight:600;">Buscar alumno / matrícula</label>
                            <input type="text" class="form-control form-control-sm" id="rf-buscar" placeholder="Nombre o matrícula...">
                        </div>
                    </div>
                </div>

                <div class="card shadow-sm">
                    <div class="card-body p-0">
                        <div class="rep-table-wrap">
                            <table class="table table-bordered mb-0" id="tabla-reporte-alumnos">
                                <thead>
                                    <tr>
                                        <th>Nombre del Alumno</th>
                                        <th>Estatus asignación</th>
                                        <th>Espacio</th>
                                        <th>Matrícula</th>
                                        <th>Programa</th>
                                        <th>Grado en curso</th>
                                        <th>Ingreso</th>
                                        <th>Límite académico</th>
                                        <th>F. Asignación espacio</th>
                                        <th>F. Entrega de llave</th>
                                        <th>Días rest. periodo</th>
                                        <th id="th-periodo">Periodo</th>
                                        <th class="text-center">Renovaciones</th>
                                        <th>Estatus del estudiante</th>
                                        <th class="text-center">Historial</th>
                                    </tr>
                                </thead>
                                <tbody id="tbody-reporte-alumnos"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="mt-2 text-right text-muted" style="font-size:11px;">
                    Mostrando <span id="rep-cnt">0</span> alumnos
                </div>

            </div>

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

<!-- Modal editar datos de alumno en reporte -->
<div class="modal fade" id="modalEditAlumnoRep" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background:#691C32;color:#fff;">
                <h5 class="modal-title">Editar datos del alumno</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form id="form-edit-alumno-rep">
                <div class="modal-body">
                    <input type="hidden" id="rep-edit-id-usuario">
                    <input type="hidden" id="rep-edit-id-asignacion">
                    <div class="form-group">
                        <label style="font-weight:600;" id="rep-edit-nombre-label"></label>
                    </div>
                    <div class="form-group">
                        <label>Estatus del estudiante</label>
                        <select class="form-control" id="rep-edit-estatus-est">
                            <option value="Activo">Activo</option>
                            <option value="Estancia">Estancia</option>
                            <option value="Trabaja modalidad remota">Trabaja modalidad remota</option>
                            <option value="Baja">Baja</option>
                            <option value="Egresado">Egresado</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label id="rep-edit-periodo-label">Periodo</label>
                        <div class="d-flex align-items-center" style="gap:10px;margin-top:6px;">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="rep-edit-periodo">
                                <label class="custom-control-label" for="rep-edit-periodo">Asistió este periodo</label>
                            </div>
                        </div>
                    </div>
                    <div class="form-group" id="rep-edit-llave-group">
                        <label>Fecha entrega de llave</label>
                        <input type="date" class="form-control" id="rep-edit-fecha-llave">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btnCancel" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success"><i class="fas fa-save mr-1"></i> Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL REGISTRAR PERIODO -->
<div class="modal fade" id="modalPeriodo" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background:#691C32;color:#fff;">
                <h5 class="modal-title"><i class="fas fa-calendar-alt mr-2"></i>Administrar Periodos</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form id="form-periodo">
                <div class="modal-body">
                    <!-- Alerta periodo en curso -->
                    <div id="per-alerta-encurso" class="alert alert-warning py-2 px-3 mb-3" style="display:none;font-size:13px;">
                        <i class="fas fa-lock mr-1"></i>
                        <span id="per-alerta-encurso-txt"></span>
                    </div>
                    <!-- Periodos actualmente registrados -->
                    <div id="per-lista-actual" class="mb-3" style="display:none;">
                        <label style="font-size:12px;font-weight:600;color:#555;">Periodos registrados:</label>
                        <div id="per-lista-items"></div>
                    </div>
                    <hr id="per-lista-hr" style="display:none;">
                    <div class="form-group">
                        <label>Periodo <span class="text-danger">*</span></label>
                        <select class="form-control" id="per-nombre" required>
                            <option value="Enero-Julio">Enero - Julio (1 ene → 31 jul)</option>
                            <option value="Agosto-Diciembre">Agosto - Diciembre (1 ago → 31 dic)</option>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Año <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="per-anio"
                                   min="2020" max="2099" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Status</label>
                            <select class="form-control" id="per-activo">
                                <option value="activo">Activo</option>
                                <option value="proximo">Próximo (alumnos renuevan para este)</option>
                                <option value="inactivo">Inactivo</option>
                            </select>
                        </div>
                    </div>
                    <small class="text-muted">
                        <i class="fas fa-info-circle mr-1"></i>
                        Si hay un periodo activo en curso (su fecha aún no ha terminado), no se puede activar otro hasta que concluya.
                    </small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btnCancel" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success"><i class="fas fa-save mr-1"></i> Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL HISTORIAL DE PERIODOS POR ALUMNO -->
<div class="modal fade" id="modalHistorialPeriodos" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background:#1a1a2e;color:#fff;">
                <h5 class="modal-title"><i class="fas fa-history mr-2"></i>Historial de Periodos — <span id="hist-nombre-alumno"></span></h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div id="hist-resumen" class="alert alert-secondary py-2 px-3 mb-3" style="font-size:13px;"></div>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm mb-0">
                        <thead style="background:#691C32;color:#fff;">
                            <tr>
                                <th>Periodo</th>
                                <th class="text-center">Año</th>
                                <th class="text-center">Estado periodo</th>
                                <th class="text-center">Renovó</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-historial-periodos">
                            <tr><td colspan="4" class="text-center text-muted">Cargando...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btnCancel" data-dismiss="modal">Cerrar</button>
            </div>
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