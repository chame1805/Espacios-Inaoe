$(document).ready(function() {
    $("#username").inputFilter(function(value) {
        return /^[a-zA-Z0-9@_.-]*$/.test(value); // Agrega '@' a la validación
    });
});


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
        title: "<h4>Cerrar sesión</h4>",
        message: "<h5>Está a apunto de cerrar la sesión. Para continuar presione el botón <b>Aceptar</b></h5>",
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
    var username = $("#username").val();
    var password = $("#password").val();  
     
    if(username != '' || password != '' ) {
                $.ajax({
                    url: "controller/signin/controller_login.php",
                    cache: false,
                    type: 'POST',
                    data: { action:1 , username: username, password: password },
                    success: function(response){
                        console.log("login-form ->"+response);
                        if(response == "no exit")
                        {
                             bootbox.alert({
                                closeButton: false,
                                title: 'Error en la información de acceso. ',
                                message: 'Favor de verificar el usuario y contraseña.',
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
                        if(response == 1 || response == 2 || response == 3)
                        {
                            location.href = "view/home/home.php";
                        }
                        
                        
                    }
                });
    } else {
        bootbox.alert({
            closeButton: false,
            message: 'Todos los campos son obligatorios.',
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
});


// Funcion para finalizar la sesion y PEM
$("#btnLogoutPem").click(function() {
    bootbox.confirm({
        title: "<h4>Cerrar sesión</h4>",
        message: "<h5>Está a apunto de cerrar la sesión y borrar el archivo <b>.PEM</b> Para continuar presione el botón <b>Aceptar</b></h5>",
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
