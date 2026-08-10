# Casos de uso y diagrama de flujo — Sistema de Administración de Espacios (INAOE)

Este documento complementa `DIAGRAMAS_SECUENCIA.md` (detalle técnico paso a paso) y `MANUAL_USUARIO.md` (explicación en español llano). Aquí se presenta la vista de **análisis**: quién usa el sistema, qué puede hacer cada quién, y el recorrido general que sigue cualquier usuario.

## Actores

| Actor | Descripción |
|---|---|
| **Alumno** | Usuario que solicita y ocupa espacios de trabajo (cubículos, laboratorios, etc.). Puede gestionar su propio perfil y sus propias solicitudes/asignaciones. |
| **Administrador** | Usuario con permisos de gestión total: catálogos (edificios/oficinas/espacios), usuarios, solicitudes, asignaciones directas, y reporte/periodos académicos. |
| **Sistema (automático)** | No es una persona: son procesos que corren solos, sin que nadie dé clic — el aviso de vencimiento de periodo que se revisa en cada carga de página, y el cron `scripts/procesar_vencimientos.php` que libera espacios vencidos. |

---

## Diagrama de flujo general del sistema

Este diagrama muestra el recorrido típico de cualquier usuario desde que entra al sistema hasta que sale, y dónde se bifurca el camino según su rol.

```mermaid
flowchart TD
    Start([Alguien entra al sistema]) --> HasAccount{"¿Ya tiene cuenta activa?"}

    HasAccount -- No --> Register[Llena el formulario de registro público]
    Register --> ValidRegister{"¿Datos válidos y correo/matrícula libres?"}
    ValidRegister -- No --> Register
    ValidRegister -- Sí --> PendingActivation[Cuenta creada, pendiente de activar]
    PendingActivation --> EmailLink[Recibe correo con enlace de activación]
    EmailLink --> ActivateClick{"¿Da clic antes de 24h?"}
    ActivateClick -- No --> Expired[Enlace expirado, debe pedir uno de nuevo]
    ActivateClick -- Sí --> ActiveAccount[Cuenta activada]
    ActiveAccount --> Login

    HasAccount -- Sí --> Login[Inicia sesión: correo + contraseña]
    Login --> LoginOk{"¿Credenciales correctas y cuenta activa?"}
    LoginOk -- No --> Blocked{"¿5 intentos fallidos en 15 min?"}
    Blocked -- Sí --> Wait[Bloqueado temporalmente 15 min]
    Blocked -- No --> Login
    LoginOk -- Olvidó contraseña --> Reset[Pide enlace de recuperación]
    Reset --> ResetClick[Abre el enlace, pone contraseña nueva]
    ResetClick --> Login

    LoginOk -- Sí --> RoleCheck{"¿Cuál es su rol?"}

    RoleCheck -- Alumno --> AlumnoHome[Panel del Alumno]
    AlumnoHome --> A1[Ver espacios disponibles]
    AlumnoHome --> A2[Solicitar espacio nuevo / renovación / cancelación]
    AlumnoHome --> A3[Ver sus propias solicitudes y asignaciones]
    AlumnoHome --> A4[Retirar una solicitud propia pendiente]
    AlumnoHome --> A5[Editar su perfil / contraseña]
    A2 --> WaitApproval[Solicitud queda 'pendiente' esperando al administrador]

    RoleCheck -- Administrador --> AdminHome[Panel del Administrador]
    AdminHome --> B1[Gestionar edificios / oficinas / espacios]
    AdminHome --> B2[Revisar solicitudes pendientes: aprobar o rechazar]
    AdminHome --> B3[Gestionar usuarios: crear, editar, eliminar, activar]
    AdminHome --> B4[Crear asignaciones directas sin pasar por solicitud]
    AdminHome --> B5[Reporte de alumnos: estatus y periodos académicos]
    B2 --> NotifyAlumno[Alumno recibe correo con el resultado]

    AlumnoHome --> Logout([Cierra sesión])
    AdminHome --> Logout

    Cron([Proceso automático diario]) --> CheckVencidas["¿Hay asignaciones con fecha_fin vencida?"]
    CheckVencidas -- Sí --> Liberar[Libera el espacio y marca la asignación como vencida]
    CheckVencidas --> CheckAvisos["¿El periodo activo termina hoy o mañana?"]
    CheckAvisos -- Sí --> AvisoCorreo[Envía correo de aviso a los alumnos con espacio asignado]
```

