// Definir el plugin inputFilter primero
(function($) {
    $.fn.inputFilter = function(inputFilter) {
        return this.on("input keydown keyup mousedown mouseup select contextmenu drop", function() {
        if (inputFilter(this.value)) {
            this.oldValue = this.value;
            this.oldSelectionStart = this.selectionStart;
            this.oldSelectionEnd = this.selectionEnd;
        } else if (this.hasOwnProperty("oldValue")) {
            this.value = this.oldValue;
            this.setSelectionRange(this.oldSelectionStart, this.oldSelectionEnd);
        } else {
            this.value = "";
        }
        });
    };
}(jQuery));

$(document).ready(function() {
	function isStrongPassword(password) {
		return /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/.test(password);
	}

	// Aviso de activación de cuenta: index.php pasa el resultado por ?activation=
	// leído del data-activation del <body> (nunca interpolado directo en un <script>).
	var activation = document.body.dataset.activation || '';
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

	// Si venimos de un link de recuperación de contraseña, el token queda en un
	// input oculto (#reset-token) y abrimos el modal correspondiente automáticamente.
	var resetToken = $('#reset-token').val();
	if (resetToken) {
		$('#modalResetPassword').modal('show');
	}

	// Evita que el botón "atrás" del navegador muestre una página cacheada tras el login/logout.
	function disableBack() {
		window.history.forward();
	}
	window.onload = disableBack();
	window.onpageshow = function (e) {
		if (e.persisted) disableBack();
	};

    $("#username").inputFilter(function(value) {
        return /^[a-zA-Z0-9@_.-]*$/.test(value); // Agrega '@' a la validación
    });

    function filtrarProgramas(nivel) {
        var $select = $("#reg-programa");
        $select.val("");
        $select.find("option[data-nivel]").each(function() {
            $(this).toggle($(this).data("nivel") === nivel);
        });
    }

    $("#reg-grado").on("change", function() {
        var nivel = $(this).val();
        if (nivel) {
            filtrarProgramas(nivel);
            $("#reg-programa").prop("disabled", false);
        } else {
            $("#reg-programa").find("option[data-nivel]").hide();
            $("#reg-programa").val("").prop("disabled", true);
        }
    }).trigger("change");

    $("#form-registro-alumno").on("submit", function(event) {
        event.preventDefault();

        var payload = {
            action: 3,
            nombre: $("#reg-nombre").val().trim(),
            matricula: $("#reg-matricula").val().trim(),
            grado_en_curso: $("#reg-grado").val().trim(),
            programa: $("#reg-programa").val().trim(),
            ingreso: $("#reg-ingreso").val().trim(),
            correo: $("#reg-correo").val().trim().toLowerCase(),
            telefono: $("#reg-telefono").val().trim(),
            password: $("#reg-password").val(),
            captcha: (typeof grecaptcha !== 'undefined') ? grecaptcha.getResponse() : ''
        };

        if (!payload.nombre || !payload.matricula || !payload.grado_en_curso || !payload.programa || !payload.ingreso || !payload.correo || !payload.telefono || !payload.password) {
            bootbox.alert({
                closeButton: false,
                message: 'Todos los campos del registro son obligatorios.',
                buttons: { ok: { label: 'ok', className: 'btn-success' } }
            });
            return;
        }

        if (!payload.captcha) {
            bootbox.alert({
                closeButton: false,
                message: 'Por favor confirma que no eres un robot.',
                buttons: { ok: { label: 'ok', className: 'btn-success' } }
            });
            return;
        }

        if (!/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/.test(payload.password)) {
            bootbox.alert({
                closeButton: false,
                message: 'La contraseña debe tener mínimo 8 caracteres, 1 mayúscula, 1 minúscula y 1 número.',
                buttons: { ok: { label: 'ok', className: 'btn-success' } }
            });
            return;
        }

        var $btn = $(this).find("button[type=submit]");
        $btn.prop("disabled", true).text("Registrando...");

        $.ajax({
            url: "controller/signin/controller_login.php",
            cache: false,
            type: 'POST',
            dataType: 'JSON',
            data: payload,
            success: function(response) {
                if (response && response.success) {
                    $("#modalRegistroAlumno").modal("hide");
                    $("#form-registro-alumno")[0].reset();

                    bootbox.alert({
                        closeButton: false,
                        title: 'Registro exitoso',
                        message: (response.message || 'Tu cuenta ha sido creada. Ya puedes iniciar sesión.'),
                        buttons: { ok: { label: 'ok', className: 'btn-success' } }
                    });
                } else {
                    if (typeof grecaptcha !== 'undefined') grecaptcha.reset();
                    bootbox.alert({
                        closeButton: false,
                        title: 'No se pudo registrar',
                        message: (response && response.message) ? response.message : 'Ocurrió un error al registrar el alumno.',
                        buttons: { ok: { label: 'ok', className: 'btn-success' } }
                    });
                }
            },
            error: function() {
                if (typeof grecaptcha !== 'undefined') grecaptcha.reset();
                bootbox.alert({
                    closeButton: false,
                    title: 'Error',
                    message: 'No se pudo completar el registro en este momento.',
                    buttons: { ok: { label: 'ok', className: 'btn-success' } }
                });
            },
            complete: function() {
                $btn.prop("disabled", false).text("Registrar");
            }
        });
    });

    $("#btn-forgot-password").on("click", function(event) {
        event.preventDefault();
        $("#recover-email").val("");
        $("#modalRecuperarPassword").modal("show");
    });

    $("#btn-send-recover").on("click", function() {
        var correo = $("#recover-email").val().trim().toLowerCase();
        if (!correo) {
            bootbox.alert({ closeButton:false, message:'Ingresa tu correo institucional.', buttons:{ ok:{ label:'ok', className:'btn-success' } } });
            return;
        }
        $.ajax({
            url: "controller/signin/controller_login.php",
            type: "POST",
            dataType: "JSON",
            data: { action: 5, correo: correo },
            success: function(res) {
                $("#modalRecuperarPassword").modal("hide");
                bootbox.alert({
                    closeButton: false,
                    title: 'Recuperación',
                    message: (res && res.message) ? res.message : 'Si el correo existe, recibirás instrucciones.',
                    buttons: { ok: { label: 'ok', className: 'btn-success' } }
                });
            }
        });
    });

    $("#btn-reset-password").on("click", function() {
        var token = $("#reset-token").val();
        var pass1 = $("#reset-new-password").val();
        var pass2 = $("#reset-confirm-password").val();

        if (!token) {
            bootbox.alert({ closeButton:false, message:'Token inválido.', buttons:{ ok:{ label:'ok', className:'btn-danger' } } });
            return;
        }
        if (!isStrongPassword(pass1)) {
            bootbox.alert({ closeButton:false, message:'La contraseña debe tener mínimo 8 caracteres, 1 mayúscula, 1 minúscula y 1 número.', buttons:{ ok:{ label:'ok', className:'btn-danger' } } });
            return;
        }
        if (pass1 !== pass2) {
            bootbox.alert({ closeButton:false, message:'Las contraseñas no coinciden.', buttons:{ ok:{ label:'ok', className:'btn-danger' } } });
            return;
        }

        $.ajax({
            url: "controller/signin/controller_login.php",
            type: "POST",
            dataType: "JSON",
            data: { action: 6, token: token, new_password: pass1 },
            success: function(res) {
                if (res && res.success) {
                    $("#modalResetPassword").modal("hide");
                    bootbox.alert({
                        closeButton: false,
                        title: 'Contraseña actualizada',
                        message: res.message || 'Tu contraseña fue actualizada.',
                        buttons: { ok: { label: 'ok', className: 'btn-success' } },
                        callback: function() {
                            window.history.replaceState({}, document.title, window.location.pathname);
                        }
                    });
                } else {
                    bootbox.alert({ closeButton:false, message:(res && res.message) ? res.message : 'No se pudo actualizar la contraseña.', buttons:{ ok:{ label:'ok', className:'btn-danger' } } });
                }
            }
        });
    });
});


