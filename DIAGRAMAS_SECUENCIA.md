# Diagramas de secuencia — Sistema de Administración de Espacios (INAOE)

Este documento explica, paso a paso, cómo se mueve una petición dentro del sistema: desde que el usuario hace clic en el navegador hasta que la base de datos responde y la pantalla se actualiza. Está pensado para alguien que **nunca ha visto este proyecto**.

## Cómo leer este documento

Cada diagrama es un **diagrama de secuencia**: se lee de arriba hacia abajo, y cada flecha es un mensaje de un participante a otro. `->>` es una llamada normal, `-->>` es una respuesta/retorno.

Todos los diagramas usan los mismos nombres de participante, para que aprendas a reconocerlos una sola vez:

| Participante | Qué es |
|---|---|
| **Usuario** | La persona frente al navegador |
| **Navegador** | Chrome/Firefox/etc. — hace las peticiones HTTP |
| **Vista** (`view/xxx/xxx.php`) | Archivo PHP que genera el HTML de una página |
| **Script JS** (`controller/xxx/script_xxx.js`) | El JavaScript de esa página — hace las llamadas `$.ajax` |
| **Controlador** (`controller/xxx/controller_xxx.php`) | Recibe la petición AJAX, valida sesión/rol, llama al modelo, responde JSON |
| **Auth** (`services/Auth.php`) | Verifica sesión y rol. Usado por Vistas (redirige) y Controladores (responde JSON de error) |
| **Modelo** (`model/xxx/model_xxx.php`) | Contiene las consultas SQL. Extiende `model/Model.php` |
| **BD** | PostgreSQL |

Todo el sistema es **PHP plano sin framework** (no hay router): cada `.php` dentro de `controller/` es una URL real a la que el navegador le pega directo.

---

## 1. Patrón general — Cargar una página protegida

Esto pasa **cada vez que el usuario entra a cualquiera de las 14 vistas** (`home.php`, `espacios.php`, `usuarios.php`, etc.). Es el primer filtro de seguridad: si no cumples, ni siquiera ves el HTML.

```mermaid
sequenceDiagram
    actor Usuario
    participant Nav as Navegador
    participant Vista as view/xxx/xxx.php
    participant Auth as services/Auth.php

    Usuario->>Nav: Escribe la URL o hace clic en el sidebar
    Nav->>Vista: GET view/xxx/xxx.php
    Vista->>Auth: Auth::bootstrap()
    Note right of Auth: Arranca la sesión PHP<br/>(session_start) si no estaba activa
    Vista->>Auth: Auth::requireLogin('../../index.php')
    alt No hay sesión ($_SESSION['username'] vacío)
        Auth-->>Nav: header Location: index.php + exit()
        Nav-->>Usuario: Redirigido al login
    else Hay sesión activa
        opt La página es solo para admin (edificios, oficinas, usuarios, reporte_alumnos)
            Vista->>Auth: Auth::requireRole('admin', '../home/home.php')
            alt El rol de la sesión no es 'admin'
                Auth-->>Nav: header Location: home.php + exit()
                Nav-->>Usuario: Redirigido al Dashboard
            end
        end
        Vista->>Vista: include sidebar.php (menú, badge de pendientes)
        Vista-->>Nav: HTML completo + <script src="script_xxx.js">
        Nav-->>Usuario: Página visible
    end
```

**Puntos clave para un junior:**
- `Auth::bootstrap()` y `Auth::requireLogin()` van **siempre juntos**, al principio del archivo, antes de imprimir cualquier HTML.
- Si la página es admin-only, se agrega una línea más: `Auth::requireRole('admin', ...)`.
- En este punto la página **todavía no tiene datos reales** (tablas, stats) — esos llegan después, por AJAX (ver el patrón 2).

---

## 2. Patrón general — Ejecutar una acción vía AJAX (el más importante)