---

## Catálogo de casos de uso

Formato: **Actor** · **Precondición** · **Flujo principal** · **Flujos alternativos** · **Postcondición**.

### Bloque: Acceso al sistema

#### CU-01 · Iniciar sesión
- **Actor:** Alumno, Administrador
- **Precondición:** Tiene una cuenta ya activada.
- **Flujo principal:** Escribe correo y contraseña → el sistema los valida → entra al panel según su rol.
- **Flujos alternativos:** Correo no existe · contraseña incorrecta · cuenta bloqueada por intentos fallidos · cuenta aún no activada.
- **Postcondición:** Sesión iniciada; el sistema recuerda quién es durante el resto de la visita.

#### CU-02 · Cerrar sesión
- **Actor:** Alumno, Administrador
- **Precondición:** Tiene una sesión activa.
- **Flujo principal:** Da clic en "Cerrar sesión" → confirma → el sistema borra la sesión → regresa al login.
- **Postcondición:** Sesión terminada; debe volver a iniciar sesión para usar el sistema.

#### CU-03 · Registrarse como alumno nuevo
- **Actor:** Alumno (público, sin cuenta previa)
- **Precondición:** No tiene cuenta con ese correo ni esa matrícula.
- **Flujo principal:** Llena el formulario de registro → el sistema valida cada dato → crea la cuenta inactiva → envía correo de activación.
- **Flujos alternativos:** Campo vacío o formato inválido · contraseña débil · programa no corresponde al grado · correo/matrícula ya registrados.
- **Postcondición:** Cuenta creada en estado "pendiente de activar".

#### CU-04 · Activar cuenta por correo
- **Actor:** Alumno
- **Precondición:** Se registró y tiene el enlace de activación.
- **Flujo principal:** Da clic en el enlace → el sistema valida el token → marca la cuenta como activa.
- **Flujos alternativos:** Enlace inválido · enlace expirado (>24h) · cuenta ya estaba activa.
- **Postcondición:** Cuenta activa, ya puede iniciar sesión.

#### CU-05 · Recuperar contraseña olvidada
- **Actor:** Alumno, Administrador
- **Precondición:** Tiene una cuenta registrada.
- **Flujo principal:** Pide el enlace con su correo → el sistema lo envía si el correo existe → abre el enlace → escribe contraseña nueva → el sistema la actualiza.
- **Flujos alternativos:** Correo no existe (el sistema responde igual, sin revelarlo) · enlace expirado (>60 min) · contraseña nueva no cumple la política.
- **Postcondición:** Contraseña actualizada; el enlace usado deja de servir.

### Bloque: Gestión de usuarios

#### CU-06 · Crear usuario
- **Actor:** Administrador
- **Precondición:** Sesión con rol administrador.
- **Flujo principal:** Llena el formulario de usuario nuevo → el sistema valida datos y duplicados → crea la cuenta ya activa.
- **Flujos alternativos:** Correo o matrícula ya en uso.
- **Postcondición:** Usuario nuevo, activo de inmediato (sin correo de activación).

#### CU-07 · Editar usuario
- **Actor:** Administrador
- **Flujo principal:** Abre el formulario precargado → modifica datos → guarda → el sistema actualiza.
- **Flujos alternativos:** Nuevo correo/matrícula choca con otra cuenta.
- **Postcondición:** Datos del usuario actualizados.

#### CU-08 · Eliminar usuario
- **Actor:** Administrador
- **Flujo principal:** Confirma la eliminación → el sistema libera sus espacios, desliga referencias donde aparecía como revisor/aprobador, borra sus solicitudes/asignaciones propias, y borra al usuario.
- **Postcondición:** Usuario y sus datos propios eliminados por completo (único caso de borrado real del sistema).

#### CU-09 · Activar cuenta manualmente
- **Actor:** Administrador
- **Precondición:** El usuario existe pero está inactivo.
- **Flujo principal:** Da clic en "Activar cuenta" → el sistema la marca activa sin pasar por correo.
- **Postcondición:** El usuario ya puede iniciar sesión.

