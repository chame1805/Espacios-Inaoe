<?php 
include_once 'core/Config.php';
include_once 'core/Router.php';
include_once 'core/Controller.php';
session_start();
if(isset($_SESSION['username']))
{
	header("Location: view/home/home.php");
	exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<?php if(!isset($_SESSION['username'])): ?>
<head>
	<meta charset="UTF-8">
	<title>Sistema de Administración de Espacios - INAOE</title>
	<link rel="stylesheet" href="assets/css/bootstrap.min.css">
	<link rel="stylesheet" href="assets/css/estilos.css">
	<link rel="stylesheet" href="./assets/css/navLogin.css">
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css" integrity="sha512-KfkfwYDsLkIlwQp6LFnl8zNdLGxu9YAA1QvwINks4PhcElQSvqcyVLLD9aMhXd13uQjoXtEKNosOWaZqXgel0g==" crossorigin="anonymous" referrerpolicy="no-referrer" />
	<script src= "https://code.jquery.com/jquery-3.6.0.min.js"  integrity= "sha256-/xUj+3OJU5yExlq6GSYGSHk7tPXikynS7ogEvDej/m4="  crossorigin="anonymous">
    </script>
</head>
<body >

<nav class="navbar">
        <div class="container-fluid">
            <div class="contNav">
                <div class="contGob">
                    <a class="navbar-brand" href="https://www.gob.mx/"><img
                        src="https://framework-gb.cdn.gob.mx/landing/img/logoheader.svg" width="110" height="35"
                        alt="PÃƒÂ¡gina de inicio, Gobierno de MÃƒÂ©xico"></a>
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
                        <i class="fa-solid fa-user-plus mr-1"></i> Registrar alumno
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
						<!--/<img src="assets/images/siste_4.png" style="max-width:100%;width: 300px; height:100px; align:center">-->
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
								</div>
								<small class="text-muted d-block mb-2">Mínimo 8 caracteres, 1 mayúscula, 1 minúscula y 1 número.</small>
								<div class="text-center mb-3">
									<a href="#" id="btn-forgot-password" style="font-size:13px;">¿Olvidaste tu contraseña?</a>
								</div>
								<!--<div class="form-group">
								<label for="password">Contraseña</label>
								<input type="password" class="form-control" id="password">
							</div>-->
							<div style="display:flex;  justify-content:center;">
							<button type="submit" style="display:flex;  justify-content:center; " class="btn btn-success w-20">ENTRAR</button>
							</div>
								
								<!--<button type="submit" class="btn btn-success w-100" disabled>PÁGINA EN MANTENIMIENTO</button>-->
							</div>
						</div>
					</div>
				</form>
			</div>
		</div>

<div class="modal fade" id="modalRegistroAlumno" tabindex="-1" role="dialog" aria-hidden="true">
	<div class="modal-dialog modal-lg modal-dialog-centered" role="document">
		<div class="modal-content">
			<div class="modal-header" style="background:#691C32;color:#fff;">
				<h5 class="modal-title">Registro de alumno</h5>
				<button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
			</div>
			<form id="form-registro-alumno">
				<div class="modal-body">
					<div class="row">
						<div class="col-md-6 form-group">
							<label>Nombre *</label>
							<input type="text" class="form-control" id="reg-nombre" required>
						</div>
						<div class="col-md-6 form-group">
							<label>Apellidos *</label>
							<input type="text" class="form-control" id="reg-apellidos" required>
						</div>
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
							</select>
						</div>
					</div>
					<div class="row">
						<div class="col-md-6 form-group">
							<label>Programa *</label>
							<select class="form-control" id="reg-programa" required>
								<option value="">Seleccione...</option>
								<option value="Maestría en Ciencias en la Especialidad de Astrofísica">Maestría en Ciencias en la Especialidad de Astrofísica</option>
								<option value="Doctorado en Ciencias en la Especialidad de Astrofísica">Doctorado en Ciencias en la Especialidad de Astrofísica</option>
								<option value="Maestría en Ciencias en la Especialidad de Electrónica">Maestría en Ciencias en la Especialidad de Electrónica</option>
								<option value="Doctorado en Ciencias en la Especialidad de Electrónica">Doctorado en Ciencias en la Especialidad de Electrónica</option>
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
							<label>Teléfono</label>
							<input type="tel" class="form-control" id="reg-telefono" placeholder="10 dígitos">
						</div>
					</div>
					<div class="row">
						<div class="col-md-12 form-group">
							<label>Contraseña *</label>
							<input type="password" class="form-control" id="reg-password" required>
							<small class="text-muted">Mín. 8 caracteres, 1 mayúscula, 1 minúscula, 1 número</small>
						</div>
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
					<input type="password" class="form-control" id="reset-new-password" placeholder="Nueva contraseña">
				</div>
				<div class="form-group">
					<label>Confirmar contraseña</label>
					<input type="password" class="form-control" id="reset-confirm-password" placeholder="Confirmar contraseña">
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
	
	<script src="https://code.jquery.com/jquery-3.2.1.min.js"></script>
	<script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.14.7/umd/popper.min.js"></script>
	<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/js/bootstrap.min.js"></script>
	<script src="https://cdnjs.cloudflare.com/ajax/libs/bootbox.js/5.3.2/bootbox.min.js"></script>
	<script src="controller/signin/script_login.js?v=<?= time() ?>"></script>
	<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/js/all.min.js" integrity="sha512-6PM0qYu5KExuNcKt5bURAoT6KCThUmHRewN3zUFNaoI6Di7XJPTMoT6K0nsagZKk2OB4L7E3q1uQKHNHd4stIQ==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>

	<!-- <script src="../../controller/signatureDocument/script_signature.js"></script> -->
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

            function disableBack() {
                window.history.forward()
            }
            window.onload = disableBack();
            window.onpageshow = function(e) {
                if (e.persisted)
                    disableBack();
            }

                 
        });
	</script>
</body>
</html>