Esto es lo que pasa **cada vez que la página ya cargada necesita datos o guarda algo**: listar espacios, guardar un usuario, aprobar una solicitud, etc. Es el patrón que se repite decenas de veces en todo el sistema.

```mermaid
sequenceDiagram
    actor Usuario
    participant JS as script_xxx.js
    participant Ctrl as controller_xxx.php
    participant Auth as services/Auth.php
    participant Modelo as model_xxx.php
    participant BD as PostgreSQL

    Usuario->>JS: Interactúa (clic, submit, o carga automática de la página)
    JS->>Ctrl: $.ajax POST/GET { action: N, ...datos }

    Ctrl->>Auth: Auth::bootstrap() + Auth::requireLoginJson()
    alt No hay sesión
        Auth-->>JS: HTTP 401 { success:false, message:'No autenticado' }
        JS-->>Usuario: Queda sin datos (o error visible, según la vista)
    else Hay sesión
        opt La acción es solo para admin (ej. guardar edificio, borrar usuario)
            Ctrl->>Auth: Auth::requireRoleJson('admin')
            alt El rol no es admin
                Auth-->>JS: HTTP 403 { success:false, message:'No autorizado' }
            end
        end

        Ctrl->>Ctrl: switch (intval($_POST['action'])) { case N: ... }
        Ctrl->>Modelo: new xxx(); $modelo->metodo($parametros)
        Modelo->>BD: query() / queryParams() — SQL con parámetros
        BD-->>Modelo: filas resultado (pg_fetch_assoc)
        Modelo-->>Ctrl: array PHP, ej. ['success'=>true] o lista de filas
        Ctrl-->>JS: echo json_encode($resultado)
        JS->>Usuario: Actualiza el DOM (llena tabla, muestra toastr, refresca stats)
    end
```

**Puntos clave para un junior:**
- No hay router de verdad: `action` es un número plano en `$_POST`/`$_GET`, y cada `controller_xxx.php` tiene su propio `switch` al final del archivo que decide qué método llamar.
- **Todo controlador (menos `controller_login.php`) empieza igual**: `Auth::bootstrap()` + `Auth::requireLoginJson()`, y si la acción es de administración, además `Auth::requireRoleJson('admin')`.
- El Modelo **nunca** decide si el usuario tiene permiso — eso ya se resolvió antes, en el Controlador. El Modelo solo sabe hablar con la BD.
- La respuesta siempre es JSON, nunca HTML (por eso los controladores no deben usar `Auth::requireLogin()` normal — ese redirige, y un redirect no es JSON válido).

---

## 3. Login

```mermaid
sequenceDiagram
    actor Usuario
    participant Nav as Navegador
    participant Index as index.php
    participant JS as script_login.js
    participant Ctrl as controller_login.php
    participant Modelo as model_login.php
    participant BD as PostgreSQL

    Usuario->>Nav: Abre la URL raíz del sitio
    Nav->>Index: GET /index.php
    Index->>Index: Auth::bootstrap()
    alt Ya hay sesión activa
        Index-->>Nav: header Location: view/home/home.php
    else Sin sesión
        Index-->>Nav: HTML del formulario de login
        Usuario->>JS: Escribe correo + contraseña, clic "Entrar"
        JS->>Ctrl: POST action=1 { username, password }
        Ctrl->>Modelo: loginUser($usuario, $password)
        Modelo->>BD: SELECT ... FROM usuarios WHERE correo_institucional = $1
        BD-->>Modelo: fila con el hash de la contraseña
        Modelo->>Modelo: password_verify($password, $hash)
        alt Credenciales correctas
            Modelo->>Modelo: $_SESSION['id_usuario'] = ...<br/>$_SESSION['username'] = ...<br/>$_SESSION['name'] = ...<br/>$_SESSION['rol'] = ...<br/>$_SESSION['id_rol'] = ...
            Modelo-->>Ctrl: JSON { success:true }
        else Credenciales incorrectas
            Modelo-->>Ctrl: JSON { success:false, message:'...' }
        end
        Ctrl-->>JS: echo del JSON
        alt success:true
            JS->>Nav: location.href = 'view/home/home.php'
        else success:false
            JS-->>Usuario: Muestra el error (toastr/bootbox)
        end
    end
```