#### CU-10 · Editar mis datos (perfil propio)
- **Actor:** Alumno, Administrador
- **Flujo principal:** Edita sus propios datos → si cambia el correo, queda pendiente de confirmación por correo nuevo.
- **Postcondición:** Datos actualizados; si cambió el correo, el cambio real se aplica hasta confirmarlo (CU-11).

#### CU-11 · Confirmar cambio de correo
- **Actor:** Alumno, Administrador
- **Precondición:** Solicitó un cambio de correo (CU-10).
- **Flujo principal:** Da clic en el enlace enviado al correo nuevo → el sistema aplica el cambio.
- **Flujos alternativos:** Enlace inválido o expirado.
- **Postcondición:** Correo institucional actualizado.

#### CU-12 · Cambiar mi contraseña
- **Actor:** Alumno, Administrador
- **Flujo principal:** Escribe su contraseña actual + la nueva → el sistema verifica la actual antes de aceptar la nueva.
- **Flujos alternativos:** Contraseña actual incorrecta.
- **Postcondición:** Contraseña actualizada.

### Bloque: Catálogos físicos (edificios, oficinas, espacios)

#### CU-13 · Crear edificio
- **Actor:** Administrador
- **Flujo principal:** Llena el formulario → si el nombre ya existía desactivado, se reactiva; si no, se crea nuevo.
- **Flujos alternativos:** Ya existe un edificio activo con ese nombre.
- **Postcondición:** Edificio disponible en el catálogo.

#### CU-14 · Editar edificio
- **Actor:** Administrador
- **Flujo principal:** Modifica datos y guarda.
- **Postcondición:** Datos del edificio actualizados.

#### CU-15 · Eliminar (desactivar) edificio
- **Actor:** Administrador
- **Flujo principal:** Confirma → el sistema desactiva el edificio y, en cadena, todas sus oficinas y espacios.
- **Postcondición:** Edificio y su contenido dejan de aparecer en las listas (sin borrarse).

#### CU-16 · Crear oficina
- **Actor:** Administrador
- **Flujo principal:** Llena el formulario → si el código ya existía (aunque desactivado), se actualiza y reactiva esa misma oficina.
- **Postcondición:** Oficina disponible en el catálogo.

#### CU-17 · Editar oficina
- **Actor:** Administrador
- **Flujo principal:** Modifica datos (incluida capacidad máxima) y guarda.
- **Postcondición:** Datos de la oficina actualizados.

#### CU-18 · Eliminar (desactivar) oficina
- **Actor:** Administrador
- **Flujo principal:** Confirma → el sistema desactiva la oficina y sus espacios en cadena (sin cancelar asignaciones/solicitudes vigentes).
- **Postcondición:** Oficina y sus espacios dejan de aparecer en las listas.

#### CU-19 · Crear espacio
- **Actor:** Administrador (rol no exigido explícitamente, pero requiere sesión)
- **Precondición:** La oficina destino no ha alcanzado su capacidad máxima.
- **Flujo principal:** Llena el formulario → el sistema valida capacidad de la oficina y nombre no duplicado → crea el espacio.
- **Flujos alternativos:** Oficina llena · nombre duplicado en la misma oficina.
- **Postcondición:** Espacio disponible para ser solicitado.

#### CU-20 · Editar espacio
- **Actor:** Administrador
- **Flujo principal:** Modifica datos (puede reubicarlo de oficina/edificio) y guarda.
- **Postcondición:** Datos del espacio actualizados.

#### CU-21 · Eliminar (desactivar) espacio
- **Actor:** Administrador
- **Flujo principal:** Confirma → el sistema cancela asignaciones aprobadas y solicitudes pendientes de ese espacio, y lo desactiva.
- **Postcondición:** Espacio desactivado; sus trámites en curso quedan formalmente cancelados.

### Bloque: Solicitudes

#### CU-22 · Solicitar un espacio (nuevo, renovación o cancelación)
- **Actor:** Alumno
- **Precondición:** Su límite académico de periodos no ha vencido; el periodo elegido está habilitado por el administrador.
- **Flujo principal:** Llena el formulario según el tipo de trámite → el sistema valida duplicados y vigencia → crea la solicitud en estado "pendiente" → envía correo de confirmación.
- **Flujos alternativos:** Límite académico vencido · ya tiene espacio activo · ya existe una solicitud pendiente del mismo tipo · periodo no habilitado.
- **Postcondición:** Solicitud pendiente, visible para el administrador.

