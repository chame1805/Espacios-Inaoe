# 📋 TAREAS PENDIENTES - Completar Implementación

Este documento lista las tareas que **debes completar manualmente** para finalizar la implementación de todos los cambios solicitados.

---

## ✅ CAMBIOS COMPLETADOS

- [x] Crear tabla de oficinas en la base de datos
- [x] Crear modelo, controlador y vista para gestión de oficinas
- [x] Modificar espacios para vincularlos a oficinas
- [x] Agregar campos de estudiantes (matrícula, programa, grado, fecha ingreso)
- [x] Permitir que alumnos soliciten espacios
- [x] Actualizar menú lateral (sidebar) con enlace a Oficinas
- [x] Crear documentación completa del sistema

---

## 🔴 TAREAS PENDIENTES (REQUERIDAS)

### 1. Aplicar Migración de Base de Datos
**Prioridad: ALTA - CRÍTICO**

```bash
# Conectar a PostgreSQL
psql -U postgres -d inaoe_db

# O desde servidor:
psql -U postgres -d nombre_de_tu_bd -f migration_oficinas.sql
```

**Qué hace esta migración:**
- Crea tabla `oficinas`
- Agrega campo `id_oficina` a tabla `espacios`
- Agrega campos de estudiante a tabla `usuarios` (nivel_academico, fecha_ingreso, semestre_actual, tutor_id)
- Crea registros de ejemplo de oficinas
- Vincula espacios existentes a oficinas

**Verificar que se aplicó correctamente:**
```sql
-- Verificar tabla oficinas
SELECT * FROM oficinas;

-- Verificar campos nuevos en usuarios
\d usuarios

-- Verificar campo id_oficina en espacios
\d espacios
```

---

### 2. Actualizar Vista de Usuarios - Formulario de Registro/Edición
**Prioridad: ALTA**

**Archivo a modificar:** `view/usuarios/registro_usuarios.php` y `view/usuarios/editar_usuario.php`

**Agregar estos campos al formulario:**

```html
<!-- Nivel Académico (solo para alumnos) -->
<div class="form-group" id="campo-nivel-academico" style="display:none;">
    <label>Nivel Académico</label>
    <select class="form-control" id="inp-nivel-academico" name="nivel_academico">
        <option value="">Seleccionar...</option>
        <option value="licenciatura">Licenciatura</option>
        <option value="maestria">Maestría</option>
        <option value="doctorado">Doctorado</option>
        <option value="especialidad">Especialidad</option>
    </select>
</div>

<!-- Fecha de Ingreso -->
<div class="form-group" id="campo-fecha-ingreso" style="display:none;">
    <label>Fecha de Ingreso</label>
    <input type="date" class="form-control" id="inp-fecha-ingreso" name="fecha_ingreso">
</div>

<!-- Semestre Actual -->
<div class="form-group" id="campo-semestre" style="display:none;">
    <label>Semestre/Periodo Actual</label>
    <input type="number" class="form-control" id="inp-semestre" name="semestre_actual" min="1" max="12" value="1">
</div>

<!-- Tutor Asignado -->
<div class="form-group" id="campo-tutor" style="display:none;">
    <label>Tutor Asignado</label>
    <select class="form-control" id="inp-tutor" name="tutor_id">
        <option value="">Sin asignar</option>
        <!-- Cargar dinámicamente usuarios con rol 'tutor' -->
    </select>
</div>
```

**JavaScript para mostrar campos solo cuando rol = alumno:**

```javascript
$('#inp-rol').on('change', function() {
    var rol = $(this).val();
    if (rol == '2') { // Asumiendo que 2 = alumno
        $('#campo-nivel-academico, #campo-fecha-ingreso, #campo-semestre, #campo-tutor').show();
    } else {
        $('#campo-nivel-academico, #campo-fecha-ingreso, #campo-semestre, #campo-tutor').hide();
    }
});
```

**Cargar tutores dinámicamente:**