**Puntos clave:**
- `$_SESSION` se llena **una sola vez**, aquí, al validar la contraseña. Todo el resto del sistema (`Auth::requireLogin`, `Auth::requireRole`, cada controlador) solo **lee** esas 5 claves de sesión — nunca las vuelve a calcular.
- `controller_login.php` es el **único** controlador que no exige `Auth::requireLoginJson()` — tiene que estar abierto, porque es el punto de entrada antes de tener sesión.
- Este mismo archivo también maneja registro de alumnos (`action=3`), recuperación de contraseña (`action=5`, `action=6`) y activación de cuenta por correo (`action=4` vía GET) — todas son acciones "pre-login", igual de abiertas.

---

## 4. Logout

```mermaid
sequenceDiagram
    actor Usuario
    participant Sidebar as sidebar.php (#btnLogout)
    participant JS as script_xxx.js (de la página actual)
    participant Ctrl as controller_login.php

    Usuario->>Sidebar: Clic en "Cerrar sesión"
    Sidebar->>JS: dispara el evento click de #btnLogout
    JS-->>Usuario: bootbox.confirm('¿Desea cerrar sesión?')
    Usuario->>JS: Confirma
    JS->>Ctrl: POST action=2
    Ctrl->>Ctrl: $_SESSION = []; session_destroy()
    Ctrl-->>JS: (respuesta vacía)
    JS->>Usuario: location.href = 'index.php'
```

**Nota para el junior:** el botón `#btnLogout` vive una sola vez en `sidebar.php` (incluido en las 14 vistas), pero **cada `script_xxx.js` tiene su propia copia** del código que le engancha el evento `click`. Es una duplicación conocida — funciona, pero si algún día cambia el flujo de logout, hay que tocarlo en varios archivos.

---

## 5. Módulo: Home / Dashboard

Este módulo cambia lo que muestra según el rol de la sesión (`window.ROL_USUARIO`, inyectado por PHP antes de cargar el script).

```mermaid
sequenceDiagram
    actor Usuario
    participant Vista as home.php
    participant JS as script_home.js
    participant Ctrl as controller_home.php
    participant Modelo as model_home.php
    participant BD as PostgreSQL

    Usuario->>Vista: Entra al Dashboard
    Note over Vista: Patrón 1 (Auth::bootstrap + requireLogin)
    Vista-->>Usuario: HTML con tarjetas/tabla VACÍAS (placeholders)
    Vista->>JS: <script>window.ROL_USUARIO="..."</script> + script_home.js

    alt rol === 'alumno'
        JS->>Ctrl: GET action=2 (getAlumnoInfo)
        Ctrl->>Modelo: getAlumnoInfo($_SESSION['id_usuario'])
        Modelo->>BD: SELECT ... JOIN roles, programas_academicos
        BD-->>Modelo: datos del alumno
        Modelo-->>Ctrl: array
        Ctrl-->>JS: JSON
        JS-->>Usuario: Llena la tarjeta "Mi información"

        JS->>Ctrl: GET controller_asignaciones.php?action=8 (getMyAsignaciones)
        Ctrl-->>JS: lista de asignaciones del alumno
        JS-->>Usuario: Llena la tabla "Mis asignaciones actuales"
    else rol === admin/tutor/comite
        JS->>Ctrl: GET action=1 (getDashboard)
        Ctrl->>Modelo: getStatsEspacios()
        Ctrl->>Modelo: getStatsAsignaciones()
        Ctrl->>Modelo: getSolicitudesPendientesCount()
        Ctrl->>Modelo: getChartDataPorTipo()
        Ctrl->>Modelo: getReservacionesRecientes()
        Modelo->>BD: 5 consultas de agregación
        BD-->>Modelo: resultados
        Modelo-->>Ctrl: array combinado
        Ctrl-->>JS: JSON { statsEspacios, statsAsignaciones, solicitudesPendientes, chartData, reservacionesRecientes }
        JS-->>Usuario: Llena tarjetas, gráficas (Chart.js) y tabla de reservaciones
    end
```