#### CU-23 · Aprobar una solicitud
- **Actor:** Administrador
- **Precondición:** Existe una solicitud pendiente o en revisión.
- **Flujo principal:** Da clic en "Aprobar" → el sistema ejecuta el efecto según el tipo (crea asignación nueva, extiende una existente, o ejecuta la cancelación pedida) → notifica al alumno por correo.
- **Postcondición:** El trámite queda resuelto y reflejado en las asignaciones reales.

#### CU-24 · Rechazar una solicitud pendiente
- **Actor:** Administrador
- **Flujo principal:** Da clic en "Cancelar/Rechazar" → el sistema marca la solicitud como cancelada → notifica al alumno.
- **Postcondición:** Solicitud rechazada; no se crea ni modifica ninguna asignación (nunca llegó a existir una).

#### CU-25 · Cancelar una solicitud ya aprobada
- **Actor:** Administrador
- **Precondición:** La solicitud ya estaba aprobada (existe una asignación real detrás).
- **Flujo principal:** Da clic en "Cancelar aprobación" → el sistema revierte la asignación real y libera el espacio.
- **Postcondición:** Espacio disponible de nuevo; asignación cancelada.

#### CU-26 · Retirar mi propia solicitud pendiente
- **Actor:** Alumno
- **Precondición:** La solicitud es suya y sigue pendiente.
- **Flujo principal:** Da clic en "Retirar" → el sistema verifica que le pertenece y sigue pendiente → la cancela.
- **Flujos alternativos:** La solicitud no es suya o ya no está pendiente → rechazado.
- **Postcondición:** Solicitud retirada.

### Bloque: Asignaciones directas

#### CU-27 · Crear asignación directa (sin pasar por una solicitud)
- **Actor:** Administrador
- **Precondición:** El alumno no tiene ya un espacio activo; el periodo es válido.
- **Flujo principal:** Llena el formulario (alumno, espacio, periodo, horario) → el sistema calcula la fecha límite según nivel académico → crea la asignación ya aprobada → notifica al alumno.
- **Postcondición:** Asignación activa, registrada igual que si hubiera pasado por el flujo normal de solicitud.

#### CU-28 · Cancelar una asignación desde el módulo de Asignaciones
- **Actor:** Administrador
- **Flujo principal:** Da clic en "Cancelar" → el sistema libera el espacio y sincroniza la solicitud relacionada.
- **Postcondición:** Espacio disponible de nuevo.

### Bloque: Reporte de alumnos y periodos académicos

#### CU-29 · Cambiar el estatus de un alumno
- **Actor:** Administrador
- **Flujo principal:** Elige un nuevo estatus del menú (Activo, Baja, Graduado, etc.) → el sistema valida que sea uno de los permitidos → lo guarda.
- **Postcondición:** Estatus del alumno actualizado.

#### CU-30 · Activar/desactivar un periodo académico
- **Actor:** Administrador
- **Flujo principal:** Activa el switch de un periodo → el sistema lo habilita para recibir solicitudes y desactiva automáticamente el otro periodo si estaba activo.
- **Postcondición:** Solo un periodo queda habilitado a la vez; los alumnos ya pueden elegirlo al solicitar un espacio.

### Bloque: Procesos automáticos (sin actor humano)

#### CU-31 · Liberar espacios vencidos
- **Actor:** Sistema (automático — cron `scripts/procesar_vencimientos.php` + respaldo en cada carga de página)
- **Flujo principal:** Revisa asignaciones cuya fecha de fin ya pasó → las marca como vencidas → libera el espacio.
- **Postcondición:** Espacios vencidos vuelven a estar disponibles sin intervención humana.

#### CU-32 · Avisar por correo el fin de un periodo
- **Actor:** Sistema (automático)
- **Flujo principal:** Revisa si el periodo activo termina hoy o mañana → si es así, envía un correo a cada alumno con espacio asignado, invitándolo a renovar.
- **Postcondición:** Alumnos notificados antes de perder su espacio por falta de renovación.
