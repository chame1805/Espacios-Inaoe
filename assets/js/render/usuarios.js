// Funciones de vista para el módulo de usuarios: reciben datos ya obtenidos
// del controlador (controller_usuarios.php) y devuelven el HTML a insertar.
// No hacen peticiones ni tocan el DOM directamente.

function badgeRol(rol) {
    switch (rol) {
        case "admin":  return "badge-danger";
        case "alumno": return "badge-primary";
        default:       return "badge-secondary";
    }
}

// Una fila de la tabla de usuarios.
function renderFilaUsuario(v) {
    var activada = v.email_verificado_at && v.email_verificado_at !== "";
    var estadoBadge = activada
        ? "<span class='badge badge-success'>Cuenta activada</span>"
        : "<span class='badge badge-secondary'>Cuenta desactivada</span>";
    var rowStyle = activada ? "" : " style='opacity:.75;'";

    return "<tr" + rowStyle + ">"
        + "<td class='text-center'>" + v.id_usuario + "</td>"
        + "<td>" + v.nombre_completo + "</td>"
        + "<td>" + v.correo_institucional + "</td>"
        + "<td class='text-center'>" + v.matricula + "</td>"
        + "<td class='text-center'><span class='badge " + badgeRol(v.rol) + "'>" + capitalise(v.rol) + "</span></td>"
        + "<td>" + v.programa + "</td>"
        + "<td class='text-center'>" + formatFechaMX(v.fecha_registro) + "</td>"
        + "<td class='text-center'>" + estadoBadge + "</td>"
        + "<td class='text-center'><div class='btn-group' role='group'>"
        + (!activada ? "<button class='btn btn-success btn-sm' onclick='activateUser(" + v.id_usuario + ")' title='Activar cuenta'><i class='fas fa-user-check'></i></button>" : "")
        + "<button class='btn btn-warning btn-sm' onclick='editUser(" + v.id_usuario + ")' title='Editar'><i class='fas fa-edit'></i></button>"
        + "<button class='btn btn-info btn-sm' onclick='changePasswordAdmin(" + v.id_usuario + ")' title='Cambiar contraseña'><i class='fas fa-key'></i></button>"
        + "<button class='btn btn-danger btn-sm' onclick='deleteUser(" + v.id_usuario + ")' title='Eliminar'><i class='fas fa-trash'></i></button>"
        + "</div></td></tr>";
}

// Cuerpo completo de la tabla de usuarios (con el placeholder de "sin usuarios").
function renderTablaUsuarios(result) {
    var html = "";
    $.each(result, function (i, v) {
        html += renderFilaUsuario(v);
    });
    return html || "<tr><td colspan='9' class='text-center text-muted'>No hay usuarios registrados</td></tr>";
}

// Opciones del <select> de rol (modal "Nuevo/Editar usuario").
function renderOpcionesRoles(roles) {
    var opts = '<option value="">Seleccione...</option>';
    $.each(roles, function (i, v) {
        opts += '<option value="' + v.id_rol + '">' + capitalise(v.nombre) + '</option>';
    });
    return opts;
}

// Opciones del <select> de programa. useNameAsValue=true: el value es el nombre_programa
// (flujo de registro de alumno); false: el value es id_programa.
function renderOpcionesProgramas(lista, useNameAsValue) {
    var opts = '<option value="">Seleccione...</option>';
    $.each(lista, function (i, v) {
        var val = useNameAsValue ? v.nombre_programa : v.id_programa;
        opts += '<option value="' + val + '">' + v.nombre_programa + '</option>';
    });
    return opts;
}

function optPrimeroSeleccioneGrado() {
    return '<option value="">Primero seleccione el grado</option>';
}

function tituloConfirmarEliminarUsuario() {
    return "<h5>Eliminar usuario</h5>";
}

function tituloConfirmarActivarCuenta() {
    return "<h5>Activar cuenta</h5>";
}

function labelBtnRegistrar() {
    return '<i class="fas fa-user-plus mr-1"></i>Registrar';
}