function logout() {
    $.ajax({
        url: "../../controller/signin/controller_login.php",
        cache: false,
        type: 'POST',
        data: { action: 2 },
        success: function(result) {
            location.href = "../../index.php";
        }
    });
}
// Funcion para finalizar la sesion
$("#btnLogout").click(function() {
    bootbox.confirm({
        title: tituloConfirmarLogout(),
        message: mensajeConfirmarLogout(),
        buttons: {
            cancel: {
                label: 'Cancelar',
                className: 'btnCancel'
            },
            confirm: {
                label: 'Aceptar',
                className: 'btnConfirm'
            }
        },
        closeButton: false,
        callback: function(result) {
            if (result != false) {
                logout();
            }
        }
    });
});

// Funcion del boton que se usa para iniciar sesion 
$("#login-form").submit(function(event) {
    event.preventDefault();
    var username = $("#username").val().trim().toLowerCase();
    var password = $("#password").val();  
     
    if(username != '' && password != '' ) {
                $.ajax({
                    url: "controller/signin/controller_login.php",
                    cache: false,
                    type: 'POST',
                    dataType: 'JSON',
                    data: { action:1 , username: username, password: password, csrf_token: $("#csrf_token").val() },
                    success: function(response){
                        console.log("Respuesta del servidor:", response);
                        if(response && response.success)
                        {
                            location.href = "view/inicio/inicio.php";
                        } else {
                            var msg = (response && response.message) ? response.message : 'Favor de verificar el correo y contraseña.';
                            bootbox.alert({
                               closeButton: false,
                               title: 'Error en la información de acceso.',
                               message: msg,
                               closeButton: false,
                               backdrop: true,
                               onEscape:true,
                               buttons: {
                                   ok: {
                                       label: 'ok',
                                       className: 'btn-success'
                                   }
                               }
                           });
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error("Error AJAX:", status, error);
                        console.error("Respuesta del servidor:", xhr.responseText);
                        bootbox.alert({
                            closeButton: false,
                            title: 'Error de conexión',
                            message: mensajeErrorConexionLogin(error),
                            buttons: {
                                ok: {
                                    label: 'ok',
                                    className: 'btn-danger'
                                }
                            }
                        });
                    }
                });
    } else {
        bootbox.alert({
            closeButton: false,
            message: 'Todos los campos son obligatorios.',
            backdrop: true,
            onEscape:true,
            buttons: {
                ok: {
                    label: 'ok',
                    className: 'btn-success'
                }
            }
        });
    }
});


// Funcion para finalizar la sesion y PEM
$("#btnLogoutPem").click(function() {
    bootbox.confirm({
        title: tituloConfirmarLogout(),
        message: mensajeConfirmarLogoutPem(),
        buttons: {
            cancel: {
                label: 'Cancelar',
                className: 'btnCancel'
            },
            confirm: {
                label: 'Aceptar',
                className: 'btnConfirm'
            }
        },
        closeButton: false,
        callback: function(result) {
            if (result != false) {
                logout();
                deleteInfo();
            }
        }
    });
});

function deleteInfo() {

     $.ajax({
        url: "../../controller/firmar/controller_firmar.php",
        cache: false,
        type: 'POST',
        data: { action: 2 },
        success: function(result) {
            console.log("OK delete");  
        }
    });
}
