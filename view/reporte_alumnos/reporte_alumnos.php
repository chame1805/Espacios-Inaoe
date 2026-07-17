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
    <title>Reporte de Alumnos - INAOE</title>
    <link rel="stylesheet" href="../../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../../assets/css/fontawesome.all.min.css">
    <link rel="stylesheet" href="../../assets/css/toastr.min.css">
    <link rel="stylesheet" href="../../assets/css/estilos.css">
    <link rel="stylesheet" href="../../assets/css/sidebar.css">
    <link rel="stylesheet" href="../../assets/css/navInaoe.css">
    <style>
        #tabla-reporte-alumnos th, #tabla-reporte-alumnos td {
            font-size: 12px; white-space: nowrap; vertical-align: middle; padding: 6px 10px;
        }
        #tabla-reporte-alumnos thead th {
            background: #691C32; color: #fff; position: sticky; top: 0; z-index: 2;
        }
        .rep-table-wrap { overflow-x: auto; max-width: 100%; }
        .th-periodo-edit { display:flex; flex-direction:column; align-items:center; gap:3px; font-weight:400; }
        .periodo-slot-tag { font-size:11px; color:#fff; }
        .periodo-slot-anio {
            font-size:11px; padding:2px 6px; border-radius:4px; border:1px solid rgba(255,255,255,.5);
            background:#fff; color:#333; width:70px; text-align:center;
        }
        .btn-activar-periodo {
            font-size:10px; padding:3px 6px; border-radius:4px; border:1px solid rgba(255,255,255,.6);
            background:transparent; color:#fff; cursor:pointer; white-space:nowrap;
        }
        .btn-activar-periodo:hover { background:rgba(255,255,255,.15); }
        .badge-asignado   { background:#691C32; color:#fff; padding:2px 8px; border-radius:4px; font-size:11px; }
        .badge-noasignado { background:#6c757d; color:#fff; padding:2px 8px; border-radius:4px; font-size:11px; }
        .periodo-si { background:#d4edda; color:#155724; font-weight:600; border-radius:4px; padding:2px 8px; font-size:11px; }
        .periodo-no { background:#f8d7da; color:#721c24; font-weight:600; border-radius:4px; padding:2px 8px; font-size:11px; }
        .estatus-badge         { border-radius:4px; padding:2px 8px; font-size:11px; font-weight:600; }
        .estatus-activo        { background:#d4edda; color:#155724; }
        .estatus-semipresencial{ background:#28a745; color:#fff; }
        .estatus-permiso       { background:#f8d7da; color:#721c24; }
        .estatus-estancia      { background:#cfe2ff; color:#084298; }
        .estatus-remoto        { background:#fff3cd; color:#7a5b00; }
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
                <div class="seccionesEstatus"><li><a>Reporte de Alumnos</a></li></div>
            </nav>
        </div>

        <div id="info" class="d-none container-fluid mt-4 px-4">

            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0" style="color:#691C32;font-weight:700;">
                    <i class="fas fa-table mr-2"></i>Reporte de Asignación de Espacios por Alumno
                </h5>
                <div style="display:flex;gap:8px;">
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
                            <option value="Activo" style="background:#d4edda;color:#155724;">🟢 Activo</option>
                            <option value="Semipresencial" style="background:#28a745;color:#fff;">🟢 Semipresencial</option>
                            <option value="Estancia" style="background:#cfe2ff;color:#084298;">🔵 Estancia</option>
                            <option value="Trabaja modalidad remota" style="background:#fff3cd;color:#7a5b00;">🟡 Trabaja modalidad remota</option>
                            <option value="Permiso" style="background:#f8d7da;color:#721c24;">🔴 Permiso</option>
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
                                    <th>Fecha Límite del prestamo de oficina</th>
                                    <th>F. Asignación espacio</th>
                                    <th>Días restantes</th>
                                    <th class="text-center" style="min-width:110px;">
                                        <div class="th-periodo-edit">
                                            <span class="periodo-slot-tag">Enero-Julio</span>
                                            <input type="number" class="periodo-slot-anio" data-slot="activo" min="2020" max="2099" title="Año">
                                            <button type="button" class="btn-activar-periodo" data-slot="activo"
                                                    onclick="activarPeriodoMasivo('activo')"
                                                    title="Marca Sí a los alumnos que tienen un espacio aprobado y vigente">
                                                <i class="fas fa-check"></i> Activar periodo
                                            </button>
                                        </div>
                                    </th>
                                    <th class="text-center" style="min-width:110px;">
                                        <div class="th-periodo-edit">
                                            <span class="periodo-slot-tag">Agosto-Diciembre</span>
                                            <input type="number" class="periodo-slot-anio" data-slot="proximo" min="2020" max="2099" title="Año">
                                            <button type="button" class="btn-activar-periodo" data-slot="proximo"
                                                    onclick="activarPeriodoMasivo('proximo')"
                                                    title="Marca Sí a los alumnos que tienen un espacio aprobado y vigente">
                                                <i class="fas fa-check"></i> Activar periodo
                                            </button>
                                        </div>
                                    </th>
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

        <br><br>
        <?php include '../components/footer/footer.php'; ?>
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
                        <select class="form-control" id="rep-edit-estatus">
                            <option value="Activo" style="background:#d4edda;color:#155724;">🟢 Activo</option>
                            <option value="Semipresencial" style="background:#28a745;color:#fff;">🟢 Semipresencial</option>
                            <option value="Estancia" style="background:#cfe2ff;color:#084298;">🔵 Estancia</option>
                            <option value="Trabaja modalidad remota" style="background:#fff3cd;color:#7a5b00;">🟡 Trabaja modalidad remota</option>
                            <option value="Permiso" style="background:#f8d7da;color:#721c24;">🔴 Permiso</option>
                        </select>
                    </div>
                    <div class="form-group mb-0" id="rep-edit-fecha-asignacion-wrap" style="display:none;">
                        <label>Fecha de asignación de espacio</label>
                        <input type="date" class="form-control" id="rep-edit-fecha-asignacion">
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
<script src="../../controller/reporte_alumnos/script_reporte_alumnos.js?v=<?= time() ?>"></script>
</body>
</html>