```javascript
function cargarTutores() {
    $.ajax({
        url: "../../controller/usuarios/controller_usuarios.php",
        type: "POST",
        data: { action: 13 }, // Nuevo action para listar tutores
        dataType: "JSON",
        success: function(data) {
            var html = '<option value="">Sin asignar</option>';
            $.each(data, function(i, tutor) {
                html += '<option value="' + tutor.id_usuario + '">' + tutor.nombre_completo + '</option>';
            });
            $('#inp-tutor').html(html);
        }
    });
}
```

**Actualizar `script_usuarios.js` para enviar los nuevos campos:**

```javascript
function guardarUsuario() {
    var formData = {
        action: 10,
        nombre: $('#inp-nombre').val(),
        correo: $('#inp-correo').val(),
        matricula: $('#inp-matricula').val(),
        id_rol: $('#inp-rol').val(),
        id_programa: $('#inp-programa').val(),
        telefono: $('#inp-telefono').val(),
        generacion: $('#inp-generacion').val(),
        password: $('#inp-password').val(),
        // NUEVOS CAMPOS
        nivel_academico: $('#inp-nivel-academico').val() || null,
        fecha_ingreso: $('#inp-fecha-ingreso').val() || null,
        semestre_actual: $('#inp-semestre').val() || 1,
        tutor_id: $('#inp-tutor').val() || null
    };
    
    $.ajax({
        url: "../../controller/usuarios/controller_usuarios.php",
        type: "POST",
        data: formData,
        success: function(res) {
            // Manejar respuesta
        }
    });
}
```

---

### 3. Actualizar Vista de Espacios - Agregar Selector de Oficina
**Prioridad: ALTA**

**Archivo a modificar:** `view/espacios/espacios.php` y su script JavaScript

**Agregar campo al formulario de espacios:**

```html
<div class="form-group">
    <label>Oficina <span class="text-danger">*</span></label>
    <select class="form-control" id="inp-oficina" name="id_oficina" required>
        <option value="">Seleccionar oficina...</option>
    </select>
</div>
```

**JavaScript para cargar oficinas por edificio:**

```javascript
$('#inp-edificio').on('change', function() {
    var idEdificio = $(this).val();
    if (idEdificio) {
        $.ajax({
            url: "../../controller/espacios/controller_espacios.php",
            type: "POST",
            data: { action: 11, id_edificio: idEdificio },
            dataType: "JSON",
            success: function(data) {
                var html = '<option value="">Seleccionar oficina...</option>';
                $.each(data, function(i, ofi) {
                    html += '<option value="' + ofi.id_oficina + '">' + ofi.codigo_oficina + ' - ' + ofi.nombre_oficina + '</option>';
                });
                $('#inp-oficina').html(html);
            }
        });
    }
});
```

**Actualizar función para guardar espacio:**

```javascript
function guardarEspacio() {
    var formData = {
        action: 3,
        id_edificio: $('#inp-edificio').val(),
        id_oficina: $('#inp-oficina').val(), // NUEVO
        codigo_espacio: $('#inp-codigo').val(),
        nombre_espacio: $('#inp-nombre').val(),
        piso: $('#inp-piso').val(),
        capacidad: $('#inp-capacidad').val(),
        tipo_espacio: $('#inp-tipo').val(),
        estado_actual: $('#inp-estado').val(),
        tiene_proyector: $('#inp-proyector').is(':checked') ? 1 : 0,
        tiene_ac: $('#inp-ac').is(':checked') ? 1 : 0,
        tiene_internet: $('#inp-internet').is(':checked') ? 1 : 0,
        descripcion: $('#inp-descripcion').val()
    };
    // ... resto del código
}
```

---

### 4. Agregar Método para Listar Tutores (Opcional pero recomendado)
**Prioridad: MEDIA**

**Archivo:** `model/usuarios/model_usuarios.php`

Agregar al final de la clase:

```php
public function listTutores()
{
    $con = new DBconnection();
    $con->openDB();
    $res = $con->query(
        "SELECT id_usuario, nombre_completo, correo_institucional
         FROM usuarios
         WHERE id_rol = (SELECT id_rol FROM roles WHERE nombre = 'tutor')
           AND activo = true
         ORDER BY nombre_completo"
    );
    $data = [];
    while ($row = pg_fetch_assoc($res)) {
        $data[] = $row;
    }
    $con->closeDB();
    return $data;
}
```

