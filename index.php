<?php 
require_once 'vendor/autoload.php';
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

#include_once 'core/Config.php';
#include_once 'core/Router.php';
#include_once 'core/Controller.php';
session_start();
if(isset($_SESSION['username']) && !isset($_GET['activation']))
{
	header("Location: view/home/home.php");
	exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<?php if(!isset($_SESSION['username']) || isset($_GET['activation'])): ?>
<head>
	<meta charset="UTF-8">
	<title>Sistema de Administración de Espacios - INAOE</title>
	<link rel="stylesheet" href="assets/css/bootstrap.min.css">
	<link rel="stylesheet" href="assets/css/estilos.css">
	<link rel="stylesheet" href="./assets/css/navLogin.css">
	<link rel="stylesheet" href="assets/css/fontawesome.all.min.css" />
</head>
<body>

<nav class="navbar">
        <div class="container-fluid">
            <div class="contNav">
                <div class="contGob">
                    <a class="navbar-brand" href="https://www.gob.mx/"><img
                        src="assets/img/logoheader.svg" width="110" height="35"
                        alt="Página de inicio, Gobierno de México"></a>
                </div>
               
            <div class="secciones">
                <li><a href="https://www.gob.mx/tramites">Trámites</a></li>
                <li><a href="https://www.gob.mx/gobierno">Gobierno</a></li>
                <a href="https://www.gob.mx/busqueda"><span class="sr-only">Búsqueda</span><i class="fa fa-search" style="color: white;"></i></a>
            </div>
            </div>
        </div>
    </nav>
	<nav class="navbarINAOE">
        <div class="container-fluid">
            <div class="contNav">
                <div class="seccionesINAOE">
                    <li><a href="https://www.inaoep.mx/">INAOE</a></li>
                </div>
               
            <div class="seccionesEstatus">
                <li>
                    <button type="button" class="btn btn-sm" style="color:#fff;border:none;background:transparent;" data-toggle="modal" data-target="#modalRegistroAlumno">
                        <i class="fa-solid fa-user-plus mr-1"></i> Registrarme como estudiante
                    </button>
                </li>
            </div>
            </div>
        </div>
    </nav>
<div class="containerLogin">
			<div style="width: 50%; margin: auto; margin-top: 10vh;">
				<form id="login-form" style="background-color: with; border: 2px solid black;">
					<h4 class="text-center" style="background:  with; color: black; padding: 10px;">Inicio de sesión</h4>

					<div align="center" style="padding-top: 10px;">
						<h4 style="color:black; padding-top: 10px">Sistema de Administración de Espacios Académicos</h4>
					</div>

					<div style="padding: 10px; padding-top: 20px;">
						<div class="form-group">
							<div style="padding: 50px; padding-top: 20px;">
								<div class="input-group mb-3">
									<span class="input-group-text" id="basic-addon1"><i class="fa-solid fa-envelope"></i></span>
									<input type="email" class="form-control" maxlength="150" id="username" placeholder="Correo institucional">
								</div>
								<div class="input-group mb-3">
									<span class="input-group-text" id="basic-addon1"><i class="fa-solid fa-lock"></i></span>
									<input type="password" class="form-control" id="password" placeholder="Contraseña">
									<div class="input-group-append">
										<button class="btn btn-outline-secondary" type="button" onclick="togglePass('password')"><i class="fas fa-eye" id="eye-password"></i></button>
									</div>
								</div>
								<small class="text-muted d-block mb-2">Mínimo 8 caracteres, 1 mayúscula, 1 minúscula y 1 número.</small>
								<div class="text-center mb-3">
									<a href="#" id="btn-forgot-password" style="font-size:13px;">¿Olvidaste tu contraseña?</a>
								</div>
							<div style="display:flex; justify-content:center;">
								<button type="submit" style="display:flex; justify-content:center;" class="btn btn-success w-20">ENTRAR</button>
							</div>
							</div>
						</div>
					</div>
				</form>
			</div>
		</div>

<!-- Modal Registro Alumno -->
<div class="modal fade" id="modalRegistroAlumno" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog modal-lg modal-dialog-centered" role="document">
		<div class="modal-content">
			<div class="modal-header" style="background:#691C32;color:#fff;">
				<h5 class="modal-title">Registro de estudiante</h5>
				<button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
			</div>
			<form id="form-registro-alumno">
				<div class="modal-body">
					<div class="form-group">
						<label>Nombre completo *</label>
						<input type="text" class="form-control" id="reg-nombre" placeholder="Nombre completo" required>
					</div>
					<div class="row">
						<div class="col-md-6 form-group">
							<label>Matrícula *</label>
							<input type="text" class="form-control" id="reg-matricula" required>
						</div>
						<div class="col-md-6 form-group">
							<label>Grado en curso *</label>
							<select class="form-control" id="reg-grado" required>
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
							<select class="form-control" id="reg-programa" required disabled>
								<option value="">Seleccione primero el grado...</option>
								<option value="Maestría en Ciencias en la Especialidad de Astrofísica" data-nivel="maestria">Maestría en Ciencias en la Especialidad de Astrofísica</option>
								<option value="Doctorado en Ciencias en la Especialidad de Astrofísica" data-nivel="doctorado">Doctorado en Ciencias en la Especialidad de Astrofísica</option>
								<option value="Maestría en Ciencias en la Especialidad de Electrónica" data-nivel="maestria">Maestría en Ciencias en la Especialidad de Electrónica</option>
								<option value="Doctorado en Ciencias en la Especialidad de Electrónica" data-nivel="doctorado">Doctorado en Ciencias en la Especialidad de Electrónica</option>
								<option value="Especialidad en Tecnologías de Semiconductores" data-nivel="especialidad">Especialidad en Tecnologías de Semiconductores</option>
								<option value="Maestría en Óptica" data-nivel="maestria">Maestría en Óptica</option>
								<option value="Doctorado en Óptica" data-nivel="doctorado">Doctorado en Óptica</option>
								<option value="Maestría en Ciencias Computacionales" data-nivel="maestria">Maestría en Ciencias Computacionales</option>
								<option value="Doctorado en Ciencias Computacionales" data-nivel="doctorado">Doctorado en Ciencias Computacionales</option>
								<option value="Maestría en Ciencia y Tecnología del Espacio" data-nivel="maestria">Maestría en Ciencia y Tecnología del Espacio</option>
								<option value="Doctorado en Ciencia y Tecnología del Espacio" data-nivel="doctorado">Doctorado en Ciencia y Tecnología del Espacio</option>
								<option value="Maestría en Biomédicas" data-nivel="maestria">Maestría en Biomédicas</option>
								<option value="Doctorado en Biomédicas" data-nivel="doctorado">Doctorado en Biomédicas</option>
								<option value="Maestría en Seguridad" data-nivel="maestria">Maestría en Seguridad</option>
								<option value="Maestría en Enseñanza de las Ciencias Exactas" data-nivel="maestria">Maestría en Enseñanza de las Ciencias Exactas</option>
							</select>
						</div>
						<div class="col-md-6 form-group">
							<label>Ingreso *</label>
							<input type="date" class="form-control" id="reg-ingreso" required>
						</div>
					</div>
					<div class="row">
						<div class="col-md-6 form-group">
							<label>Correo institucional *</label>
							<input type="email" class="form-control" id="reg-correo" required>
						</div>
						<div class="col-md-6 form-group">
							<label>Teléfono *</label>
							<input type="tel" class="form-control" id="reg-telefono" placeholder="10 dígitos" required>
						</div>
					</div>
					<div class="row">
						<div class="col-md-12 form-group">
							<label>Contraseña *</label>
							<div class="input-group">
								<input type="password" class="form-control" id="reg-password" required>
								<div class="input-group-append">
									<button class="btn btn-outline-secondary" type="button" onclick="togglePass('reg-password')"><i class="fas fa-eye" id="eye-reg-password"></i></button>
								</div>
							</div>
							<small class="text-muted">Mín. 8 caracteres, 1 mayúscula, 1 minúscula, 1 número</small>
						</div>
					</div>
					<div class="form-group d-flex justify-content-center">
						<div class="g-recaptcha" data-sitekey="<?= htmlspecialchars($_ENV['RECAPTCHA_SITE_KEY'] ?? getenv('RECAPTCHA_SITE_KEY') ?: '', ENT_QUOTES, 'UTF-8') ?>"></div>
					</div>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
					<button type="submit" class="btn btn-success">Registrar</button>
				</div>
			</form>
		</div>
	</div>
</div>

<!-- Modal Recuperar Password -->
<div class="modal fade" id="modalRecuperarPassword" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered" role="document">
		<div class="modal-content">
			<div class="modal-header" style="background:#691C32;color:#fff;">
				<h5 class="modal-title">Recuperar contraseña</h5>
				<button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
			</div>
			<div class="modal-body">
				<div class="form-group">
					<label>Correo institucional</label>
					<input type="email" class="form-control" id="recover-email" placeholder="usuario@inaoep.mx">
				</div>
				<button class="btn btn-success w-100" id="btn-send-recover">Enviar enlace</button>
			</div>
		</div>
	</div>
</div>

<!-- Modal Reset Password -->
<div class="modal fade" id="modalResetPassword" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered" role="document">
		<div class="modal-content">
			<div class="modal-header" style="background:#691C32;color:#fff;">
				<h5 class="modal-title">Restablecer contraseña</h5>
				<button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
			</div>
			<div class="modal-body">
				<input type="hidden" id="reset-token" value="<?= htmlspecialchars($_GET['reset_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
				<div class="form-group">
					<label>Nueva contraseña</label>
					<div class="input-group">
						<input type="password" class="form-control" id="reset-new-password" placeholder="Nueva contraseña">
						<div class="input-group-append">
							<button class="btn btn-outline-secondary" type="button" onclick="togglePass('reset-new-password')"><i class="fas fa-eye" id="eye-reset-new-password"></i></button>
						</div>
					</div>
				</div>
				<div class="form-group">
					<label>Confirmar contraseña</label>
					<div class="input-group">
						<input type="password" class="form-control" id="reset-confirm-password" placeholder="Confirmar contraseña">
						<div class="input-group-append">
							<button class="btn btn-outline-secondary" type="button" onclick="togglePass('reset-confirm-password')"><i class="fas fa-eye" id="eye-reset-confirm-password"></i></button>
						</div>
					</div>
				</div>
				<small class="text-muted d-block mb-3">Mín. 8 caracteres, 1 mayúscula, 1 minúscula y 1 número.</small>
				<button class="btn btn-success w-100" id="btn-reset-password">Actualizar contraseña</button>
			</div>
		</div>
	</div>
</div>
<br><br><br>

<?php include './view/components/footer/footer.php'; ?>
<?php endif; ?>

<!-- Scripts al final del body, jQuery UNA SOLA VEZ -->
<script src="assets/js/jquery-3.6.0.min.js"></script></script>
<script src="assets/js/popper.min.js"></script>
<script src="assets/js/bootstrap.min.js"></script>
<script src="assets/js/bootbox.min.js"></script>
<script src="https://www.google.com/recaptcha/api.js" async defer></script>
<script src="controller/signin/script_login.js?v=<?= time() ?>"></script>
<script src="assets/js/fontawesome.all.min.js"></script></script>

<script>
	$(document).ready(function() {
		var activation = '<?= htmlspecialchars($_GET['activation'] ?? '', ENT_QUOTES, 'UTF-8') ?>';
		if (activation === 'success') {
			bootbox.alert({
				closeButton: false,
				title: 'Cuenta activada',
				message: 'Tu cuenta se activó correctamente. Ya puedes iniciar sesión.',
				buttons: { ok: { label: 'ok', className: 'btn-success' } }
			});
		}
		if (activation === 'error') {
			bootbox.alert({
				closeButton: false,
				title: 'Enlace inválido',
				message: 'El enlace de activación es inválido o expiró.',
				buttons: { ok: { label: 'ok', className: 'btn-danger' } }
			});
		}

		var resetToken = $('#reset-token').val();
		if (resetToken) {
			$('#modalResetPassword').modal('show');
		}

		window.togglePass = function(id) {
			var inp = document.getElementById(id);
			var ico = document.getElementById('eye-' + id);
			if (inp.type === 'password') { inp.type = 'text'; ico.classList.replace('fa-eye', 'fa-eye-slash'); }
			else { inp.type = 'password'; ico.classList.replace('fa-eye-slash', 'fa-eye'); }
		};

		function disableBack() {
			window.history.forward();
		}
		window.onload = disableBack();
		window.onpageshow = function(e) {
			if (e.persisted) disableBack();
		}
	});
</script>
</body>
</html>