---

## 6. Módulo: Espacios (ejemplo de un CRUD completo)

Este es el módulo "de referencia" — el más grande, con 11 acciones propias (crear/editar/borrar espacio, listar edificios/oficinas de apoyo para los formularios, etc.). Aquí solo se muestra el flujo de **guardar un espacio nuevo**, que resume el patrón de escritura:

```mermaid
sequenceDiagram
    actor Admin
    participant JS as script_espacios.js
    participant Ctrl as controller_espacios.php
    participant Auth as services/Auth.php
    participant Modelo as model_espacios.php
    participant BD as PostgreSQL

    Admin->>JS: Llena el formulario "Nuevo espacio" y da clic en Guardar
    JS->>Ctrl: POST action=3 (saveEspacio) { id_edificio, id_oficina, codigo, nombre, ... }
    Ctrl->>Auth: requireLoginJson()
    Note right of Ctrl: espacios.php NO exige rol admin —<br/>cualquier rol autenticado puede entrar
    Ctrl->>Modelo: saveEspacio(...)
    Modelo->>BD: SELECT capacidad de la oficina y cuántos espacios tiene ya
    BD-->>Modelo: capacidad actual
    alt Oficina llena
        Modelo-->>Ctrl: { success:false, error:'La oficina ya alcanzó su capacidad...' }
    else Hay espacio
        Modelo->>BD: SELECT si ya existe un espacio con ese nombre en la oficina
        alt Nombre duplicado
            Modelo-->>Ctrl: { success:false, error:'Ya existe un espacio con ese nombre...' }
        else Todo válido
            Modelo->>BD: INSERT INTO espacios (...) RETURNING id_espacio
            BD-->>Modelo: id_espacio nuevo
            Modelo-->>Ctrl: { success:true, id:N }
        end
    end
    Ctrl-->>JS: json_encode(resultado)
    JS-->>Admin: toastr de éxito/error + refresca la tabla
```

**Nota:** el resto de acciones de este controlador (`getEspacio`, `updateEspacio`, `deleteEspacio`, `statsEspacios`, `listEdificios`, `listOficinas`, `listOficinasPorEdificio`, `dashboardStats`, `reservacionesRecientes`) siguen exactamente el Patrón 2 general — reciben parámetros, llaman un método del modelo, devuelven JSON.

---

## 7. Módulo: Solicitudes (con creación automática de asignación + correo)

Este es el flujo más largo del sistema porque tiene lógica de negocio real (no solo CRUD) y manda correos sin bloquear al usuario.

### 7.1 Un alumno crea una solicitud

```mermaid
sequenceDiagram
    actor Alumno
    participant JS as script_solicitudes.js
    participant Ctrl as controller_solicitudes.php
    participant Modelo as model_solicitudes.php
    participant BD as PostgreSQL
    participant Mail as services/auth_mailer.php

    Alumno->>JS: Llena "Solicitar espacio" y envía
    JS->>Ctrl: POST action=1 (saveSolicitud)
    Ctrl->>Modelo: saveSolicitud($id_usuario, $id_espacio, tipo, fechas, motivo...)
    Modelo->>BD: valida que no tenga ya una solicitud pendiente para el mismo espacio
    Modelo->>BD: INSERT INTO solicitudes_espacios
    BD-->>Modelo: id_solicitud
    Modelo-->>Ctrl: { success:true, email_data:{...} }
    Ctrl->>JS: echo json_encode(resultado) + flush()
    Note over Ctrl,JS: La respuesta ya llegó al navegador aquí.<br/>El usuario NO espera al correo.
    JS-->>Alumno: toastr "Solicitud enviada, en espera de aprobación"
    Ctrl->>Mail: auth_send_email(correo_alumno, 'Solicitud recibida', html)
    Mail-->>Alumno: Correo de confirmación (llega después, en paralelo)
```

