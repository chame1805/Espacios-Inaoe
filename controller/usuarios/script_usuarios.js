var loader = $(".loader");

$(function () {
    $(".loader").fadeOut("slow");
    $("#info").removeClass("d-none");
    listUser();

    setInterval(function () {
        if ($('.modal.show').length === 0) listUser();
    }, 30000);
});

function validatePasswordRules(password) {
    return /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/.test(password);
}

/* ===== LISTADO ===== */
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
                var activada = v.email_verificado_at && v.email_verificado_at !== "";
                var estadoBadge = activada
                    ? "<span class='badge badge-success'>Cuenta activada</span>"
                    : "<span class='badge badge-secondary'>Cuenta desactivada</span>";
                var rowStyle = activada ? "" : " style='opacity:.75;'";
                table += "<tr" + rowStyle + ">"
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
            });
            $("#pf").text(count);
            $("#table-users").html(count > 0 ? table : "<tr><td colspan='9' class='text-center text-muted'>No hay usuarios registrados</td></tr>");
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

    setTimeout(function () {
        $("#formUserId").val("");
        $("#formNombre").val("");
        $("#formCorreo").val("");
        $("#formMatricula").val("");
        $("#formGrado").val("");
        $("#sel-programa").html('<option value="">Primero seleccione el grado</option>');
        $("#formIngreso").val("");
        $("#formPassword").val("");
        $("#passwordGroup").show();
        $("#rolGroup").show();
        $("#sel-rol").prop("required", true);
        $("#modalUsuarioLabel").text("Nuevo Usuario");
        $("#modalUsuario").modal("show");
    }, 400);
}

/* ===== EDITAR USUARIO ===== */
function editUser(id) {
    $.when(
        $.ajax({
            url: "../../controller/usuarios/controller_usuarios.php",
            type: "POST", dataType: "JSON",
            data: { action: 6, id_usuario: id }
        }),
        $.ajax({
            url: "../../controller/usuarios/controller_usuarios.php",
            type: "POST", dataType: "JSON",
            data: { action: 8 }
        })
    ).done(function (resUser, resRoles) {
        var r = resUser[0];
        var roles = resRoles[0];

        if (r.status !== 200 || !r.data) return;
        var d = r.data;

        // Poblar select de roles
        var optsRol = '<option value="">Seleccione...</option>';
        $.each(roles, function (i, v) {
            optsRol += '<option value="' + v.id_rol + '">' + capitalise(v.nombre) + '</option>';
        });
        $("#sel-rol").html(optsRol).val(d.id_rol);

        // Campos simples
        $("#formUserId").val(d.id_usuario);
        $("#formNombre").val(d.nombre_completo || "");
        $("#formCorreo").val(d.correo_institucional || "");
        $("#formMatricula").val(d.matricula || "");
        $("#formGrado").val(d.nivel_academico || "");
        $("#formIngreso").val(d.fecha_ingreso ? d.fecha_ingreso.substring(0, 10) : "");

        // Cargar programas y seleccionar el actual
        loadProgramas("#sel-programa", d.nivel_academico || null, d.id_programa || "");

        $("#passwordGroup").hide();
        $("#rolGroup").show();
        $("#sel-rol").prop("required", true);
        $("#modalUsuarioLabel").text("Editar Usuario");
        $("#modalUsuario").modal("show");
    });
}

