<?php
date_default_timezone_set("America/Mexico_City");
session_start();
header("Cache-Control: no-cache, must-revalidate");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");

if (!isset($_SESSION['username'])) {
    header("Location: ../../index.php");
    exit();
}

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';
Dotenv\Dotenv::createImmutable(dirname(__DIR__, 2))->safeLoad();
$recaptchaSiteKey = $_ENV['RECAPTCHA_SITE_KEY'] ?? getenv('RECAPTCHA_SITE_KEY') ?: '';

$nombre = $_SESSION['name']  ?? 'Usuario';
$rol    = $_SESSION['rol']   ?? '';
$corto  = strlen($nombre) > 20 ? substr($nombre, 0, 20) . '...' : $nombre;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usuarios - INAOE</title>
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

    <!-- SIDEBAR -->
    <nav class="navbar navbar-inverse fixed-top" id="sidebar-wrapper" role="navigation">
        <?php include '../components/nav/sidebar.php'; ?>
    </nav>

    <!-- PAGE CONTENT -->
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
            <nav class="navbarINAOE" style="display:flex;align-items:center;justify-content:space-between;padding:0 24px;">
                <div class="d-flex align-items-center" style="gap:14px;">
                    <button type="button" class="hamburger animated fadeInLeft is-closed" data-toggle="offcanvas">
                        <span class="hamb-top"></span><span class="hamb-middle"></span><span class="hamb-bottom"></span>
                    </button>
                    <div class="seccionesINAOE"><li><a href="https://www.inaoep.mx/">INAOE</a></li></div>
                </div>
                <div class="seccionesEstatus"><li><a>Usuarios</a></li></div>
            </nav>
        </div>

        <!-- CONTENIDO -->
        <div class="container mt-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 style="color:#691C32;font-weight:700;"><i class="fas fa-users mr-2"></i>Gestión de Usuarios</h5>
                <?php if ($rol === 'admin'): ?>
                <div>
                    <button class="btn btn-outline-success" onclick="openRegistroAlumno()"><i class="fas fa-user-graduate mr-1"></i> Registrar Alumno</button>
                </div>
                <?php endif; ?>
            </div>

            <div class="card shadow-sm">
                <div class="card-header" style="background:#691C32;color:#fff;">
                    <i class="fas fa-list mr-1"></i> Usuarios registrados <span id="pf" class="badge badge-light ml-1">0</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered mb-0">
                            <thead style="background:#691C32;color:#fff;">
                                <tr>
                                    <th class="text-center">ID</th>
                                    <th>Nombre</th>
                                    <th>Correo</th>
                                    <th class="text-center">Matrícula</th>
                                    <th class="text-center">Rol</th>
                                    <th>Programa</th>
                                    <th class="text-center">Registro</th>
                                    <th class="text-center">Estado cuenta</th>
                                    <th class="text-center">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="table-users"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <br><br>
        <?php include '../components/footer/footer.php'; ?>
    </div>
</div>

<!-- MODAL NUEVO / EDITAR USUARIO -->
<div class="modal fade" id="modalUsuario" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background:#691C32;color:#fff;">
                <h5 class="modal-title" id="modalUsuarioLabel">Nuevo Usuario</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form id="formUsuario">
                <div class="modal-body">
                    <input type="hidden" id="formUserId">
                    <div class="row">
                        <div class="col-md-12 form-group">
                            <label>Nombre completo *</label>
                            <input type="text" class="form-control" id="formNombre" required placeholder="Nombre y apellidos completos">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Matrícula *</label>
                            <input type="text" class="form-control" id="formMatricula" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Correo institucional *</label>
                            <input type="email" class="form-control" id="formCorreo" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Grado en curso *</label>
                            <select class="form-control" id="formGrado" required>
                                <option value="">Seleccione...</option>
                                <option value="maestria">Maestría</option>
                                <option value="doctorado">Doctorado</option>
                                <option value="especialidad">Especialidad</option>
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Programa *</label>
                            <select class="form-control" id="sel-programa" required>
                                <option value="">Seleccione...</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Ingreso *</label>
                            <input type="date" class="form-control" id="formIngreso" required>
                        </div>
                        <div class="col-md-6 form-group" id="rolGroup">
                            <label>Rol *</label>
                            <select class="form-control" id="sel-rol" required>
                                <option value="">Seleccione...</option>
                            </select>
                        </div>
                    </div>
                    <div class="row" id="passwordGroup">
                        <div class="col-md-12 form-group">
                            <label>Contraseña *</label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="formPassword">
                                <div class="input-group-append">
                                    <button class="btn btn-outline-secondary" type="button" onclick="togglePass('formPassword')"><i class="fas fa-eye" id="eye-formPassword"></i></button>
                                </div>
                            </div>
                            <small class="text-muted">Mín. 8 caracteres, 1 mayúscula, 1 minúscula, 1 número</small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btnCancel" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL REGISTRAR ALUMNO (flujo de registro público) -->
<div class="modal fade" id="modalRegistroAlumnoAdmin" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background:#691C32;color:#fff;">
                <h5 class="modal-title">Registrar Alumno</h5>
                <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form id="form-registro-alumno-admin">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Nombre completo *</label>
                        <input type="text" class="form-control" id="admin-reg-nombre" placeholder="Nombre completo" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Matrícula *</label>
                            <input type="text" class="form-control" id="admin-reg-matricula" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Grado en curso *</label>
                            <select class="form-control" id="admin-reg-grado" required>
                                <option value="">Seleccione...</option>
                                <option value="maestria">Maestría</option>
                                <option value="doctorado">Doctorado</option>
                                <option value="especialidad">Especialidad</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Programa *</label>
                            <select class="form-control" id="admin-reg-programa" required>
                                <option value="">Primero seleccione el grado</option>
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Ingreso *</label>
                            <input type="date" class="form-control" id="admin-reg-ingreso" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Correo institucional *</label>
                            <input type="email" class="form-control" id="admin-reg-correo" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Teléfono *</label>
                            <input type="tel" class="form-control" id="admin-reg-telefono" placeholder="10 dígitos" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12 form-group">
                            <label>Contraseña *</label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="admin-reg-password" required>
                                <div class="input-group-append">
                                    <button class="btn btn-outline-secondary" type="button" onclick="togglePass('admin-reg-password')"><i class="fas fa-eye" id="eye-admin-reg-password"></i></button>
                                </div>
                            </div>
                            <small class="text-muted">Mín. 8 caracteres, 1 mayúscula, 1 minúscula, 1 número</small>
                        </div>
                    </div>
                    <div class="form-group d-flex justify-content-center">
                        <div class="g-recaptcha" id="admin-reg-captcha" data-sitekey="<?= htmlspecialchars($recaptchaSiteKey, ENT_QUOTES, 'UTF-8') ?>"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btnCancel" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success"><i class="fas fa-user-plus mr-1"></i>Registrar</button>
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
<script src="https://www.google.com/recaptcha/api.js" async defer></script>
<script src="../../controller/signin/script_login.js"></script>
<script src="../../controller/usuarios/script_usuarios.js?v=<?= time() ?>"></script>
<script>
function togglePass(id) {
    var inp = document.getElementById(id);
    var ico = document.getElementById('eye-' + id);
    if (inp.type === 'password') { inp.type = 'text'; ico.classList.replace('fa-eye', 'fa-eye-slash'); }
    else { inp.type = 'password'; ico.classList.replace('fa-eye-slash', 'fa-eye'); }
}
</script>
</body>
</html>