### 7.2 Un admin aprueba la solicitud

```mermaid
sequenceDiagram
    actor Admin
    participant JS as script_solicitudes.js
    participant Ctrl as controller_solicitudes.php
    participant Modelo as model_solicitudes.php
    participant BD as PostgreSQL

    Admin->>JS: Clic en "Aprobar" sobre una solicitud pendiente
    JS->>Ctrl: POST action=3 (updateEstado) { id_solicitud, estado:'aprobado' }
    Ctrl->>Modelo: updateEstado($id, 'aprobado', $revisado_por, $comentarios)
    Modelo->>BD: SELECT los datos de la solicitud (tipo, espacio, fechas...)
    Modelo->>BD: UPDATE solicitudes_espacios SET estado='aprobado', revisado_por=..., fecha_revision=NOW()
    alt tipo_solicitud === 'nueva_asignacion'
        Modelo->>BD: INSERT INTO asignaciones_espacios (crea la asignación real)
        Modelo->>BD: UPDATE espacios SET estado_actual='ocupado'
        Modelo->>BD: cancela las demás solicitudes pendientes del mismo alumno
    end
    Modelo-->>Ctrl: { success:true }
    Ctrl-->>JS: json_encode(resultado)
    JS-->>Admin: refresca la lista de solicitudes
```

**Punto clave:** aprobar una solicitud de tipo "nueva_asignacion" **no solo cambia un estado** — el modelo también inserta el registro en `asignaciones_espacios` y marca el espacio como `ocupado`. Es la única acción del sistema que toca dos tablas distintas como efecto de una sola aprobación.

---

## 8. Módulo: Asignaciones

```mermaid
sequenceDiagram
    actor Admin
    participant JS as script_asignaciones.js
    participant Ctrl as controller_asignaciones.php
    participant Modelo as model_asignaciones.php
    participant BD as PostgreSQL

    Admin->>JS: Abre el módulo de Asignaciones
    JS->>Ctrl: POST action=1 (listAsignaciones)
    Ctrl->>Modelo: listAsignaciones()
    Modelo->>BD: SELECT ... JOIN usuarios, espacios
    BD-->>Modelo: filas
    Modelo-->>Ctrl: array
    Ctrl-->>JS: JSON
    JS-->>Admin: pinta la tabla

    Admin->>JS: Crea una asignación manual (fuera del flujo de solicitudes)
    JS->>Ctrl: POST action=3 (saveAsignacion) { id_usuario, id_espacio, fechas, horario... }
    Ctrl->>Modelo: saveAsignacion(...)
    Modelo->>BD: INSERT INTO asignaciones_espacios
    Modelo-->>Ctrl: resultado
    Ctrl-->>JS: JSON
    JS-->>Admin: refresca tabla
```

**Caso especial de este controlador:** `getMyAsignaciones` (`action=8`, por **GET**, no POST) es lo que usa `home.php` para mostrarle a un alumno sus propias asignaciones — es la única acción de este archivo que no pasa por el `switch` de `$_POST['action']`, se revisa aparte al principio del script.

---

## 9. Módulo: Usuarios (autoservicio vs. administración)

Este módulo es especial porque **la misma acción** (`getUserInfoById`, `action=6`) la usan dos flujos distintos con reglas de permiso distintas: un usuario viendo su propio perfil, y un admin viendo el perfil de cualquiera.

