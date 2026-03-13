# Documentación de Cambios - Sistema INAOE

## Fecha: 12 de marzo de 2026

## Resumen de Cambios Implementados

Este documento describe todos los cambios realizados al sistema de gestión de establecimientos del INAOE.

---

## 1. Sistema de Oficinas

### 1.1 Base de Datos
- **Archivo**: `migration_oficinas.sql`
- Se creó la tabla `oficinas` con los siguientes campos:
  - `id_oficina`: ID único
  - `id_edificio`: Referencia al edificio
  - `codigo_oficina`: Código único de la oficina
  - `nombre_oficina`: Nombre descriptivo
  - `piso`: Número de piso
  - `descripcion`: Descripción opcional
  - `responsable`: Persona responsable
  - `telefono_oficina`: Teléfono de contacto
  - `activo`: Estado activo/inactivo
  - Timestamps automáticos

### 1.2 Modelo
- **Archivo**: `model/oficinas/model_oficinas.php`
- Métodos implementados:
  - `listOficinas()`: Listar todas las oficinas activas
  - `getOficina($id)`: Obtener una oficina específica
  - `saveOficina(...)`: Crear nueva oficina
  - `updateOficina(...)`: Actualizar oficina existente
  - `deleteOficina($id)`: Desactivar oficina (soft delete)
  - `listOficinasPorEdificio($id_edificio)`: Filtrar por edificio
  - `listOficinasConEspacios()`: Listar con espacios asociados
  - `getEspaciosDeOficina($id_oficina)`: Espacios de una oficina

### 1.3 Controlador
- **Archivo**: `controller/oficinas/controller_oficinas.php`
- Actions disponibles:
  - Action 1: Listar oficinas
  - Action 2: Obtener oficina
  - Action 3: Guardar oficina
  - Action 4: Actualizar oficina
  - Action 5: Eliminar oficina
  - Action 6: Listar por edificio
  - Action 7: Listar con espacios
  - Action 8: Obtener espacios de oficina

### 1.4 Vista
- **Archivo**: `view/oficinas/oficinas.php`
- **Script**: `controller/oficinas/script_oficinas.js`
- Funcionalidades:
  - Listado de oficinas agrupadas por edificio
  - Filtros de búsqueda por nombre/código
  - Filtro por edificio
  - Modal para crear/editar oficinas
  - Vista de espacios asociados a cada oficina
  - Interfaz responsiva con Bootstrap

---

## 2. Modificación de Espacios

### 2.1 Base de Datos
- Se agregó el campo `id_oficina` a la tabla `espacios`
- Los espacios ahora están vinculados a oficinas en lugar de solo a edificios
- Se mantiene `id_edificio` para compatibilidad

### 2.2 Modelo
- **Archivo**: `model/espacios/model_espacios.php`
- Métodos actualizados:
  - `listEspacios()`: Ahora incluye información de oficinas
  - `getEspacio($id)`: Retorna datos de oficina asociada
  - `saveEspacio(...)`: Acepta `id_oficina` como parámetro
  - `updateEspacio(...)`: Acepta `id_oficina` como parámetro
- Métodos nuevos:
  - `listOficinas()`: Obtener lista de oficinas
  - `listOficinasPorEdificio($id_edificio)`: Oficinas de un edificio

### 2.3 Controlador
- **Archivo**: `controller/espacios/controller_espacios.php`
- Actions nuevas:
  - Action 10: Listar oficinas
  - Action 11: Listar oficinas por edificio
- Actions actualizadas para incluir `id_oficina`

---

## 3. Ampliación de Datos de Estudiantes

### 3.1 Base de Datos
- Se agregaron campos a la tabla `usuarios`:
  - `nivel_academico`: ENUM (licenciatura, maestría, doctorado, especialidad)
  - `fecha_ingreso`: Fecha de ingreso al programa
  - `semestre_actual`: Semestre o periodo actual
  - `tutor_id`: Referencia al tutor asignado (otro usuario)

### 3.2 Modelo
- **Archivo**: `model/usuarios/model_usuarios.php`
- Métodos actualizados:
  - `listUser()`: Incluye nuevos campos en el SELECT
  - `saveUser(...)`: Acepta 4 parámetros adicionales:
    - `$nivel_academico`
    - `$fecha_ingreso`
    - `$semestre_actual`
    - `$tutor_id`
  - `updateUser(...)`: Acepta los mismos 4 parámetros adicionales

