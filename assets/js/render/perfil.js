// Funciones de vista para el módulo de perfil: reciben datos ya obtenidos
// del controlador (controller_usuarios.php) y devuelven el HTML a insertar.
// No hacen peticiones ni tocan el DOM directamente.

function optPrimeroSeleccioneGradoPerfil() {
    return '<option value="">Primero seleccione el grado</option>';
}

// Opciones del <select> de programa del perfil, con el programa actual preseleccionado.
function renderOpcionesProgramasPerfil(lista, selectedId) {
    var opts = '<option value="">Seleccione...</option>';
    $.each(lista, function (i, v) {
        var sel = (String(v.id_programa) === String(selectedId)) ? ' selected' : '';
        opts += '<option value="' + v.id_programa + '"' + sel + '>' + v.nombre_programa + '</option>';
    });
    return opts;
}
