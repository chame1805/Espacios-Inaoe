// Lógica de view/perfil/perfil.php: guardar datos del perfil, cambiar contraseña, cargar
// programas académicos dependientes del grado, y logout. Los datos de sesión que antes se
// inyectaban con <script> en la vista ahora se leen de los data-* del <body>.

var _ROL_ACTUAL          = document.body.dataset.rol || '';
var _ID_USUARIO_ACTUAL   = parseInt(document.body.dataset.idUsuario || 0, 10);
var _ID_PROGRAMA_ACTUAL  = document.body.dataset.idPrograma || '';

$(function () {
    $(".loader").fadeOut("slow");

    // Solo para alumnos: cargar programas al entrar
    if (_ROL_ACTUAL !== 'admin') {
        var nivelInicial = $("#p-grado").val();
        if (nivelInicial) {
            cargarProgramas(nivelInicial, _ID_PROGRAMA_ACTUAL);
        } else {
            $("#p-programa").html(optPrimeroSeleccioneGradoPerfil());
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
            data: { action: 3, id_usuario: _ID_USUARIO_ACTUAL, currentPassword: actual, newPassword: nueva },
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
        $("#p-programa").html(optPrimeroSeleccioneGradoPerfil());
        return;
    }
    $.ajax({
        url: "../../controller/usuarios/controller_usuarios.php",
        type: "POST", dataType: "JSON",
        data: { action: 9, nivel: nivel },
        success: function (r) {
            $("#p-programa").html(renderOpcionesProgramasPerfil(r, selectedId));
        }
    });
}