**Controlador:** `controller/usuarios/controller_usuarios.php`

Agregar método:

```php
public function listTutores()
{
    $this->usuarios = new usuarios();
    echo json_encode($this->usuarios->listTutores());
}
```

Agregar case en el switch:

```php
case 13: $obj->listTutores(); break;
```

---

### 5. Definir Cambios de Equipamiento
**Prioridad: MEDIA - REQUIERE DEFINICIÓN**

**Tu nota original decía:**
> "Quitar lo de Equipamiento, poner una lista u botón (otro)"

**¿Qué necesitas definir?**
- ¿En qué vista está el equipamiento que quieres modificar?
- ¿Qué campos específicamente quieres eliminar?
- ¿Qué tipo de lista o botón quieres implementar?

**Posibles ubicaciones:**
- `view/espacios/espacios.php` - checkboxes de tiene_proyector, tiene_ac, tiene_internet
- Algún otro formulario de equipamiento

**Una vez definido, puedo ayudarte a implementarlo.**

---

## 🟡 TAREAS OPCIONALES (MEJORAS)

### 6. Agregar Dashboard con Estadísticas
```php
// Ya existe dashboardStats() en el modelo de espacios
// Solo necesitas diseñar la interfaz en home.php
```

### 7. Sistema de Notificaciones por Correo
- Configurar PHPMailer (ya existe en `services/PHPMailer/`)
- Notificar cuando se aprueba/rechaza una solicitud

### 8. Exportar Reportes
- El sistema tiene TCPDF instalado (`res/tcpdf/`)
- Crear vistas para generar PDFs de:
  - Listado de espacios
  - Asignaciones vigentes
  - Solicitudes por periodo

### 9. Validaciones Adicionales
- Validar que un espacio no se asigne dos veces en el mismo horario
- Validar fechas de inicio/fin de solicitudes
- Impedir eliminar oficinas con espacios activos

### 10. Auditoría
- Registrar cambios en tablas importantes
- Crear tabla `auditoria` con triggers

---

## 📝 CHECKLIST DE VERIFICACIÓN

Antes de considerar el sistema completo, verifica:

- [ ] Migración de BD aplicada y funcionando
- [ ] Puedes crear, editar y eliminar oficinas
- [ ] Los espacios se vinculan correctamente a oficinas
- [ ] Los formularios de usuarios muestran campos de estudiante
- [ ] Los alumnos pueden crear solicitudes de espacios
- [ ] El menú lateral muestra todas las opciones
- [ ] No hay errores en consola del navegador
- [ ] No hay errores en logs de PHP
- [ ] Los permisos están correctos (admin ve todo, alumno lo necesario)

---

## 🚨 ERRORES COMUNES

### "Tabla oficinas no existe"
➤ **Solución:** Aplica `migration_oficinas.sql`

### "Column id_oficina does not exist"
➤ **Solución:** La migración no se aplicó correctamente, revisa los logs

### "Cannot insert into espacios"
➤ **Solución:** Asegúrate de enviar `id_oficina` en el formulario

### Campos de estudiante no se guardan
➤ **Solución:** Verifica que el JavaScript esté enviando los campos al controlador

---

## 💡 CONSEJOS

1. **Haz backup de la BD** antes de aplicar la migración
2. **Prueba en desarrollo** antes de aplicar en producción
3. **Revisa los logs** si algo no funciona
4. **Usa las funciones de consola** del navegador para debug de JavaScript
5. **Consulta CAMBIOS_REALIZADOS.md** para detalles técnicos

---

## 📞 ¿Necesitas más ayuda?

Si tienes dudas sobre:
- **Dónde ubicar código:** Revisa la estructura en README.md
- **Cómo funciona algo:** Revisa los archivos de modelo
- **Un error específico:** Proporciona el mensaje de error completo

---

**¡Éxito con la implementación!** 🚀
