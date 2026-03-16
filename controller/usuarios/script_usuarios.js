var loader = $(".loader");

$(function () {
    $(".loader").fadeOut("slow");
    $("#info").removeClass("d-none");
    listUser();
});

/* ---- Password validation rules ---- */
function validatePasswordRules(password) {
    return /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/.test(password);
}

/* ===== LISTADO DE USUARIOS ===== */
function listUser() {
    $.ajax({
        url: "../../controller/usuarios/controller_usuarios.php",
        cache: false,
        dataType: "JSON",
        type: "POST",
        data: { action: 1 },
        success: function (result) {
            var table = "";
            var count = 0;
            $.each(result, function (i, v) {
                count++;
                table += "<tr>"
                    + "<td class='text-center'>" + v.id_usuario + "</td>"
                    + "<td>" + v.nombre_completo + "</td>"
                    + "<td>" + v.correo_institucional + "</td>"
                    + "<td class='text-center'>" + v.matricula + "</td>"
                    + "<td class='text-center'><span class='badge " + badgeRol(v.rol) + "'>" + capitalise(v.rol) + "</span></td>"
                    + "<td>" + v.programa + "</td>"
                    + "<td class='text-center'>" + v.fecha_registro + "</td>"
                    + "<td class='text-center'>"
                    + "  <button class='btn btn-warning btn-sm mr-1' onclick='editUser(" + v.id_usuario + ")' title='Editar'><i class='fas fa-edit'></i></button>"
                    + "  <button class='btn btn-info btn-sm mr-1' onclick='changePasswordAdmin(" + v.id_usuario + ")' title='Cambiar contraseña'><i class='fas fa-key'></i></button>"
                    + "  <button class='btn btn-danger btn-sm' onclick='deleteUser(" + v.id_usuario + ")' title='Eliminar'><i class='fas fa-trash'></i></button>"
                    + "</td></tr>";
            });
            $("#pf").text(count);
            if (count > 0) {
                $("#table-users").html(table);
            } else {
                $("#table-users").html("<tr><td colspan='8' class='text-center text-muted'>No hay usuarios registrados</td></tr>");
            }
        }
    });
}

function badgeRol(rol) {
    switch (rol) {
        case "admin":  return "badge-danger";
        case "alumno": return "badge-primary";
        case "tutor":  return "badge-success";
        case "comite": return "badge-warning";
        default:       return "badge-secondary";
    }
}

function capitalise(s) {
    return s ? s.charAt(0).toUpperCase() + s.slice(1) : "";
}

/* ===== NUEVO USUARIO ===== */
function newUser() {
    loadRoles("#sel-rol");
    loadProgramas("#sel-programa");
    $("#formUserId").val("");
    $("#formNombre").val("");
    $("#formCorreo").val("");
    $("#formMatricula").val("");
    $("#formTelefono").val("");
    $("#formGeneracion").val("");
    $("#formPassword").val("");
    $("#passwordGroup").show();
    $("#modalUsuarioLabel").text("Nuevo Usuario");
    $("#modalUsuario").modal("show");
}

/* ===== EDITAR USUARIO ===== */
function editUser(id) {
    loadRoles("#sel-rol");
    loadProgramas("#sel-programa");

    $.ajax({
        url: "../../controller/usuarios/controller_usuarios.php",
        type: "POST",
        dataType: "JSON",
        data: { action: 6, id_usuario: id },
        success: function (r) {
            if (r.status === 200 && r.data) {
                var d = r.data;
                $("#formUserId").val(d.id_usuario);
                $("#formNombre").val(d.nombre_completo);
                $("#formCorreo").val(d.correo_institucional);
                $("#formMatricula").val(d.matricula);
                $("#formTelefono").val(d.telefono);
                $("#formGeneracion").val(d.generacion);
                setTimeout(function () {
                    $("#sel-rol").val(d.id_rol);
                    $("#sel-programa").val(d.id_programa || "");
                }, 300);
                $("#passwordGroup").hide();
                $("#modalUsuarioLabel").text("Editar Usuario");
                $("#modalUsuario").modal("show");
            }
        }
    });
}

/* ===== GUARDAR / ACTUALIZAR ===== */
$("#formUsuario").on("submit", function (e) {
    e.preventDefault();
    var id = $("#formUserId").val();
    var nombre    = $("#formNombre").val().trim();
    var correo    = $("#formCorreo").val().trim();
    var matricula = $("#formMatricula").val().trim();
    var telefono  = $("#formTelefono").val().trim();
    var generacion= $("#formGeneracion").val().trim();
    var id_rol    = $("#sel-rol").val();
    var id_programa = $("#sel-programa").val();

    if (!nombre || !correo || !matricula || !id_rol) {
        toastr.warning("Completa los campos obligatorios.");
        return;
    }

    if (id) {
        // Update
        $.ajax({
            url: "../../controller/usuarios/controller_usuarios.php",
            type: "POST",
            dataType: "JSON",
            data: { action: 12, id_usuario: id, nombre: nombre, correo: correo, matricula: matricula,
                    id_rol: id_rol, id_programa: id_programa, telefono: telefono, generacion: generacion },
            success: function (r) {
                if (r.status === 200) {
                    toastr.success("Usuario actualizado.");
                    $("#modalUsuario").modal("hide");
                    listUser();
                } else {
                    toastr.error(r.message || "Error al actualizar.");
                }
            }
        });
    } else {
        // Save new
        var password = $("#formPassword").val().trim();
        if (!password) { toastr.warning("Ingresa una contraseña."); return; }
        if (!validatePasswordRules(password)) {
            toastr.warning("La contraseña debe tener min. 8 caracteres, 1 mayúscula, 1 minúscula y 1 número.");
            return;
        }
        $.ajax({
            url: "../../controller/usuarios/controller_usuarios.php",
            type: "POST",
            dataType: "JSON",
            data: { action: 10, nombre: nombre, correo: correo, matricula: matricula,
                    id_rol: id_rol, id_programa: id_programa, telefono: telefono,
                    generacion: generacion, password: password },
            success: function (r) {
                if (r && r.success) {
                    toastr.success(r.message || "Usuario creado.");
                    if (r.warning) {
                        toastr.warning(r.warning);
                    }
                    $("#modalUsuario").modal("hide");
                    listUser();
                } else {
                    toastr.error((r && r.message) ? r.message : "Error al crear usuario.");
                }
            }
        });
    }
});