### 3.3 Controlador
- **Archivo**: `controller/usuarios/controller_usuarios.php`
- Métodos actualizados:
  - `saveUser()`: Envía los nuevos campos al modelo
  - `updateUser()`: Envía los nuevos campos al modelo

---

## 4. Sistema de Solicitudes

### 4.1 Permisos
- El sistema de solicitudes ya permitía que cualquier usuario autenticado creara solicitudes
- Los alumnos ahora pueden solicitar espacios sin restricciones
- El campo `id_usuario` en la tabla `solicitudes_espacios` almacena quién realizó la solicitud
- Solo los administradores pueden aprobar/rechazar solicitudes

### 4.2 Funcionalidad Existente
- **Archivo**: `model/solicitudes/model_solicitudes.php`
- `saveSolicitud(...)`: Permite crear solicitudes de:
  - Nueva asignación
  - Renovación
  - Cancelación
  - Cambio de espacio

---

## 5. Archivos Creados

```
migration_oficinas.sql                               # Migración de BD
model/oficinas/model_oficinas.php                   # Modelo de oficinas
controller/oficinas/controller_oficinas.php         # Controlador de oficinas
controller/oficinas/script_oficinas.js              # Script JavaScript
view/oficinas/oficinas.php                          # Vista de gestión
```

---

## 6. Archivos Modificados

```
model/espacios/model_espacios.php                   # Soporte para oficinas
controller/espacios/controller_espacios.php         # Actions de oficinas
model/usuarios/model_usuarios.php                   # Campos de estudiante
controller/usuarios/controller_usuarios.php         # Parámetros adicionales
```

---

## 7. Pasos para Aplicar los Cambios

### 7.1 Migración de Base de Datos
```bash
# Conectar a PostgreSQL y ejecutar:
psql -U usuario -d nombre_bd -f migration_oficinas.sql
```

### 7.2 Verificar Permisos
- Asegurarse de que el menú lateral (sidebar) incluya enlaces a:
  - Gestión de Oficinas: `/view/oficinas/oficinas.php`
  - Los alumnos deben ver la opción de solicitar espacios

### 7.3 Actualizar Vistas de Usuarios
- Si existe un formulario de registro/edición de usuarios, agregar campos:
  - Nivel Académico (select)
  - Fecha de Ingreso (date input)
  - Semestre Actual (number input)
  - Tutor (select de usuarios con rol 'tutor')

### 7.4 Actualizar Vista de Espacios
- Agregar campo de selección de oficina en el formulario de espacios
- El campo debe cargar dinámicamente según el edificio seleccionado

---

## 8. Nomenclatura Actualizada

- ✅ "Código" → "Oficina" en contextos apropiados
- ✅ Los espacios ahora están organizados por oficinas
- ✅ Jerarquía: Edificio → Oficina → Espacio

---

## 9. Equipamiento (Pendiente)

**Nota**: La revisión solicitada menciona "Quitar lo de Equipamiento, poner una lista u botón (otro)". 
Este cambio requiere más información sobre:
- ¿Qué campos específicos de equipamiento eliminar?
- ¿En qué vista están ubicados?
- ¿Qué alternativa implementar?

---

## 10. Próximos Pasos Sugeridos

1. **Actualizar el menú lateral** para incluir el enlace a Oficinas
2. **Modificar las vistas de formularios** de usuarios para incluir los campos de estudiante
3. **Actualizar la vista de espacios** para incluir selector de oficinas
4. **Definir la modificación de equipamiento** según las necesidades específicas
5. **Agregar validaciones** en JavaScript para los nuevos campos
6. **Actualizar documentación** de usuario final

---

## 11. Notas Técnicas

- Todos los cambios son **compatibles con la estructura existente**
- Se utilizó **soft delete** (activo=false) en lugar de eliminar registros
- Los campos nuevos son **opcionales** para mantener compatibilidad
- Se agregaron **índices** en las columnas de búsqueda frecuente
- Se implementaron **triggers** para actualización automática de timestamps

---

## 12. Seguridad

- ✅ Uso de consultas preparadas (queryParams) en todas las operaciones
- ✅ Validación de tipos con `intval()`
- ✅ Trim de strings para evitar espacios innecesarios
- ✅ Verificación de permisos en las vistas PHP (sesión y rol)

---

## 13. Contacto y Soporte

Para dudas sobre la implementación o modificaciones adicionales, revisar:
- Archivos de modelo para lógica de negocio
- Archivos de controlador para flujo de datos
- Archivos de vista para interfaz de usuario
- `database.sql` para estructura completa de BD

---

**Fin de la documentación**
