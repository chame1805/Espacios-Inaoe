// Funciones de vista para script_login.js (login, registro, logout). Este archivo
// se incluye en todas las páginas que cargan script_login.js: la propia página de
// login (index.php) y cualquier vista interna que reutilice su botón de logout.
// No hace peticiones ni toca el DOM directamente.

function tituloConfirmarLogout() {
    return "<h4>Cerrar sesión</h4>";
}

function mensajeConfirmarLogout() {
    return "<h5>Está a apunto de cerrar la sesión. Para continuar presione el botón <b>Aceptar</b></h5>";
}

function mensajeConfirmarLogoutPem() {
    return "<h5>Está a apunto de cerrar la sesión y borrar el archivo <b>.PEM</b> Para continuar presione el botón <b>Aceptar</b></h5>";
}

function mensajeErrorConexionLogin(error) {
    return 'No se pudo conectar con el servidor. Error: ' + error + '<br><br>Revisa la consola del navegador para más detalles.';
}