/* ===== GUARDAR / ACTUALIZAR ===== */
$("#formUsuario").on("submit", function (e) {
    e.preventDefault();

    var id          = $("#formUserId").val();
    var nombre      = $("#formNombre").val().trim();
    var correo      = $("#formCorreo").val().trim();
    var matricula   = $("#formMatricula").val().trim();
    var id_rol      = $("#sel-rol").val();
    var id_programa = $("#sel-programa").val();
    var grado       = $("#formGrado").val();
    var ingreso     = $("#formIngreso").val();

    if (!nombre || !correo || !matricula || !id_rol || !grado || !ingreso) {
        toastr.warning("Completa todos los campos obligatorios.");
        return;
    }

    if (id) {
        $.ajax({
            url: "../../controller/usuarios/controller_usuarios.php",
            type: "POST",
            dataType: "JSON",
            data: {
                action: 12,
                id_usuario: id,
                nombre: nombre,
                correo: correo,
                matricula: matricula,
                id_rol: id_rol,
                id_programa: id_programa,
                nivel_academico: grado,
                fecha_ingreso: ingreso
            },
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
        var password = $("#formPassword").val().trim();
        if (!password) { toastr.warning("Ingresa una contraseña."); return; }
        if (!validatePasswordRules(password)) {
            toastr.warning("La contraseña debe tener mín. 8 caracteres, 1 mayúscula, 1 minúscula y 1 número.");
            return;
        }
        $.ajax({
            url: "../../controller/usuarios/controller_usuarios.php",
            type: "POST",
            dataType: "JSON",
            data: {
                action: 10,
                nombre: nombre,
                correo: correo,
                matricula: matricula,
                id_rol: id_rol,
                id_programa: id_programa,
                password: password,
                nivel_academico: grado,
                fecha_ingreso: ingreso
            },
            success: function (r) {
                if (r && r.success) {
                    toastr.success(r.message || "Usuario creado.");
                    if (r.warning) toastr.warning(r.warning);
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

/* ===== ACTIVAR CUENTA (ADMIN) ===== */
function activateUser(id) {
    bootbox.confirm({
        title: "<h5>Activar cuenta</h5>",
        message: "¿Activar esta cuenta manualmente? El alumno podrá iniciar sesión sin necesidad de confirmar por correo.",
        buttons: {
            cancel:  { label: "Cancelar", className: "btnCancel" },
            confirm: { label: "Activar cuenta", className: "btn-success" }
        },
        closeButton: false,
        callback: function (ok) {
            if (!ok) return;
            $.ajax({
                url: "../../controller/usuarios/controller_usuarios.php",
                type: "POST",
                dataType: "JSON",
                data: { action: 13, id_usuario: id },
                success: function (r) {
                    if (r.success) {
                        toastr.success("Cuenta activada correctamente.");
                        listUser();
                    } else {
                        toastr.error("No se pudo activar la cuenta.");
                    }
                },
                error: function () {
                    toastr.error("Error al activar la cuenta.");
                }
            });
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
                toastr.warning("Mín. 8 caracteres, 1 mayúscula, 1 minúscula, 1 número.");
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

/* ===== MI CUENTA ===== */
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
                $("#mi-fecha").text(r.fecha_registro ? formatFechaMX(r.fecha_registro) : "—");
            }
        }
    });
}

function saveMyPassword(id_usuario) {
    var cur  = $("#currentPassword").val();
    var np   = $("#newPassword").val();
    var conf = $("#confirmPassword").val();

    if (np !== conf) { toastr.warning("Las contraseñas nuevas no coinciden."); return; }
    if (!validatePasswordRules(np)) {
        toastr.warning("Mín. 8 caracteres, 1 mayúscula, 1 minúscula, 1 número.");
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

/* ===== REGISTRAR ALUMNO (flujo de registro público) ===== */
function openRegistroAlumno() {
    $("#form-registro-alumno-admin")[0].reset();
    if (typeof grecaptcha !== 'undefined') grecaptcha.reset();
    $("#modalRegistroAlumnoAdmin").modal("show");
}

$("#form-registro-alumno-admin").on("submit", function (e) {
    e.preventDefault();

    var payload = {
        action: 3,
        nombre:        $("#admin-reg-nombre").val().trim(),
        apellidos:     "",
        matricula:     $("#admin-reg-matricula").val().trim(),
        grado_en_curso:$("#admin-reg-grado").val().trim(),
        programa:      $("#admin-reg-programa").val().trim(),
        ingreso:       $("#admin-reg-ingreso").val().trim(),
        correo:        $("#admin-reg-correo").val().trim().toLowerCase(),
        telefono:      $("#admin-reg-telefono").val().trim(),
        password:      $("#admin-reg-password").val(),
        captcha:       (typeof grecaptcha !== 'undefined') ? grecaptcha.getResponse() : ""
    };

    if (!payload.nombre || !payload.matricula || !payload.grado_en_curso ||
        !payload.programa || !payload.ingreso || !payload.correo || !payload.telefono || !payload.password) {
        toastr.warning("Completa todos los campos obligatorios.");
        return;
    }

    if (!payload.captcha) {
        toastr.warning("Confirma que no eres un robot.");
        return;
    }

    if (!validatePasswordRules(payload.password)) {
        toastr.warning("La contraseña debe tener mín. 8 caracteres, 1 mayúscula, 1 minúscula y 1 número.");
        return;
    }

    var $btn = $("#form-registro-alumno-admin button[type=submit]");
    $btn.prop("disabled", true).text("Registrando...");

    $.ajax({
        url: "../../controller/signin/controller_login.php",
        type: "POST",
        dataType: "JSON",
        data: payload,
        success: function (r) {
            if (r && r.success) {
                toastr.success(r.message || "Alumno registrado. Se envió correo de activación.");
                $("#modalRegistroAlumnoAdmin").modal("hide");
                listUser();
            } else {
                if (typeof grecaptcha !== 'undefined') grecaptcha.reset();
                toastr.error((r && r.message) ? r.message : "Error al registrar alumno.");
            }
        },
        error: function () {
            if (typeof grecaptcha !== 'undefined') grecaptcha.reset();
            toastr.error("No se pudo completar el registro.");
        },
        complete: function () {
            $btn.prop("disabled", false).html('<i class="fas fa-user-plus mr-1"></i>Registrar');
        }
    });
});

/* ===== FILTRO PROGRAMAS POR GRADO ===== */
// Modal "Nuevo / Editar Usuario"
$(document).on('change', '#formGrado', function () {
    var nivel = $(this).val();
    if (nivel) {
        loadProgramas("#sel-programa", nivel);
    } else {
        $("#sel-programa").html('<option value="">Primero seleccione el grado</option>');
    }
});

// Modal "Registrar Alumno" (flujo admin) — value = nombre_programa para compatibilidad con backend
$(document).on('change', '#admin-reg-grado', function () {
    var nivel = $(this).val();
    if (nivel) {
        loadProgramas("#admin-reg-programa", nivel, null, true);
    } else {
        $("#admin-reg-programa").html('<option value="">Primero seleccione el grado</option>');
    }
});

/* ===== HELPERS SELECTS ===== */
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

// useNameAsValue=true: el value del option será el nombre_programa (para el flujo registerAlumno)
// useNameAsValue=false (default): el value será id_programa
function loadProgramas(sel, nivel, selectedVal, useNameAsValue) {
    var postData = { action: 9 };
    if (nivel) postData.nivel = nivel;
    $.ajax({
        url: "../../controller/usuarios/controller_usuarios.php",
        type: "POST",
        dataType: "JSON",
        data: postData,
        success: function (r) {
            var opts = '<option value="">Seleccione...</option>';
            $.each(r, function (i, v) {
                var val = useNameAsValue ? v.nombre_programa : v.id_programa;
                opts += '<option value="' + val + '">' + v.nombre_programa + '</option>';
            });
            $(sel).html(opts);
            if (selectedVal) $(sel).val(selectedVal);
        }
    });
}