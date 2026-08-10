// Inicialización propia de view/usuarios/cuenta.php ("Mi Cuenta"). loadMiCuenta() vive en
// script_usuarios.js (se carga antes que este archivo) porque también la usa el listado de admin.

$(function () {
    $(".loader").fadeOut("slow");
    loadMiCuenta(parseInt(document.body.dataset.idUsuario || 0, 10));
});

$("#modalPassword").on("hidden.bs.modal", function () {
    $(this).find("input[type='password']").val("");
    $(this).find("input[type='text']").attr("type", "password");
    $(this).find("[id^='eye-']").removeClass('fa-eye-slash').addClass('fa-eye');
});
