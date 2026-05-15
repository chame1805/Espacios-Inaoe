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

$emailConfirmado = isset($_GET['email_confirmado']);
$emailError      = $_GET['email_error'] ?? '';

require_once '../../model/db_connection.php';
$info = [];
try {
    $con = new DBconnection();
    $con->openDB();
    $res = $con->queryParams(
        "SELECT u.id_usuario, u.nombre_completo, u.correo_institucional,
                u.matricula, u.telefono, u.generacion,
                u.nivel_academico, u.fecha_ingreso, u.id_programa,
                r.nombre AS rol,
                COALESCE(p.nombre_programa, '') AS programa,
                DATE(u.fecha_registro) AS fecha_registro
         FROM usuarios u
         INNER JOIN roles r ON u.id_rol = r.id_rol
         LEFT JOIN programas_academicos p ON u.id_programa = p.id_programa
         WHERE u.id_usuario = \$1",
        [$id_usuario]
    );
    if ($res) $info = pg_fetch_assoc($res) ?: [];

    $pendingEmail = '';

    $con->closeDB();
} catch (Exception $e) {}

function h($v) { return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Perfil - INAOE</title>
    <link rel="stylesheet" href="../../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../../assets/css/fontawesome.all.min.css">
    <link rel="stylesheet" href="../../assets/css/toastr.min.css">
    <link rel="stylesheet" href="../../assets/css/estilos.css">
    <link rel="stylesheet" href="../../assets/css/sidebar.css">
    <link rel="stylesheet" href="../../assets/css/navInaoe.css">
    <style>
        .perfil-avatar {
            width: 90px; height: 90px;
            border-radius: 50%;
            background: #691C32;
            display: flex; align-items: center; justify-content: center;
            color: #fff; font-size: 36px;
            flex-shrink: 0;
        }
        .campo-label {
            font-size: 12px; color: #888; margin-bottom: 2px; font-weight: 600;
            text-transform: uppercase; letter-spacing: .04em;
        }
        .section-title {
            font-size: 13px; font-weight: 700; color: #691C32;
            text-transform: uppercase; letter-spacing: .06em;
            border-bottom: 2px solid #f0e8ea; padding-bottom: 8px; margin-bottom: 20px;
        }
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
                <div class="seccionesEstatus"><li><a>Mi Perfil</a></li></div>
            </nav>
        </div>

        <div class="container mt-4" style="max-width:800px;">

            <?php if ($emailConfirmado): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle mr-1"></i> Correo actualizado correctamente.</div>
            <?php endif; ?>
            <?php if ($emailError): ?>
            <div class="alert alert-danger"><i class="fas fa-exclamation-circle mr-1"></i> <?= h($emailError) ?></div>
            <?php endif; ?>
            <?php if (!empty($pendingEmail)): ?>
            <div class="alert alert-warning">
                <i class="fas fa-envelope mr-1"></i>
                Tienes un cambio de correo pendiente de verificación hacia <strong><?= h($pendingEmail) ?></strong>.
                Revisa tu bandeja de entrada para confirmarlo.
            </div>
            <?php endif; ?>

            <!-- Cabecera -->
            <div class="d-flex align-items-center mb-4" style="gap:24px;">
                <div class="perfil-avatar">
                    <i class="fas fa-user"></i>
                </div>
                <div>
                    <h4 style="font-weight:700;margin-bottom:4px;" id="header-nombre"><?= h($info['nombre_completo'] ?? $nombre) ?></h4>
                    <span class="badge badge-secondary" style="font-size:13px;"><?= h(ucfirst($info['rol'] ?? $rol)) ?></span>
                    <?php if (!empty($info['matricula'])): ?>
                    <span class="ml-2" style="color:#888;font-size:13px;" id="header-matricula"><?= h($info['matricula']) ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Formulario de datos -->
            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <p class="section-title"><i class="fas fa-user-edit mr-1"></i>Mi información</p>
                    <form id="form-perfil">
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label class="campo-label">Nombre completo <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="p-nombre"
                                       value="<?= h($info['nombre_completo'] ?? '') ?>" required maxlength="150">
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="campo-label">Matrícula <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="p-matricula"
                                       value="<?= h($info['matricula'] ?? '') ?>" required maxlength="20">
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="campo-label">Correo institucional <span class="text-danger">*</span></label>
                                <input type="email" class="form-control" id="p-correo"
                                       value="<?= h($info['correo_institucional'] ?? '') ?>" required>
                            </div>
                            <?php if ($rol !== 'admin'): ?>
                            <div class="col-md-6 form-group">
                                <label class="campo-label">Teléfono</label>
                                <input type="tel" class="form-control" id="p-telefono"
                                       value="<?= h($info['telefono'] ?? '') ?>"
                                       placeholder="10 dígitos" maxlength="15">
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="campo-label">Grado en curso <span class="text-danger">*</span></label>
                                <select class="form-control" id="p-grado">
                                    <option value="">Seleccione...</option>
                                    <option value="maestria"   <?= ($info['nivel_academico'] ?? '') === 'maestria'   ? 'selected' : '' ?>>Maestría</option>
                                    <option value="doctorado"  <?= ($info['nivel_academico'] ?? '') === 'doctorado'  ? 'selected' : '' ?>>Doctorado</option>
                                </select>
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="campo-label">Programa académico <span class="text-danger">*</span></label>
                                <select class="form-control" id="p-programa">
                                    <option value="">Cargando...</option>
                                </select>
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="campo-label">Fecha de ingreso <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" id="p-ingreso"
                                       value="<?= h($info['fecha_ingreso'] ?? '') ?>">
                            </div>
                            <?php endif; ?>
                        </div>
                        <div class="text-right">
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-save mr-1"></i> Guardar cambios
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Cambiar contraseña -->
            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <p class="section-title"><i class="fas fa-lock mr-1"></i>Cambiar contraseña</p>
                    <form id="form-password">
                        <div class="row">
                            <div class="col-md-4 form-group">
                                <label class="campo-label">Contraseña actual <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="p-pass-actual" required>
                                    <div class="input-group-append">
                                        <button class="btn btn-outline-secondary" type="button" onclick="togglePass('p-pass-actual')"><i class="fas fa-eye" id="eye-p-pass-actual"></i></button>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 form-group">
                                <label class="campo-label">Nueva contraseña <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="p-pass-nueva" required>
                                    <div class="input-group-append">
                                        <button class="btn btn-outline-secondary" type="button" onclick="togglePass('p-pass-nueva')"><i class="fas fa-eye" id="eye-p-pass-nueva"></i></button>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 form-group">
                                <label class="campo-label">Confirmar nueva <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="password" class="form-control" id="p-pass-confirmar" required>
                                    <div class="input-group-append">
                                        <button class="btn btn-outline-secondary" type="button" onclick="togglePass('p-pass-confirmar')"><i class="fas fa-eye" id="eye-p-pass-confirmar"></i></button>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <small class="text-muted d-block mb-3">Mín. 8 caracteres, 1 mayúscula, 1 minúscula, 1 número.</small>
                        <div class="text-right">
                            <button type="submit" class="btn btn-outline-danger">
                                <i class="fas fa-key mr-1"></i> Actualizar contraseña
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div>

        <br><br>
        <?php include '../components/footer/footer.php'; ?>
    </div>
</div>

<script src="../../assets/js/jquery-3.6.0.min.js"></script>
<script src="../../assets/js/popper.min.js"></script>
<script src="../../assets/js/bootstrap.min.js"></script>
<script src="../../assets/js/toastr.min.js"></script>
<script src="../../assets/js/sidebar.js"></script>
<script>
var _ID_PROGRAMA_ACTUAL = "<?= h($info['id_programa'] ?? '') ?>";
var _ROL_ACTUAL = "<?= h($rol) ?>";

$(function () {
    $(".loader").fadeOut("slow");

    // Solo para alumnos: cargar programas al entrar
    if (_ROL_ACTUAL !== 'admin') {
        var nivelInicial = $("#p-grado").val();
        if (nivelInicial) {
            cargarProgramas(nivelInicial, _ID_PROGRAMA_ACTUAL);
        } else {
            $("#p-programa").html('<option value="">Primero seleccione el grado</option>');
        }

        $("#p-grado").on("change", function () {
            cargarProgramas($(this).val(), "");
        });
    }

    // Guardar datos del perfil
    $("#form-perfil").on("submit", function (e) {
        e.preventDefault();
        var nombre    = $("#p-nombre").val().trim();
        var matricula = $("#p-matricula").val().trim();
        var correo    = $("#p-correo").val().trim();

        if (!nombre || !correo || !matricula) {
            toastr.warning("Nombre, matrícula y correo son obligatorios.");
            return;
        }

        var payload = {
            action: 14,
            nombre: nombre, matricula: matricula, correo: correo
        };

        if (_ROL_ACTUAL !== 'admin') {
            payload.telefono       = $("#p-telefono").val().trim();
            payload.nivel_academico = $("#p-grado").val();
            payload.id_programa    = $("#p-programa").val();
            payload.fecha_ingreso  = $("#p-ingreso").val();
        }

        var $btn = $(this).find("button[type=submit]").prop("disabled", true);
        $.ajax({
            url: "../../controller/usuarios/controller_usuarios.php",
            type: "POST", dataType: "JSON",
            data: payload,
            success: function (r) {
                if (r && r.success) {
                    $("#header-nombre").text(nombre);
                    $("#header-matricula").text(matricula);
                    toastr.success("Perfil actualizado correctamente.");
                } else {
                    toastr.error("No se pudieron guardar los cambios.");
                }
            },
            error: function () { toastr.error("Error al guardar."); },
            complete: function () { $btn.prop("disabled", false); }
        });
    });

    // Cambiar contraseña
    $("#form-password").on("submit", function (e) {
        e.preventDefault();
        var actual    = $("#p-pass-actual").val();
        var nueva     = $("#p-pass-nueva").val();
        var confirmar = $("#p-pass-confirmar").val();

        if (nueva !== confirmar) { toastr.warning("Las contraseñas nuevas no coinciden."); return; }
        if (!/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/.test(nueva)) {
            toastr.warning("Mín. 8 caracteres, 1 mayúscula, 1 minúscula y 1 número.");
            return;
        }

        var $btn = $(this).find("button[type=submit]").prop("disabled", true);
        $.ajax({
            url: "../../controller/usuarios/controller_usuarios.php",
            type: "POST", dataType: "JSON",
            data: { action: 3, id_usuario: <?= intval($id_usuario) ?>, currentPassword: actual, newPassword: nueva },
            success: function (r) {
                if (r && r.success) {
                    toastr.success("Contraseña actualizada.");
                    $("#form-password")[0].reset();
                } else {
                    toastr.error(r.msg || "Contraseña actual incorrecta.");
                }
            },
            error: function () { toastr.error("Error al actualizar contraseña."); },
            complete: function () { $btn.prop("disabled", false); }
        });
    });

    // Logout
    $("#btnLogout").click(function () {
        if (!confirm("¿Deseas cerrar sesión?")) return;
        $.ajax({
            url: "../../controller/signin/controller_login.php",
            type: "POST", data: { action: 2 },
            success: function () { location.href = "../../index.php"; }
        });
    });
});

function cargarProgramas(nivel, selectedId) {
    if (!nivel) {
        $("#p-programa").html('<option value="">Primero seleccione el grado</option>');
        return;
    }
    $.ajax({
        url: "../../controller/usuarios/controller_usuarios.php",
        type: "POST", dataType: "JSON",
        data: { action: 9, nivel: nivel },
        success: function (r) {
            var opts = '<option value="">Seleccione...</option>';
            $.each(r, function (i, v) {
                var sel = (String(v.id_programa) === String(selectedId)) ? ' selected' : '';
                opts += '<option value="' + v.id_programa + '"' + sel + '>' + v.nombre_programa + '</option>';
            });
            $("#p-programa").html(opts);
        }
    });
}

function togglePass(id) {
    var inp = document.getElementById(id);
    var ico = document.getElementById('eye-' + id);
    if (inp.type === 'password') { inp.type = 'text'; ico.classList.replace('fa-eye', 'fa-eye-slash'); }
    else { inp.type = 'password'; ico.classList.replace('fa-eye-slash', 'fa-eye'); }
}
</script>
</body>
</html>