```mermaid
sequenceDiagram
    actor Usuario
    participant JS as JS (perfil.php o usuarios.php)
    participant Ctrl as controller_usuarios.php
    participant Auth as services/Auth.php
    participant Modelo as model_usuarios.php
    participant BD as PostgreSQL

    Usuario->>JS: Abre "Mi Perfil" o (si es admin) edita a otro usuario
    JS->>Ctrl: POST action=6 (getUserInfoById) { id_usuario }
    Ctrl->>Auth: requireLoginJson()
    Ctrl->>Ctrl: ¿$_SESSION['rol'] === 'admin'?
    alt Es admin
        Ctrl->>Ctrl: usa el id_usuario que mandó el navegador (puede ser cualquiera)
    else No es admin
        Ctrl->>Ctrl: IGNORA el id_usuario del navegador,<br/>usa siempre $_SESSION['id_usuario']
    end
    Ctrl->>Modelo: getUserInfoById($id)
    Modelo->>BD: SELECT * FROM usuarios WHERE id_usuario = $1
    BD-->>Modelo: fila
    Modelo-->>Ctrl: { status:200, data:{...} }
    Ctrl-->>JS: JSON
    JS-->>Usuario: Llena el formulario
```

**Por qué el `switch` de rol está en el Controlador y no en la Vista:** porque la Vista solo decide si te deja *entrar a la página*; una vez adentro, cualquier petición AJAX podría, en teoría, mandar un `id_usuario` distinto al tuyo directamente por HTTP (sin usar el formulario). Por eso la verificación real —"¿puedes ver estos datos específicos?"— tiene que vivir en el Controlador, que es lo único que la BD nunca puede saltarse.

Acciones exclusivas de administración en este mismo controlador (exigen `Auth::requireRoleJson('admin')` antes de ejecutarse): `listUser`, `getUserInfo`, `deleteUser`, `updatePasswordWithoutCheck`, `listRoles`, `saveUser`, `updateUser`, `activateUserByAdmin`.

---

## 10. Módulo: Reporte de Alumnos

```mermaid
sequenceDiagram
    actor Admin
    participant Vista as reporte_alumnos.php
    participant JS as script_reporte_alumnos.js
    participant Ctrl as controller_reporte_alumnos.php
    participant Auth as services/Auth.php
    participant Modelo as model_reporte_alumnos.php
    participant BD as PostgreSQL

    Admin->>Vista: Entra al módulo (Auth::requireRole('admin', ...) en la Vista)
    Vista->>JS: carga script_reporte_alumnos.js
    JS->>Ctrl: POST action=13 (listReporteAlumnos)
    Ctrl->>Auth: requireLoginJson() + requireRoleJson('admin')
    Ctrl->>Modelo: listReporteAlumnos()
    Modelo->>BD: SELECT alumnos + su asignación activa + su periodo académico + días restantes
    BD-->>Modelo: filas
    Modelo-->>Ctrl: array
    Ctrl-->>JS: JSON
    JS-->>Admin: tabla con estatus de cada alumno

    Admin->>JS: Cambia el estatus de un alumno (Activo/Baja/Graduado/...)
    JS->>Ctrl: POST action=14 (updateReporteAlumno) { id_usuario, estatus_estudiante }
    Ctrl->>Modelo: updateReporteAlumno(...)
    Modelo->>BD: UPDATE usuarios SET estatus_estudiante = ...
    Modelo-->>Ctrl: { success:true }
    Ctrl-->>JS: JSON
    JS-->>Admin: refresca la fila
```

Este módulo también maneja la configuración de **periodos académicos** (`getPeriodoActivo`, `setPeriodoSlot`, `setPeriodoHabilitado`, `eliminarPeriodoSlot`) y el historial de asistencia por periodo de cada alumno (`getHistorialPeriodosAlumno`, `setAsistioPeriodo`) — todas siguen el mismo Patrón 2, cambiando solo qué tabla tocan (`periodos`, `alumno_periodos`).

---

## 11. Módulo: Perfil (Mi Cuenta)