/* ===== ELIMINAR USUARIO ===== */
function deleteUser(id) {
    bootbox.confirm({
        title: "<h5>Eliminar usuario</h5>",
        message: "¿Está seguro de eliminar este usuario?",
        buttons: {
            cancel:  { label: "Cancelar", className: "btnCancel" },
            confirm: { label: "Eliminar", className: "btn-danger" }
        },
        closeButton: false,
        callback: function (ok) {
            if (ok) {
                $.ajax({
                    url: "../../controller/usuarios/controller_usuarios.php",
                    type: "POST",
                    dataType: "JSON",
                    data: { action: 5, id_usuario: id },
                    success: function (r) {
                        if (r.status === "success") {
                            toastr.success(r.message);
                            listUser();
                        } else {
                            toastr.error(r.message || "Error.");
                        }
                    }
                });
            }
        }
    });
}

/* ===== CAMBIAR CONTRASEÑA (ADMIN) ===== */
function changePasswordAdmin(id) {
    bootbox.prompt({
        title: "Nueva contraseña para el usuario #" + id,
        inputType: "password",
        buttons: {
            cancel:  { label: "Cancelar", className: "btnCancel" },
            confirm: { label: "Guardar",  className: "btn-success" }
        },
        callback: function (pw) {
            if (pw === null) return;
            if (!validatePasswordRules(pw)) {
                toastr.warning("Min. 8 caracteres, 1 mayúscula, 1 minúscula, 1 número.");
                return;
            }
            $.ajax({
                url: "../../controller/usuarios/controller_usuarios.php",
                type: "POST",
                dataType: "JSON",
                data: { action: 7, id_usuario: id, new_password: pw },
                success: function (r) {
                    if (r.status === 200) {
                        toastr.success("Contraseña actualizada.");
                    } else {
                        toastr.error("Error al actualizar contraseña.");
                    }
                }
            });
        }
    });
}

/* ===== MI CUENTA: cargar datos ===== */
function loadMiCuenta(id_usuario) {
    $.ajax({
        url: "../../controller/usuarios/controller_usuarios.php",
        type: "POST",
        dataType: "JSON",
        data: { action: 2, id_usuario: id_usuario },
        success: function (r) {
            if (r) {
                $("#mi-nombre").text(r.nombre_completo || "—");
                $("#mi-correo").text(r.correo_institucional || "—");
                $("#mi-matricula").text(r.matricula || "—");
                $("#mi-rol").text(capitalise(r.rol) || "—");
                $("#mi-programa").text(r.programa || "—");
                $("#mi-telefono").text(r.telefono || "—");
                $("#mi-generacion").text(r.generacion || "—");
                $("#mi-fecha").text(r.fecha_registro || "—");
            }
        }
    });
}

/* ===== MI CUENTA: cambiar contraseña ===== */
function saveMyPassword(id_usuario) {
    var cur  = $("#currentPassword").val();
    var np   = $("#newPassword").val();
    var conf = $("#confirmPassword").val();

    if (np !== conf) { toastr.warning("Las contraseñas nuevas no coinciden."); return; }
    if (!validatePasswordRules(np)) {
        toastr.warning("Min. 8 caracteres, 1 mayúscula, 1 minúscula, 1 número.");
        return;
    }

    $.ajax({
        url: "../../controller/usuarios/controller_usuarios.php",
        type: "POST",
        dataType: "JSON",
        data: { action: 3, id_usuario: id_usuario, currentPassword: cur, newPassword: np },
        success: function (r) {
            if (r.success) {
                toastr.success("Contraseña actualizada.");
                $("#modalPassword").modal("hide");
            } else {
                toastr.error(r.msg || "Error al actualizar.");
            }
        }
    });
}

/* ===== Helpers para selects ===== */
function loadRoles(sel) {
    $.ajax({
        url: "../../controller/usuarios/controller_usuarios.php",
        type: "POST",
        dataType: "JSON",
        data: { action: 8 },
        success: function (r) {
            var opts = '<option value="">Seleccione...</option>';
            $.each(r, function (i, v) {
                opts += '<option value="' + v.id_rol + '">' + capitalise(v.nombre) + '</option>';
            });
            $(sel).html(opts);
        }
    });
}

function loadProgramas(sel) {
    $.ajax({
        url: "../../controller/usuarios/controller_usuarios.php",
        type: "POST",
        dataType: "JSON",
        data: { action: 9 },
        success: function (r) {
            var opts = '<option value="">Sin programa</option>';
            $.each(r, function (i, v) {
                opts += '<option value="' + v.id_programa + '">' + v.nombre_programa + '</option>';
            });
            $(sel).html(opts);
        }
    });
}