```mermaid
sequenceDiagram
    actor Usuario
    participant Vista as perfil.php
    participant JS as JS embebido en perfil.php
    participant Ctrl as controller_usuarios.php
    participant Modelo as model_usuarios.php
    participant BD as PostgreSQL

    Usuario->>Vista: Entra a "Mi Perfil"
    Vista-->>Usuario: HTML con campos vacíos + nombre/rol de sesión como valor inicial
    Vista->>JS: carga el script
    JS->>Ctrl: POST action=6 (getUserInfoById, id_usuario = el propio)
    Ctrl-->>JS: datos completos del usuario
    JS-->>Usuario: llena el formulario

    Usuario->>JS: Edita datos y guarda
    JS->>Ctrl: POST action=14 (updateMisDatos)
    Ctrl->>Modelo: updateMisDatos($_SESSION['id_usuario'], ...)
    Modelo->>BD: UPDATE usuarios SET ...
    Modelo-->>Ctrl: resultado
    Ctrl-->>JS: JSON
    JS-->>Usuario: toastr de confirmación

    Usuario->>JS: Cambia su contraseña
    JS->>Ctrl: POST action=3 (updatePassword) { currentPassword, newPassword }
    Note right of Ctrl: id_usuario SIEMPRE es $_SESSION['id_usuario'],<br/>nunca lo que mande el navegador
    Ctrl->>Modelo: updatePassword($id, $currentPassword, $newPassword)
    Modelo->>BD: SELECT hash actual, password_verify(), luego UPDATE
    Modelo-->>Ctrl: true/false
    Ctrl-->>JS: JSON
    JS-->>Usuario: toastr éxito o error
```

---

## 12. Mapa completo del sistema

| Módulo | Vista | Controlador | Modelo | ¿Requiere rol? |
|---|---|---|---|---|
| Login/Registro | `index.php` | `controller/signin/controller_login.php` | `model/signin/model_login.php` | No (pre-sesión) |
| Home / Dashboard | `view/home/home.php` | `controller/home/controller_home.php` | `model/home/model_home.php` | Solo login |
| Espacios | `view/espacios/espacios.php` | `controller/espacios/controller_espacios.php` | `model/espacios/model_espacios.php` | Solo login |
| Edificios | `view/edificios/edificios.php` | `controller/edificios/controller_edificios.php` | `model/edificios/model_edificios.php` | **admin** |
| Oficinas | `view/oficinas/oficinas.php` | `controller/oficinas/controller_oficinas.php` | `model/oficinas/model_oficinas.php` | **admin** |
| Solicitudes | `view/solicitudes/solicitudes.php`, `mis_solicitudes.php` | `controller/solicitudes/controller_solicitudes.php` | `model/solicitudes/model_solicitudes.php` | Solo login (interno diferencia por rol) |
| Asignaciones | `view/asignaciones/asignaciones.php` | `controller/asignaciones/controller_asignaciones.php` | `model/asignaciones/model_asignaciones.php` | Solo login |
| Usuarios | `view/usuarios/usuarios.php`, `cuenta.php` | `controller/usuarios/controller_usuarios.php` | `model/usuarios/model_usuarios.php` | Mixto: acciones de gestión → **admin**, autoservicio → login |
| Reporte de Alumnos | `view/reporte_alumnos/reporte_alumnos.php` | `controller/reporte_alumnos/controller_reporte_alumnos.php` | `model/reporte_alumnos/model_reporte_alumnos.php` | **admin** |
| Perfil | `view/perfil/perfil.php` | *(reusa)* `controller/usuarios/controller_usuarios.php` | *(reusa)* `model/usuarios/model_usuarios.php` | Solo login |

**La regla de oro de todo el sistema:** Vista → (Auth) → Controlador → (Auth) → Modelo → BD → JSON → Vista actualiza el DOM. Nunca al revés, y la Vista **nunca** debería hablar directo con la BD (si ves una vista con `new DBconnection()` adentro, es un bug — ya se corrigieron los 3 casos que existían).
