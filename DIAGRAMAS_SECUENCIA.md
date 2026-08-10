# Diagramas de secuencia — Sistema de Administración de Espacios (INAOE)

Este documento tiene **un diagrama por cada acción concreta** del sistema (no por módulo genérico): qué pasa exactamente cuando el admin aprueba una solicitud, cuando le da cancelar, cuando edita una oficina, etc. Cada paso relevante trae, en cursiva justo debajo, el **por qué** de esa validación o esa decisión de diseño — no solo el qué.

## Cómo leer este documento

El tiempo corre de arriba hacia abajo. Cada columna es un participante (una persona real, o un archivo/capa del sistema).

| Qué ves | Qué significa |
|---|---|
| 🧍 Actor | Una persona real (Alumno, Admin). |
| ⬜ Participante | Un archivo/capa: Vista, JS, Controlador, Modelo, BD, Mail. |
| `A ->> B: mensaje` | A le pide algo a B. |
| `A -->> B: mensaje` | B le responde a A. |
| `A ->> A: paso<br/><i>└ por qué</i>` | **Un paso interno** (una validación, un cálculo) que A hace consigo mismo. La segunda línea, en cursiva, explica la razón de negocio o de seguridad detrás de ese paso — esto es lo que hace al diagrama útil más allá del código. |
| `alt condición ... else ... end` | Un `if/else`: el sistema decide entre caminos. Cada condición está en el nombre de la rama. |
| `opt condición ... end` | Un `if` sin alternativa: si no se cumple, ese bloque simplemente no ocurre. |
| `Note over A,B: texto` | Un comentario de fase para orientarte, no un mensaje real. |

Todos los diagramas usan los mismos nombres de participante: **Vista** (el `.php` que pinta HTML), **JS** (el script de esa vista, hace `$.ajax`), **Ctrl** (el controlador, valida sesión/rol y hace `switch(action)`), **Auth** (`services/Auth.php`), **Val** (el servicio de validación de datos, ej. `services/UsuarioService.php` — revisa que los datos tengan el formato correcto ANTES de que el controlador llame al modelo), **Modelo** (las consultas SQL), **BD** (PostgreSQL), **Mail** (`services/auth_mailer.php`).

Reglas que se repiten en todo el sistema y no se redibujan en cada diagrama:
- Todo controlador (menos `controller_login.php`) empieza con `Auth::bootstrap()` + `Auth::requireLoginJson()`; si la acción es solo-admin, además `Auth::requireRoleJson('admin')`. Si cualquiera de las dos falla, corta con `401`/`403` en JSON y ninguno de los pasos del diagrama ocurre.
- Los "eliminar" de `edificios`, `oficinas` y `espacios` son **soft-delete** (`activo = false`), nunca `DELETE`. El único hard-delete real del sistema es `deleteUser`.
- Todos los montos numéricos que llegan de `$_POST` pasan por `intval()`/`trim()` antes de tocar SQL, y todo se manda con `queryParams` (consultas parametrizadas) — nunca se concatena un valor de usuario directo al SQL.
- **Capa de validación (`services/`):** en las acciones que crean o actualizan datos, el controlador ya NO le pasa `$_POST` directo al modelo. Primero llama a una clase de servicio (`RegistroValidationService`, `UsuarioService`, `EdificioService`, `EspacioService`, `OficinaService`, `ReporteAlumnosService`) que revisa formato: campos vacíos, correos con formato válido, números que de verdad son números, y "listas blancas" de valores permitidos (por ejemplo, que `tipo_espacio` sea uno de los 7 valores reales que existen en la base de datos, no cualquier texto). Si esa revisión encuentra un error, el controlador **corta ahí mismo** y responde el error sin que el modelo llegue siquiera a intentar la consulta SQL. Estas clases de servicio nunca tocan la base de datos — solo revisan la forma de los datos, no si ya existen duplicados (eso sigue siendo trabajo del modelo, porque para saberlo sí hace falta consultar la BD).
- **Correos con diseño (HTML):** todo el diseño visual de los correos (colores, botones, el texto "Sistema INAOE — Espacios") vive únicamente en `services/auth_mailer.php`. Ni los controladores ni los modelos arman ese HTML directamente — solo le pasan los datos (a quién, con qué nombre, con qué enlace) y `auth_mailer.php` arma y envía el correo.

---

## 1. Login

```mermaid
sequenceDiagram
    actor Usuario
    participant Index as index.php
    participant JS as script_login.js
    participant Ctrl as controller_login.php
    participant Auth as services/Auth.php
    participant Modelo as model_login.php
    participant BD as PostgreSQL

    Usuario->>Index: Entra a la URL raíz
    Index->>Auth: csrfToken()<br/><i>└ genera una cadena aleatoria una sola vez por sesión (o reutiliza la que ya existía) y la guarda en el servidor</i>
    Auth-->>Index: token en $_SESSION['csrf_token']
    Index-->>Usuario: formulario + <input hidden csrf_token><br/><i>└ ese mismo token viaja escondido en el HTML, para poder comparar "lo que guardé" contra "lo que me regresaron" cuando llegue el POST</i>

    Usuario->>JS: Escribe correo + contraseña, clic "Entrar"
    JS->>Ctrl: POST action=1 { username, password, csrf_token }<br/><i>└ action=1 le dice al controlador "quiero iniciar sesión" — sin ese número no sabría qué método de model_login.php ejecutar</i>

    Ctrl->>Auth: verifyCsrf(csrf_token)<br/><i>└ hash_equals byte-a-byte: evita que otra página mande este POST a tu nombre. El orden CSRF→rate-limit→correo→password→verificado corta lo más barato primero</i>
    alt Token inválido o ausente
        Auth-->>JS: { success:false, code:'CSRF_INVALID' }<br/><i>└ 'code' es una palabra clave fija que el JS usa para decidir qué mensaje mostrar — no es texto para el usuario, es para que el programa distinga un error de otro</i>
        JS-->>Usuario: toastr "Sesión expirada, recarga la página"
    else Token válido
        Ctrl->>Modelo: loginUser(correo, password)
        Modelo->>BD: SELECT bloqueado_hasta FROM intentos_login WHERE identificador = correo<br/><i>└ el bloqueo es por correo, no por IP: vive en Postgres y no se evade descartando cookies</i>
        alt Bloqueado (5 fallos en 15 min)
            BD-->>Modelo: bloqueado_hasta futuro<br/><i>└ esa columna guarda "hasta qué hora/fecha no puede intentar de nuevo" — si ese valor todavía no pasó, sigue bloqueado</i>
            Modelo-->>Ctrl: { success:false, code:'RATE_LIMITED' }
            Ctrl-->>JS: JSON (se reenvía tal cual al navegador)
            JS-->>Usuario: toastr "Intenta en N minuto(s)"<br/><i>└ ni siquiera se llega a leer la tabla usuarios: bloquear antes de comparar password evita fuerza bruta</i>
        else No bloqueado
            Modelo->>BD: SELECT u.*, r.nombre AS rol FROM usuarios u JOIN roles r WHERE correo_institucional = correo<br/><i>└ JOIN roles: la tabla usuarios solo guarda un número (id_rol) — este JOIN lo cambia por el nombre real del rol ('admin'/'alumno') en la misma consulta</i>
            alt Correo no existe
                BD-->>Modelo: (vacío)<br/><i>└ "vacío" significa que la consulta no encontró ninguna fila con ese correo</i>
                Modelo->>BD: INSERT/UPDATE intentos_login (+1 intento)
                Modelo-->>Ctrl: { success:false, code:'USER_NOT_FOUND' }
                Ctrl-->>JS: JSON
                JS-->>Usuario: toastr de error
            else Correo existe
                Modelo->>Modelo: password_verify(password, hash)<br/><i>└ nunca se guarda ni se compara la contraseña real, solo su hash bcrypt</i>
                alt Password incorrecto
                    Modelo->>BD: INSERT/UPDATE intentos_login (+1 intento, bloquea al llegar a 5)
                    Modelo-->>Ctrl: { success:false, code:'INVALID_PASSWORD' }
                    Ctrl-->>JS: JSON
                    JS-->>Usuario: toastr de error
                else Password correcto
                    alt email_verificado_at es NULL<br/><i>└ NULL = columna vacía en la BD: nunca se guardó una fecha ahí, o sea nunca confirmó el correo</i>
                        Modelo-->>Ctrl: { success:false, code:'EMAIL_NOT_VERIFIED' }
                        Ctrl-->>JS: JSON
                        JS-->>Usuario: toastr "Debes verificar tu correo"<br/><i>└ activo=true no basta: exige haber dado clic en el correo de activación</i>
                    else Verificado
                        Modelo->>BD: DELETE FROM intentos_login WHERE identificador = correo<br/><i>└ borra el contador de fallos: un login correcto resetea el historial de intentos</i>
                        Modelo->>Modelo: llena $_SESSION (id_usuario, username, name, rol, id_rol)<br/><i>└ esta es la ÚNICA vez que $_SESSION se llena — el resto del sistema solo la lee</i>
                        Modelo->>BD: UPDATE usuarios SET ultimo_acceso = NOW()<br/><i>└ solo guarda "cuándo fue tu último login", informativo, nada depende de este valor</i>
                        Modelo-->>Ctrl: { success:true, rol }
                        Ctrl-->>JS: JSON
                        JS->>Usuario: location.href = inicio.php
                    end
                end
            end
        end
    end
```

---

## 2. Logout

```mermaid
sequenceDiagram
    actor Usuario
    participant Sidebar as sidebar.php (#btnLogout)
    participant JS as script de la página actual
    participant Ctrl as controller_login.php

    Usuario->>Sidebar: Clic en "Cerrar sesión"<br/><i>└ el handler NO está centralizado: 5 vistas tienen su propia copia y otras 5 reutilizan script_login.js — asignaciones.php carga los dos y dispara el diálogo duplicado</i>
    JS-->>Usuario: bootbox.confirm('¿Desea cerrar sesión?')<br/><i>└ evita cerrar sesión por un clic accidental</i>
    Usuario->>JS: Confirma
    JS->>Ctrl: POST action=2<br/><i>└ la lógica final es idéntica en las 6 copias del handler, pero si cambia hay que tocarlas todas</i>
    Ctrl->>Ctrl: vacía $_SESSION y llama session_destroy()
    Ctrl-->>JS: (respuesta vacía)
    JS->>Usuario: location.href = index.php
```

---

## 3. Registro público de alumno

```mermaid
sequenceDiagram
    actor Alumno
    participant Index as index.php
    participant Ctrl as controller_login.php
    participant Val as services/RegistroValidationService.php
    participant Modelo as model_login.php
    participant BD as PostgreSQL
    participant Mail as services/auth_mailer.php

    Alumno->>Index: Llena el formulario de registro y envía
    Index->>Ctrl: POST action=3 (registerAlumno) { nombre, apellidos, correo, matricula, grado, programa, ingreso, password, telefono }

    Note over Ctrl,Val: Antes de tocar la base de datos, el controlador manda TODO el formulario<br/>al servicio de validación — el modelo todavía no se entera de esta solicitud

    Ctrl->>Val: RegistroValidationService::validateRegistro($_POST)<br/><i>└ un método estático: no guarda nada, solo recibe datos y regresa un veredicto — se puede pensar en él como un "inspector" que revisa el formulario sin tocar la base de datos</i>
    Val->>Val: ¿nombre, apellidos, matrícula, programa, fecha de ingreso y teléfono no están vacíos?<br/><i>└ revisa uno por uno; si alguno está vacío, guarda el mensaje de error para ESE campo específico (no un mensaje genérico) para que el formulario sepa marcar justo esa casilla en rojo</i>
    Val->>Val: filter_var(correo, FILTER_VALIDATE_EMAIL)<br/><i>└ revisa que el correo tenga forma de correo real (algo@algo.algo) — no confirma que exista de verdad, solo que esté bien escrito</i>
    Val->>Val: validatePasswordPolicy(password)<br/><i>└ la contraseña debe tener mínimo 8 caracteres, al menos una mayúscula, una minúscula y un número — la validación que hace el navegador (JS) es solo una ayuda visual, esta es la que de verdad decide</i>
    Val->>Val: in_array(grado, ['maestria','doctorado','especialidad'])<br/><i>└ "lista blanca": solo esos tres valores existen de verdad en el sistema. Si alguien manipulara el formulario a mano y mandara otro texto, se rechaza aquí</i>
    Val-->>Ctrl: array de errores (uno por cada campo con problema), vacío si todo está bien

    alt Hay al menos un error
        Ctrl-->>Index: { success:false, message: primer error, errores: {campo: mensaje, ...} }<br/><i>└ el controlador corta aquí mismo — el modelo NUNCA llega a ejecutarse, y por lo tanto nunca se toca la base de datos</i>
        Index-->>Alumno: Marca en rojo el/los campos con problema
    else Todo el formato es válido
        Ctrl->>Modelo: registerAlumno(...)<br/><i>└ el modelo ya recibe datos con formato garantizado — solo le queda revisar cosas que SÍ requieren consultar la base de datos (duplicados, catálogos)</i>
        Modelo->>BD: SELECT id_programa FROM programas_academicos WHERE nombre_programa=? AND nivel=?::nivel_academico<br/><i>└ un "Doctorado en Óptica" y una "Maestría en Óptica" son programas DISTINTOS aunque compartan nombre de área: por eso se busca por nombre Y nivel juntos</i>
        alt Programa no corresponde al grado
            BD-->>Modelo: (vacío)
            Modelo-->>Ctrl: { success:false, message:'El programa no corresponde al grado' }
        else Corresponde
            Modelo->>BD: SELECT ... WHERE correo=? OR matricula=? AND activo=false<br/><i>└ limpia restos de soft-delete antiguo con el mismo correo/matrícula</i>
            opt Hay restos inactivos
                Modelo->>BD: DELETE en cascada (asignaciones, solicitudes, usuarios) de esos restos<br/><i>└ "en cascada" = se borran en orden: primero lo que depende de ese usuario viejo, al final el usuario mismo — así no queda una fila huérfana apuntando a un id que ya no existe</i>
            end
            Modelo->>BD: SELECT 1 WHERE (correo=? OR matricula=?) AND (activo=true OR token vigente)<br/><i>└ "SELECT 1" solo pregunta si existe al menos una fila así, no le interesa qué datos trae — más rápido que traer la fila completa</i>
            alt Correo o matrícula ya registrados (activo o pendiente de activar)
                Modelo-->>Ctrl: { success:false, message:'Ya están registrados' }
            else Libre
                Modelo->>BD: SELECT id_rol FROM roles WHERE nombre='alumno'<br/><i>└ el registro público SIEMPRE crea rol alumno, nunca admin — no hay parámetro de rol en este formulario, ni forma de crear un admin desde aquí</i>
                Modelo->>BD: ¿ya existe el programa por nombre? si no, INSERT INTO programas_academicos<br/><i>└ si es la primera vez que alguien elige ese programa exacto, se crea aquí mismo en automático — el admin no necesita darlos de alta manualmente antes</i>
                Modelo->>Modelo: activationToken = bin2hex(random_bytes(32))<br/>hash = password_hash(password, BCRYPT)<br/><i>└ el token es una cadena aleatoria única para el link de activación — el hash es la contraseña "cifrada", nunca se guarda la contraseña tal cual la escribiste</i>
                Modelo->>BD: INSERT INTO usuarios (..., activo=false, activation_token, expira en 24h)<br/><i>└ activo=false hasta que confirme el correo (diagrama 4) — no puede iniciar sesión todavía</i>
                Modelo-->>Ctrl: { success:true, id_usuario }
                Modelo->>Mail: auth_send_activation_email(correo, nombreCompleto, activationToken)<br/><i>└ el modelo NO arma el HTML del correo — solo le pasa los tres datos que hacen falta; todo el diseño (colores, botón, texto legal) vive dentro de auth_mailer.php, en un solo lugar reutilizable</i>
                Mail->>Mail: arma el HTML del correo (logo, botón "Activar mi cuenta", aviso de vencimiento en 24h)
                Mail-->>Alumno: Correo de activación
                Ctrl-->>Index: { success:true, message:'Revisa tu correo' }
            end
        end
    end
```

---

## 4. Activación de cuenta por correo

```mermaid
sequenceDiagram
    actor Alumno
    participant Ctrl as controller_login.php
    participant Modelo as model_login.php
    participant BD as PostgreSQL

    Alumno->>Ctrl: GET action=4&token=... (clic en el link del correo)<br/><i>└ el link trae el token pegado a la URL, no en un formulario: por eso es GET y no POST</i>
    Ctrl->>Modelo: activateAccount(token)
    Modelo->>BD: SELECT id_usuario, activo, activation_token_expires_at WHERE activation_token = token<br/><i>└ busca la fila cuyo token guardado coincide EXACTO con el que llegó en la URL</i>
    alt Token no existe
        Modelo-->>Ctrl: { success:false, message:'Enlace inválido' }<br/><i>└ significa que ningún usuario tiene guardado ese token — el link está mal copiado, es viejo de otra cuenta ya reemplazada, o alguien inventó una URL al azar</i>
    else Token existe
        alt Ya estaba activo
            Modelo-->>Ctrl: { success:true, message:'Tu cuenta ya está activa' }<br/><i>└ Gmail a veces "pre-escanea" el link antes que el usuario le dé clic: este camino evita mostrarle un falso error</i>
        else Aún no estaba activo
            alt Token expirado (>24h)
                Modelo-->>Ctrl: { success:false, message:'El enlace expiró' }<br/><i>└ distinto del caso anterior: aquí el token SÍ existe y es el correcto, solo que ya pasaron más de 24 horas desde que se registró</i>
            else Token vigente
                Modelo->>BD: UPDATE usuarios SET activo=true, email_verificado_at=NOW(), token_expires_at = +7 días<br/><i>└ el token NO se borra, se le dan 7 días más de vida: si el usuario da doble clic al link (o Gmail lo pre-escaneó), el segundo clic sigue devolviendo éxito en vez de "token inválido"</i>
                Modelo-->>Ctrl: { success:true, message:'Cuenta activada' }
            end
        end
    end
    Ctrl-->>Alumno: Redirige a index.php con el mensaje
```

---

## 5. Recuperar contraseña olvidada

```mermaid
sequenceDiagram
    actor Usuario
    participant Ctrl as controller_login.php
    participant Val as services/RegistroValidationService.php
    participant Modelo as model_login.php
    participant BD as PostgreSQL
    participant Mail as services/auth_mailer.php

    Usuario->>Ctrl: POST action=5 (requestPasswordReset) { correo }
    Ctrl->>Modelo: requestPasswordReset(correo)
    Modelo->>BD: SELECT id_usuario, nombre_completo WHERE correo_institucional = correo<br/><i>└ solo para saber si existe y para poder saludarlo por su nombre en el correo — el resultado NUNCA se le informa distinto al usuario (ver nota de abajo)</i>
    alt Correo no existe
        Modelo-->>Ctrl: { success:true, message:'Si el correo existe, recibirás instrucciones' }<br/><i>└ mismo mensaje exista o no el correo: evita que alguien use este form para "adivinar" qué correos están registrados</i>
    else Correo existe
        Modelo->>Modelo: resetToken = bin2hex(random_bytes(32))<br/><i>└ genera una cadena aleatoria nueva cada vez que se pide un reseteo, distinta del activation_token</i>
        Modelo->>BD: UPDATE usuarios SET reset_token, reset_token_expires_at = +60 min
        Modelo->>Mail: auth_send_reset_email(correo, nombreCompleto, resetToken)<br/><i>└ igual que en el registro (diagrama 3), el modelo solo entrega los datos — el HTML del correo (colores, botón "Restablecer contraseña") se arma dentro de auth_mailer.php. El token de reseteo dura solo 60 minutos (contra 24h del de activación): protege una cuenta ya real y activa, la ventana de ataque debe ser más corta</i>
        Mail-->>Usuario: Correo de recuperación
        Modelo-->>Ctrl: mismo mensaje genérico
    end
    Note over Usuario,Mail: A diferencia del login o la activación, aquí "correo no existe" y "correo sí existe" responden EXACTAMENTE lo mismo al navegador<br/><i>└ si dijera "ese correo no existe", cualquiera podría usar este formulario para adivinar qué correos institucionales están registrados</i>

    Usuario->>Ctrl: Abre el link, POST action=6 (resetPassword) { token, newPassword }
    Ctrl->>Val: RegistroValidationService::validatePasswordPolicy(newPassword)<br/><i>└ el mismo método que revisa la contraseña en el registro (diagrama 3) se reutiliza aquí — la regla vive en un solo lugar, así que si un día cambia el mínimo de caracteres, solo hay que tocarlo ahí</i>
    Val-->>Ctrl: true / false
    alt Password no cumple política
        Ctrl-->>Usuario: { success:false, message, errores:{new_password:'Formato inválido'} }<br/><i>└ corta antes de llamar al modelo — ni siquiera se consulta si el token es válido, para no gastar una consulta a la base de datos con una contraseña que de todas formas se va a rechazar</i>
    else Política ok
        Ctrl->>Modelo: resetPassword(token, newPassword)<br/><i>└ el modelo ya no revisa la política de la contraseña — solo le queda revisar el token, que sí depende de la base de datos</i>
        Modelo->>BD: SELECT id_usuario WHERE reset_token=token AND reset_token_expires_at >= NOW()<br/><i>└ una sola consulta revisa token correcto Y vigente a la vez</i>
        alt Token inválido o expirado (60 min)
            Modelo-->>Ctrl: { success:false, message:'Enlace inválido o expiró' }<br/><i>└ a diferencia de la activación de cuenta (diagrama 4), aquí NO se distingue "no existe" de "expiró" en el mensaje — da igual el motivo, la acción del usuario es la misma: pedir un enlace nuevo</i>
        else Token vigente
            Modelo->>BD: UPDATE usuarios SET password_hash=nuevo_hash, reset_token=NULL<br/><i>└ borra el token después de usarlo una vez: no sirve para resetear la contraseña dos veces</i>
            Modelo-->>Ctrl: { success:true }
        end
    end
```

---

## 6. Módulo Usuarios

### 6.1 Admin crea un usuario

```mermaid
sequenceDiagram
    actor Admin
    participant JS as script_usuarios.js
    participant Ctrl as controller_usuarios.php
    participant Val as services/UsuarioService.php
    participant Modelo as model_usuarios.php
    participant BD as PostgreSQL

    Admin->>JS: Llena el modal "Nuevo usuario" y da clic en Guardar
    JS->>JS: valida campos + validatePasswordRules(password)<br/><i>└ primer filtro en el navegador, no reemplaza la validación real del servidor</i>
    JS->>Ctrl: POST action=10 (saveUser) { nombre, correo, matricula, id_rol, id_programa, telefono, password, nivel_academico, fecha_ingreso }
    Note right of Ctrl: requireRoleJson('admin') ya se validó al entrar

    Ctrl->>Val: UsuarioService::validateSaveUser($_POST)<br/><i>└ revisa lo que el JS ya revisó, pero del lado del servidor: nombre, matrícula, rol y contraseña no vacíos; correo con formato válido; y que nivel_academico (si viene) sea uno de los 3 valores reales — nunca hay que confiar en lo que ya validó el navegador, porque alguien podría mandar el POST sin pasar por el formulario</i>
    Val-->>Ctrl: array de errores, vacío si todo bien
    alt Hay errores de formato
        Ctrl-->>JS: { success:false, message: primer error, errores: {...} }<br/><i>└ el modelo nunca llega a ejecutarse — ni siquiera se abre una conexión a la base de datos</i>
    else Formato correcto
    Ctrl->>Modelo: saveUser(...)
    Modelo->>BD: SELECT id_usuario WHERE (correo=? OR matricula=?) AND activo=false<br/><i>└ limpia restos de un registro anterior desactivado con el mismo correo/matrícula</i>
    opt Hay restos inactivos
        Modelo->>BD: DELETE en cascada (asignaciones, solicitudes, usuario viejo)
    end
    Modelo->>BD: SELECT ... WHERE (correo=? OR matricula=?) AND activo=true<br/><i>└ "OR" en el WHERE: basta con que UNO de los dos (correo o matrícula) ya exista para que la fila aparezca — por eso hace falta revisar cuál de los dos fue el que chocó</i>
    alt Correo ya registrado
        BD-->>Modelo: fila con ese correo
        Modelo-->>Ctrl: { success:false, message:'El correo ya está registrado' }
    else Matrícula ya registrada
        BD-->>Modelo: fila con esa matrícula
        Modelo-->>Ctrl: { success:false, message:'La matrícula ya está registrada' }
    else Libre
        Modelo->>Modelo: hash = password_hash(password, BCRYPT)
        Modelo->>BD: INSERT INTO usuarios (..., activo=true, email_verificado_at=NOW())<br/><i>└ a diferencia del registro público, esta cuenta nace YA ACTIVA — no pasa por correo de activación, y el admin sí puede elegir id_rol='admin' (el formulario público jamás lo permite)</i>
        BD-->>Modelo: id_usuario
        Modelo-->>Ctrl: { success:true, id_usuario }
    end
    end
    Ctrl-->>JS: JSON
    JS-->>Admin: toastr + cierra modal + refresca tabla
```

### 6.2 Admin edita un usuario

```mermaid
sequenceDiagram
    actor Admin
    participant JS as script_usuarios.js
    participant Ctrl as controller_usuarios.php
    participant Val as services/UsuarioService.php
    participant Modelo as model_usuarios.php
    participant BD as PostgreSQL

    Admin->>JS: Abre "Editar" sobre una fila de la tabla
    JS->>Ctrl: POST action=6 (getUserInfoById) { id_usuario }
    Ctrl-->>JS: datos actuales del usuario
    JS-->>Admin: precarga el modal con esos datos

    Admin->>JS: Modifica campos y da clic en Guardar
    JS->>Ctrl: POST action=12 (updateUser) { id_usuario, nombre, correo, matricula, id_rol, id_programa, telefono, nivel_academico, fecha_ingreso }
    Ctrl->>Val: UsuarioService::validateUpdateUser($_POST)<br/><i>└ las mismas reglas que al crear, MENOS la de contraseña obligatoria — al editar no se manda contraseña nueva, así que no tendría sentido exigirla aquí</i>
    Val-->>Ctrl: array de errores, vacío si todo bien
    alt Hay errores de formato
        Ctrl-->>JS: { success:false, message: primer error, errores: {...} }
    else Formato correcto
    Ctrl->>Modelo: updateUser(...)
    Modelo->>BD: UPDATE usuarios SET ... WHERE id_usuario = ?<br/><i>└ a diferencia de saveUser, aquí NO se revisa correo/matrícula duplicados antes de actualizar — la única defensa es la constraint UNIQUE de Postgres</i>
    alt UNIQUE de correo_institucional o matricula choca
        BD-->>Modelo: error de constraint
        Modelo-->>Ctrl: { status:500, message:'Error: ...' }<br/><i>└ el error viene crudo de la BD, no como un mensaje de negocio bonito</i>
    else Ok
        BD-->>Modelo: filas afectadas > 0
        Modelo-->>Ctrl: { status:200, message:'Usuario actualizado' }
    end
    end
    Ctrl-->>JS: JSON
    JS-->>Admin: toastr + cierra modal + refresca tabla
```

### 6.3 Admin elimina un usuario (único hard-delete del sistema)

```mermaid
sequenceDiagram
    actor Admin
    participant JS as script_usuarios.js
    participant Ctrl as controller_usuarios.php
    participant Modelo as model_usuarios.php
    participant BD as PostgreSQL

    Admin->>JS: Clic en "Eliminar" sobre un usuario
    JS-->>Admin: bootbox.confirm('¿Está seguro de eliminar este usuario?')
    Admin->>JS: Confirma
    JS->>Ctrl: POST action=5 (deleteUser) { id_usuario }
    Ctrl->>Modelo: deleteUser(id_usuario)<br/><i>└ es el ÚNICO hard-delete real del sistema: edificios/oficinas/espacios solo hacen soft-delete (activo=false)</i>

    Modelo->>BD: UPDATE espacios SET estado_actual='disponible' WHERE id_espacio IN (asignaciones aprobadas y vigentes de este usuario)<br/><i>└ libera el espacio antes de borrar al usuario, para no dejar un espacio marcado "ocupado" por alguien que ya no existe</i>
    Modelo->>BD: UPDATE asignaciones_espacios SET id_aprobado_por=NULL WHERE id_aprobado_por=id<br/><i>└ si este usuario (por ejemplo un admin) había aprobado asignaciones de OTROS alumnos, esas asignaciones se conservan, solo se les borra la referencia a "quién la aprobó"</i>
    Modelo->>BD: UPDATE solicitudes_espacios SET revisado_por=NULL WHERE revisado_por=id<br/><i>└ desliga las referencias donde este usuario aparece como "quien aprobó/revisó", sin borrar esos registros históricos</i>
    Modelo->>BD: DELETE FROM asignaciones_espacios WHERE id_usuario=id<br/><i>└ ahora sí se borran DE VERDAD las asignaciones donde el usuario eliminado es el dueño (no las que solo aprobó)</i>
    Modelo->>BD: DELETE FROM solicitudes_espacios WHERE id_usuario=id
    Modelo->>BD: DELETE FROM usuarios WHERE id_usuario=id<br/><i>└ este orden importa: si se borrara primero la fila de usuarios, las 5 sentencias anteriores fallarían por violar las llaves foráneas (FK) que apuntan a un id_usuario que ya no existiría</i>
    alt No afectó ninguna fila
        BD-->>Modelo: 0 filas
        Modelo-->>Ctrl: { status:'error', message:'Error al eliminar' }
    else Se eliminó
        BD-->>Modelo: 1 fila
        Modelo-->>Ctrl: { status:'success', message:'Usuario eliminado correctamente' }
    end
    Ctrl-->>JS: JSON
    JS-->>Admin: toastr + refresca tabla
```

### 6.4 Admin activa una cuenta manualmente

```mermaid
sequenceDiagram
    actor Admin
    participant JS as script_usuarios.js
    participant Ctrl as controller_usuarios.php
    participant Modelo as model_usuarios.php
    participant BD as PostgreSQL

    Admin->>JS: Clic en "Activar cuenta" sobre un usuario inactivo<br/><i>└ atajo para cuando un alumno nunca recibió/encontró el correo de activación</i>
    JS-->>Admin: bootbox.confirm('¿Activar sin confirmar por correo?')
    Admin->>JS: Confirma
    JS->>Ctrl: POST action=13 (activateUserByAdmin) { id_usuario }
    Ctrl->>Modelo: activateUserByAdmin(id_usuario)
    Modelo->>BD: UPDATE usuarios SET activo=true, email_verificado_at=NOW(), activation_token=NULL WHERE id_usuario=?<br/><i>└ borra el token pendiente sin que haya existido nunca uno válido: ya no hace falta, y evita que alguien lo use después</i>
    Modelo-->>Ctrl: { success: filas_afectadas > 0 }
    Ctrl-->>JS: JSON
    JS-->>Admin: toastr + refresca tabla
```

### 6.5 Usuario edita "Mis datos" (perfil propio)

```mermaid
sequenceDiagram
    actor Usuario
    participant JS as JS embebido en perfil.php
    participant Ctrl as controller_usuarios.php
    participant Val as services/UsuarioService.php
    participant Modelo as model_usuarios.php
    participant BD as PostgreSQL
    participant Mail as services/auth_mailer.php

    Usuario->>JS: Edita sus datos (incluye posiblemente el correo) y guarda
    JS->>Ctrl: POST action=14 (updateMisDatos) { nombre, matricula, correo, telefono, nivel_academico, id_programa, fecha_ingreso }
    Note right of Ctrl: usa SIEMPRE $_SESSION['id_usuario'], nunca un id que mande el navegador<br/><i>└ así solo puedes editar tu propia cuenta, nunca la de otro</i>

    Ctrl->>Val: UsuarioService::validateMisDatos($_POST)<br/><i>└ revisión más liviana que la del admin: solo nombre, matrícula, correo y (si viene) nivel académico — aquí no hay contraseña ni rol que validar, porque este formulario no los toca</i>
    Val-->>Ctrl: array de errores, vacío si todo bien
    alt Hay errores de formato
        Ctrl-->>JS: { success:false, message: primer error, errores: {...} }
    else Formato correcto
    Ctrl->>Modelo: updateMisDatos($_SESSION['id_usuario'], ...)
    Modelo->>BD: SELECT correo_institucional, nombre_completo WHERE id_usuario=?
    Modelo->>BD: UPDATE usuarios SET nombre, matricula, telefono, nivel_academico, id_programa, fecha_ingreso (el correo NO se toca aquí)
    Modelo->>Modelo: ¿correoNuevo !== correoActual (case-insensitive)?
    alt El correo no cambió
        Modelo-->>Ctrl: { success:true, email_pendiente:false }
    else El correo sí cambió
        Modelo->>Modelo: token = bin2hex(random_bytes(32)), expira en 24h
        Modelo->>BD: UPDATE usuarios SET pending_email, email_change_token, email_change_token_expires_at<br/><i>└ es un proceso de 2 pasos: el correo_institucional real NO cambia todavía, queda "propuesto" en pending_email hasta que se confirme (ver 6.6)</i>
        Modelo->>Mail: correo al NUEVO email con el link de confirmación
        Modelo->>Mail: correo al email ANTERIOR avisando "se solicitó un cambio"<br/><i>└ aviso de seguridad: si no fuiste tú, te enteras por el correo viejo, que sigue siendo el válido</i>
        Modelo-->>Ctrl: { success:true, email_pendiente:true, mensaje:'Revisa tu nuevo correo' }
    end
    end
    Ctrl-->>JS: JSON
    JS-->>Usuario: toastr según el resultado
```

### 6.6 Confirmar cambio de correo + Cambiar contraseña propia

```mermaid
sequenceDiagram
    actor Usuario
    participant Ctrl as controller_usuarios.php
    participant Modelo as model_usuarios.php
    participant BD as PostgreSQL

    Usuario->>Ctrl: GET action=confirm_email&token=... (clic en el correo nuevo)
    Ctrl->>Modelo: confirmEmailChange(token)
    Modelo->>BD: SELECT id_usuario, pending_email, expires_at WHERE email_change_token=? AND pending_email IS NOT NULL<br/><i>└ "IS NOT NULL" filtra usuarios que de verdad tienen un cambio de correo pendiente — si ya se confirmó antes, pending_email quedó vacío y este token ya no encuentra nada</i>
    alt Token no existe
        Modelo-->>Ctrl: { success:false, message:'Token inválido' }
    else Token expirado (>24h)
        Modelo-->>Ctrl: { success:false, message:'El enlace venció' }
    else Token vigente
        Modelo->>BD: UPDATE usuarios SET correo_institucional = pending_email, pending_email=NULL, email_change_token=NULL<br/><i>└ recién aquí el correo real cambia de verdad</i>
        Modelo-->>Ctrl: { success:true }
    end
    Ctrl-->>Usuario: redirect a perfil.php?email_confirmado=1 (o ?email_error=...)

    Note over Usuario,BD: Cambiar contraseña (independiente del correo)
    Usuario->>Ctrl: POST action=3 (updatePassword) { currentPassword, newPassword }
    Note right of Ctrl: id_usuario siempre viene de $_SESSION, nunca del navegador
    Ctrl->>Modelo: updatePassword($_SESSION['id_usuario'], currentPassword, newPassword)
    Modelo->>BD: SELECT password_hash WHERE id_usuario=?
    Modelo->>Modelo: password_verify(currentPassword, hash)<br/><i>└ debes probar que conoces la actual antes de poder ponerle otra</i>
    alt No coincide
        Modelo-->>Ctrl: false
    else Coincide
        Modelo->>BD: UPDATE usuarios SET password_hash = hash(newPassword)
        Modelo-->>Ctrl: true
    end
    Ctrl-->>Usuario: toastr éxito o error
```

---

## 7. Módulo Edificios

### 7.1 Admin crea un edificio (con reactivación automática)

```mermaid
sequenceDiagram
    actor Admin
    participant JS as script_edificios.js
    participant Ctrl as controller_edificios.php
    participant Val as services/EdificioService.php
    participant Modelo as model_edificios.php
    participant BD as PostgreSQL

    Admin->>JS: Llena "Nuevo edificio" y guarda
    JS->>Ctrl: POST action=3 (saveEdificio) { nombre_edificio, clave_edificio, num_pisos, descripcion, ubicacion_referencia }

    Ctrl->>Val: EdificioService::validateEdificio($_POST)<br/><i>└ revisa que nombre y clave no vengan vacíos, y que num_pisos sea de verdad un número mayor a 0 — antes de este cambio, esta revisión NO existía en ningún lado; ahora es el primer filtro real de formato para este módulo</i>
    Val-->>Ctrl: array de errores, vacío si todo bien
    alt Hay errores de formato
        Ctrl-->>JS: { success:false, message: primer error, errores: {...} }
    else Formato correcto
    Ctrl->>Modelo: saveEdificio(...)
    Modelo->>BD: SELECT id_edificio, activo WHERE LOWER(nombre_edificio) = LOWER(?)<br/><i>└ LOWER(...) = LOWER(...) compara todo en minúsculas: "Edificio A" y "edificio a" cuentan como el mismo nombre. Incluye edificios ya desactivados a propósito</i>
    alt Existe y está activo
        Modelo-->>Ctrl: { success:false, message:'Ya existe un edificio activo con ese nombre' }
    else Existe pero está desactivado (activo=false)
        Modelo->>BD: UPDATE edificios SET activo=true, nombre, clave, pisos, descripcion, ubicacion WHERE id_edificio=?<br/><i>└ "crear" con un nombre ya usado NO crea fila nueva, reactiva la vieja: conserva su historial de oficinas/espacios ligados por FK a ese id_edificio</i>
        Modelo-->>Ctrl: { success:true, message:'Edificio reactivado correctamente' }
    else No existe
        Modelo->>BD: INSERT INTO edificios (...) RETURNING id_edificio<br/><i>└ RETURNING le pide a Postgres que devuelva, en la misma ida, el id que le tocó a la fila recién creada (el SERIAL se genera solo) — así no hace falta una segunda consulta aparte para saber qué id quedó</i>
        Modelo-->>Ctrl: { success:true, id }
    end
    end
    Ctrl-->>JS: JSON
    JS-->>Admin: toastr + cierra modal + refresca lista
```

### 7.2 Admin edita un edificio

```mermaid
sequenceDiagram
    actor Admin
    participant JS as script_edificios.js
    participant Ctrl as controller_edificios.php
    participant Val as services/EdificioService.php
    participant Modelo as model_edificios.php
    participant BD as PostgreSQL

    Admin->>JS: Abre "Editar" sobre un edificio
    JS->>Ctrl: POST action=2 (getEdificio) { id_edificio }
    Ctrl-->>JS: datos actuales
    JS-->>Admin: precarga el modal

    Admin->>JS: Modifica y guarda
    JS->>Ctrl: POST action=4 (updateEdificio) { id_edificio, nombre_edificio, clave_edificio, num_pisos, descripcion, ubicacion_referencia }
    Ctrl->>Val: EdificioService::validateEdificio($_POST)<br/><i>└ mismas reglas que al crear (7.1): nombre, clave y número de pisos válidos</i>
    Val-->>Ctrl: array de errores, vacío si todo bien
    alt Hay errores de formato
        Ctrl-->>JS: { success:false, message: primer error, errores: {...} }
    else Formato correcto
    Ctrl->>Modelo: updateEdificio(...)
    Modelo->>BD: UPDATE edificios SET ... WHERE id_edificio = ?<br/><i>└ a diferencia de crear, aquí NO se revisa nombre duplicado — solo la constraint UNIQUE de Postgres protege</i>
    Modelo-->>Ctrl: { success: filas_afectadas > 0 }
    end
    Ctrl-->>JS: JSON
    JS-->>Admin: toastr + cierra modal + refresca lista
```

### 7.3 Admin elimina (desactiva) un edificio, en cascada

```mermaid
sequenceDiagram
    actor Admin
    participant JS as script_edificios.js
    participant Ctrl as controller_edificios.php
    participant Modelo as model_edificios.php
    participant BD as PostgreSQL

    Admin->>JS: Clic en "Eliminar" sobre un edificio
    JS-->>Admin: bootbox.confirm('¿Eliminar? Esto desactiva también sus oficinas y espacios')
    Admin->>JS: Confirma
    JS->>Ctrl: POST action=5 (deleteEdificio) { id_edificio }
    Ctrl->>Modelo: deleteEdificio(id_edificio)<br/><i>└ nunca corre DELETE: desactiva en cascada edificio→oficinas→espacios, sin revisar si tenían asignaciones activas (a diferencia de deleteEspacio, ver 9.3)</i>
    Modelo->>BD: UPDATE espacios SET activo=false WHERE id_edificio=?<br/><i>└ primero los espacios, porque cuelgan tanto de edificio como de oficina</i>
    Modelo->>BD: UPDATE oficinas SET activo=false WHERE id_edificio=?
    Modelo->>BD: UPDATE edificios SET activo=false WHERE id_edificio=?
    Modelo-->>Ctrl: { success: filas_afectadas > 0 }
    Ctrl-->>JS: JSON
    JS-->>Admin: toastr + refresca lista
```

---

## 8. Módulo Oficinas

### 8.1 Admin crea una oficina (upsert por código)

```mermaid
sequenceDiagram
    actor Admin
    participant JS as script_oficinas.js
    participant Ctrl as controller_oficinas.php
    participant Val as services/OficinaService.php
    participant Modelo as model_oficinas.php
    participant BD as PostgreSQL

    Admin->>JS: Llena "Nueva oficina" y guarda
    JS->>JS: valida codigo_oficina, nombre_oficina, id_edificio no vacíos
    JS->>Ctrl: POST action=3 (saveOficina) { id_edificio, codigo_oficina, nombre_oficina, piso, capacidad, descripcion, responsable, telefono_oficina, tiene_proyector, tiene_internet, tiene_ac, equipamiento_otro }
    Note right of Ctrl: el controller parsea los booleanos con filter_var(FILTER_VALIDATE_BOOLEAN)<br/><i>└ "true"/"1"/"on" que llegan como texto desde el form se normalizan antes de tocar el modelo</i>

    Ctrl->>Val: OficinaService::validateOficina($_POST)<br/><i>└ revisa que id_edificio sea numérico, código y nombre no vacíos, y piso/capacidad sean números — es validación nueva, antes saveOficina no revisaba nada de formato, solo insertaba directo</i>
    Val-->>Ctrl: array de errores, vacío si todo bien
    alt Hay errores de formato
        Ctrl-->>JS: { success:false, message: primer error, errores: {...} }
    else Formato correcto
    Ctrl->>Modelo: saveOficina(...)
    Modelo->>BD: INSERT INTO oficinas (...) ON CONFLICT (codigo_oficina) DO UPDATE SET ... , activo=true<br/><i>└ upsert: si el código ya existe (incluso desactivado), lo actualiza y reactiva en la misma sentencia — a diferencia de edificios, aquí no hace falta un SELECT previo + decisión en PHP, mismo resultado con una sola sentencia</i>
    BD-->>Modelo: id_oficina (nuevo o el que ya existía)
    Modelo-->>Ctrl: { success:true, id }
    end
    Ctrl-->>JS: JSON
    JS-->>Admin: toastr + cierra modal + refresca lista
```

### 8.2 Admin edita una oficina

```mermaid
sequenceDiagram
    actor Admin
    participant JS as script_oficinas.js
    participant Ctrl as controller_oficinas.php
    participant Val as services/OficinaService.php
    participant Modelo as model_oficinas.php
    participant BD as PostgreSQL

    Admin->>JS: Clic en el lápiz de "Editar" sobre una oficina
    JS->>Ctrl: POST action=2 (getOficina) { id_oficina }
    Ctrl->>Modelo: getOficina(id)
    Modelo->>BD: SELECT o.*, ed.nombre_edificio, ed.clave_edificio FROM oficinas o JOIN edificios ed WHERE o.id_oficina = ?<br/><i>└ "o.*" trae TODAS las columnas de oficinas — el JOIN con edificios agrega, además, el nombre del edificio al que pertenece (que oficinas no guarda directamente, solo su id_edificio)</i>
    BD-->>Modelo: fila completa
    Modelo-->>Ctrl: fila
    Ctrl-->>JS: JSON
    JS-->>Admin: precarga TODOS los campos del modal (código, nombre, piso, capacidad, descripción, responsable, teléfono, checkboxes, edificio) y lo abre en modo "Editar Oficina"<br/><i>└ es el mismo modal y el mismo botón "Guardar" para crear y editar</i>

    Admin->>JS: Modifica campos (incluida la capacidad) y da clic en Guardar<br/><i>└ subir la capacidad NO revalida cuántos espacios ya tiene la oficina — ese límite solo se aplica al crear un espacio nuevo (ver 9.1), no retroactivamente aquí</i>
    JS->>JS: id_oficina_edit tiene valor → action=4 (no 3)<br/><i>└ el mismo botón "Guardar" decide crear o editar según si el modal ya traía un id cargado</i>
    JS->>Ctrl: POST action=4 (updateOficina) { id_oficina, id_edificio, codigo_oficina, nombre_oficina, piso, capacidad, descripcion, responsable, telefono_oficina, tiene_proyector, tiene_internet, tiene_ac, equipamiento_otro }
    Ctrl->>Val: OficinaService::validateOficina($_POST)<br/><i>└ mismas reglas que al crear (8.1)</i>
    Val-->>Ctrl: array de errores, vacío si todo bien
    alt Hay errores de formato
        Ctrl-->>JS: { success:false, message: primer error, errores: {...} }
    else Formato correcto
    Ctrl->>Modelo: updateOficina(...)
    Modelo->>BD: UPDATE oficinas SET id_edificio=, codigo_oficina=, nombre_oficina=, piso=, capacidad=, descripcion=, responsable=, telefono_oficina=, tiene_proyector=, tiene_internet=, tiene_ac=, equipamiento_otro=, updated_at=NOW() WHERE id_oficina = ?<br/><i>└ a diferencia de saveOficina, aquí NO hay ON CONFLICT: si cambias el código a uno que ya existe en otra oficina, truena por la constraint UNIQUE</i>
    Modelo-->>Ctrl: { success: filas_afectadas > 0 }
    end
    Ctrl-->>JS: JSON
    alt success:true
        JS-->>Admin: toastr "Oficina actualizada" + cierra modal + refresca lista agrupada
    else success:false
        JS-->>Admin: toastr "Error al guardar oficina"
    end
```

### 8.3 Admin elimina (desactiva) una oficina, en cascada

```mermaid
sequenceDiagram
    actor Admin
    participant JS as script_oficinas.js
    participant Ctrl as controller_oficinas.php
    participant Modelo as model_oficinas.php
    participant BD as PostgreSQL

    Admin->>JS: Clic en "Eliminar" sobre una oficina
    JS-->>Admin: confirm() nativo del navegador "¿Eliminar la oficina X? Esto solo la desactivará."
    Admin->>JS: Acepta
    JS->>Ctrl: POST action=5 (deleteOficina) { id_oficina }
    Ctrl->>Modelo: deleteOficina(id_oficina)<br/><i>└ a diferencia de deleteEspacio (9.3), aquí NO se cancelan asignaciones ni solicitudes activas — si un espacio de esta oficina tenía una asignación vigente, sigue "aprobada" en la BD aunque ya no aparezca en ninguna lista</i>
    Modelo->>BD: UPDATE espacios SET activo=false WHERE id_oficina=?<br/><i>└ igual que en edificios: primero se desactivan los espacios que cuelgan de esta oficina</i>
    Modelo->>BD: UPDATE oficinas SET activo=false WHERE id_oficina=?
    Modelo-->>Ctrl: { success: filas_afectadas > 0 }
    Ctrl-->>JS: JSON
    JS-->>Admin: toastr + refresca lista
```

---

## 9. Módulo Espacios

### 9.1 Crear un espacio (con validaciones de negocio)

```mermaid
sequenceDiagram
    actor Admin
    participant JS as script_espacios.js
    participant Ctrl as controller_espacios.php
    participant Val as services/EspacioService.php
    participant Modelo as model_espacios.php
    participant BD as PostgreSQL

    Admin->>JS: Llena "Nuevo espacio" y guarda
    JS->>Ctrl: POST action=3 (saveEspacio) { id_edificio, id_oficina, codigo_espacio, nombre_espacio, piso, capacidad, tipo_espacio, estado_actual, ... }
    Note right of Ctrl: espacios.php NO exige rol admin — cualquier rol autenticado puede entrar a este módulo

    Ctrl->>Val: EspacioService::validateEspacio($_POST)<br/><i>└ revisa que id_edificio/id_oficina sean números, código/nombre no vacíos, piso/capacidad numéricos, Y que tipo_espacio/estado_actual sean valores reales — no cualquier texto. Las listas permitidas se sacaron directo de los ENUM de Postgres: tipo_espacio_enum tiene 7 valores fijos (cubiculo, aula, laboratorio, auditorio, sala_reuniones, biblioteca, otro) y estado_espacio tiene 4 (disponible, ocupado, mantenimiento, reservado)</i>
    Val-->>Ctrl: array de errores, vacío si todo bien
    alt Hay errores de formato
        Ctrl-->>JS: { success:false, error: primer error, errores: {...} }<br/><i>└ antes de este cambio, un valor de tipo_espacio inválido no se detectaba aquí — se rechazaba hasta el INSERT, con un mensaje de error crudo de Postgres en vez de uno claro</i>
    else Formato correcto
    Ctrl->>Modelo: saveEspacio(...)
    Modelo->>BD: SELECT capacidad, COUNT(*) espacios activos de esa oficina<br/><i>└ COUNT(*) cuenta cuántos espacios ya existen en esa oficina — "capacidad" es el límite máximo que se le configuró a la oficina misma (ver 8.1/8.2)</i>
    Modelo->>Modelo: ¿total >= capacidad de la oficina?<br/><i>└ una oficina física tiene un límite real de escritorios/cubículos: no se puede meter un espacio de más</i>
    alt Oficina llena
        Modelo-->>Ctrl: { success:false, error:'La oficina ya alcanzó su capacidad máxima de N' }
    else Hay lugar
        Modelo->>BD: SELECT 1 WHERE id_oficina=? AND UPPER(nombre_espacio)=UPPER(?) AND activo=true<br/><i>└ UPPER(...) = UPPER(...) compara ignorando mayúsculas/minúsculas: "cubículo 1" y "CUBÍCULO 1" cuentan como el mismo nombre duplicado</i>
        alt Nombre duplicado en la misma oficina
            Modelo-->>Ctrl: { success:false, error:'Ya existe un espacio con ese nombre en esta oficina' }
        else Nombre libre
            Modelo->>Modelo: mb_strtoupper(nombre)<br/><i>└ los nombres de espacio se normalizan a mayúsculas para que la comparación anterior sea consistente</i>
            Modelo->>BD: INSERT INTO espacios (...) RETURNING id_espacio<br/><i>└ RETURNING trae de vuelta el id nuevo en la misma consulta (ver detalle en 7.1)</i>
            Modelo-->>Ctrl: { success:true, id }
        end
    end
    end
    Ctrl-->>JS: JSON
    JS-->>Admin: toastr + refresca tabla
```

### 9.2 Editar un espacio

```mermaid
sequenceDiagram
    actor Admin
    participant JS as script_espacios.js
    participant Ctrl as controller_espacios.php
    participant Val as services/EspacioService.php
    participant Modelo as model_espacios.php
    participant BD as PostgreSQL

    Admin->>JS: Abre "Editar" sobre un espacio
    JS->>Ctrl: POST action=2 (getEspacio) { id_espacio }
    Ctrl-->>JS: SELECT e.*, nombre_edificio, nombre_oficina WHERE id_espacio=?
    JS-->>Admin: precarga el modal

    Admin->>JS: Modifica y guarda (puede mover el espacio a otra oficina, o ponerle estado 'disponible' aunque tenga asignación vigente)
    JS->>Ctrl: POST action=4 (updateEspacio) { id_espacio, id_edificio, id_oficina, codigo_espacio, nombre_espacio, piso, capacidad, tipo_espacio, estado_actual, ... }
    Ctrl->>Val: EspacioService::validateEspacio($_POST)<br/><i>└ mismas reglas que al crear (9.1), incluida la whitelist de tipo_espacio/estado_actual</i>
    Val-->>Ctrl: array de errores, vacío si todo bien
    alt Hay errores de formato
        Ctrl-->>JS: { success:false, error: primer error, errores: {...} }
    else Formato correcto
    Ctrl->>Modelo: updateEspacio(...)
    Modelo->>BD: UPDATE espacios SET ... WHERE id_espacio = ?<br/><i>└ a diferencia de crear, aquí NO se vuelve a revisar capacidad de oficina ni nombre duplicado — el estado_visual que ve el usuario se recalcula aparte a partir de las asignaciones, así que un desajuste aquí no se nota en pantalla</i>
    Modelo-->>Ctrl: { success: filas_afectadas > 0 }
    end
    Ctrl-->>JS: JSON
    JS-->>Admin: toastr + refresca tabla
```

### 9.3 Eliminar (desactivar) un espacio

```mermaid
sequenceDiagram
    actor Admin
    participant JS as script_espacios.js
    participant Ctrl as controller_espacios.php
    participant Modelo as model_espacios.php
    participant BD as PostgreSQL

    Admin->>JS: Clic en "Eliminar" sobre un espacio
    JS-->>Admin: bootbox.confirm('¿Eliminar este espacio?')
    Admin->>JS: Confirma
    JS->>Ctrl: POST action=5 (deleteEspacio) { id_espacio }
    Ctrl->>Modelo: deleteEspacio(id_espacio)<br/><i>└ este es el soft-delete "más cuidadoso" de los tres — a diferencia de deleteEdificio/deleteOficina (que desactivan en cascada sin tocar nada más), aquí sí se cancela explícitamente lo activo/pendiente</i>
    Modelo->>BD: UPDATE asignaciones_espacios SET estado_asignacion='cancelado' WHERE id_espacio=? AND estado_asignacion='aprobado'<br/><i>└ a diferencia de eliminar edificio/oficina, aquí SÍ se cancela la asignación activa antes de desaparecer el espacio</i>
    Modelo->>BD: UPDATE solicitudes_espacios SET estado='cancelado' WHERE id_espacio_solicitado=? AND estado IN ('pendiente','en_revision')<br/><i>└ también se cancelan las solicitudes en trámite: ya no tiene sentido aprobarlas para un espacio que va a desaparecer</i>
    Modelo->>BD: UPDATE espacios SET activo=false WHERE id_espacio=?
    Modelo-->>Ctrl: { success: filas_afectadas > 0 }
    Ctrl-->>JS: JSON
    JS-->>Admin: toastr + refresca tabla
```

---

## 10. Módulo Solicitudes

### 10.1 Un alumno crea una solicitud

```mermaid
sequenceDiagram
    actor Alumno
    participant JS as script_solicitudes.js
    participant Ctrl as controller_solicitudes.php
    participant Modelo as model_solicitudes.php
    participant BD as PostgreSQL
    participant Mail as services/auth_mailer.php

    Alumno->>JS: Llena "Solicitar espacio" (tipo, espacio, periodo, fechas, motivo) y envía
    JS->>Ctrl: POST action=1 (saveSolicitud)
    Ctrl->>Modelo: saveSolicitud($_SESSION['id_usuario'], ...)<br/><i>└ el orden de validaciones es: límite académico → duplicados según el tipo → periodo habilitado → recién ahí se inserta (de más barato a más caro)</i>

    Modelo->>Modelo: ¿tipo es nueva_asignacion o renovacion?
    opt Sí
        Modelo->>BD: calcula fecha límite académica según nivel (Especialidad=2, Maestría=7, Doctorado=10 periodos)
        alt Límite académico ya venció
            Modelo-->>Ctrl: { success:false, message:'Tu límite académico venció el ...' }
        end
    end

    opt tipo === nueva_asignacion
        Modelo->>BD: ¿ya tiene una asignación aprobada vigente?
        alt Ya tiene espacio activo
            Modelo-->>Ctrl: { success:false, message:'Ya tienes un espacio asignado activo' }
        else No tiene
            Modelo->>BD: ¿ya tiene una solicitud pendiente para ese mismo espacio?<br/><i>└ evita duplicar la solicitud si el alumno le dio doble clic al botón</i>
            alt Ya hay una pendiente
                Modelo-->>Ctrl: { success:false, message:'Ya tienes una solicitud pendiente para ese espacio' }
            end
        end
    end
    opt tipo === renovacion o cancelacion
        Modelo->>BD: ¿ya hay una solicitud del mismo tipo pendiente para esa misma asignación de origen?
        alt Ya hay una duplicada
            Modelo-->>Ctrl: { success:false, message:'Ya tienes una solicitud de ese tipo pendiente' }
        end
    end

    opt tipo === nueva_asignacion o renovacion
        Modelo->>BD: SELECT id, fecha_fin FROM periodos WHERE id=periodo_elegido AND habilitado=true<br/><i>└ el alumno solo puede elegir un periodo que el admin haya activado a mano (ver 12.3) — no hay validación por fecha</i>
        alt Periodo no habilitado
            Modelo-->>Ctrl: { success:false, message:'Selecciona un periodo válido' }
        end
    end

    Modelo->>BD: INSERT INTO solicitudes_espacios (..., estado='pendiente', id_periodo) RETURNING id_solicitud<br/><i>└ mismo truco de RETURNING que en 7.1: obtiene el id de la solicitud recién creada sin una segunda consulta</i>
    Modelo->>BD: SELECT datos del alumno + espacio para el correo
    Modelo-->>Ctrl: { success:true, id, email_data:{...} }

    Ctrl-->>JS: json_encode(resultado) + flush()<br/><i>└ el correo se manda DESPUÉS de responder al navegador, para que el alumno no espere al servidor de correo — esta parte del truco (responder primero, correo después) sigue viviendo en el controlador, no se movió</i>
    Note over Ctrl,JS: La respuesta ya llegó — el alumno NO espera al correo
    JS-->>Alumno: modal "Solicitud enviada"<br/><i>└ queda en estado 'pendiente' — el resto pasa en 10.2/10.3</i>

    Ctrl->>Mail: auth_send_solicitud_recibida_email(emailData)<br/><i>└ antes, el controlador armaba el HTML del correo él mismo, línea por línea, con estilos incluidos — ahora solo le pasa los datos (nombre, tipo de trámite, espacio) y todo el diseño vive en un solo lugar reutilizable dentro de auth_mailer.php</i>
    Mail-->>Alumno: Correo de confirmación (en paralelo)
```

### 10.2 Admin acepta (aprueba) una solicitud

```mermaid
sequenceDiagram
    actor Admin
    participant JS as script_solicitudes.js
    participant Ctrl as controller_solicitudes.php
    participant Modelo as model_solicitudes.php
    participant BD as PostgreSQL
    participant Mail as services/auth_mailer.php

    Admin->>JS: Clic en el botón verde "Aprobar" de una fila pendiente
    JS-->>Admin: bootbox.confirm('¿Desea aprobar esta solicitud?')
    Admin->>JS: Confirma
    JS->>Ctrl: POST action=3 (updateEstado) { id_solicitud, estado:'aprobado', comentarios:'' }
    Note right of Ctrl: rol !== 'alumno' → pasa directo, sin el chequeo extra que sí aplica al alumno (ver 10.5)
    Ctrl->>Modelo: updateEstado(id, 'aprobado', $_SESSION['id_usuario'], '')

    Modelo->>BD: SELECT tipo_solicitud, id_espacio, id_asignacion_origen, fechas, id_usuario, id_periodo WHERE id_solicitud=?<br/><i>└ trae el estado de "antes" porque más abajo hace falta saber qué tipo era y si venía de un espacio</i>
    Modelo->>BD: UPDATE solicitudes_espacios SET estado='aprobado', revisado_por=admin, fecha_revision=NOW()<br/><i>└ "aprobar" no es solo cambiar un estado: según el tipo_solicitud dispara efectos completamente distintos</i>

    alt tipo_solicitud === nueva_asignacion
        Modelo->>BD: INSERT INTO asignaciones_espacios (usuario, espacio, aprobado_por, fechas, horario)<br/><i>└ aquí es donde de verdad "nace" la asignación — antes de esto solo existía la intención en solicitudes_espacios</i>
        Modelo->>BD: UPDATE espacios SET estado_actual='ocupado'
        Modelo->>BD: UPDATE solicitudes_espacios SET estado='cancelado' WHERE mismo alumno, otra solicitud nueva_asignacion pendiente<br/><i>└ si ya le diste un espacio, no tiene sentido dejarlo pidiendo otros en paralelo</i>
        Modelo->>BD: UPDATE solicitudes_espacios SET estado='cancelado' WHERE mismo espacio, OTRO alumno, pendiente<br/><i>└ el espacio ya se ocupó: se cancelan automáticamente quienes lo pedían también</i>
    else tipo_solicitud === renovacion
        Modelo->>BD: UPDATE asignaciones_espacios SET fecha_fin=nueva, estado_asignacion='aprobado', notif_prox_enviada=false<br/><i>└ notif_prox_enviada=false "reinicia" el aviso de vencimiento — si no se resetea, el sistema pensaría que ya avisó de este vencimiento y no mandaría el correo de recordatorio para la NUEVA fecha</i>
        Modelo->>BD: UPDATE espacios SET estado_actual='ocupado' (por si se había vencido)
        Modelo->>BD: marca la solicitud original de nueva_asignacion como 'vencido' y cancela renovaciones aprobadas anteriores del mismo espacio
    else tipo_solicitud === cancelacion
        Note over Modelo: "aprobar una cancelación" en realidad EJECUTA la cancelación<br/><i>└ estadoFinal se fuerza a 'cancelado', no queda como 'aprobado'</i>
        Modelo->>BD: UPDATE asignaciones_espacios SET estado_asignacion='cancelado'
        Modelo->>BD: UPDATE espacios SET estado_actual='disponible'
        Modelo->>BD: cancela la solicitud original de nueva_asignacion y las renovaciones del mismo espacio
    end

    opt tipo es nueva_asignacion o renovacion y traía un id_periodo
        Modelo->>BD: INSERT/UPDATE alumno_periodos SET asistio=true para ese periodo<br/><i>└ marca automáticamente el "Sí" del reporte de alumnos — el admin ya no necesita hacerlo aparte</i>
    end

    Modelo->>BD: SELECT correo del alumno + datos del espacio
    Modelo->>Mail: auth_send_email(alumno, 'Solicitud aprobada', html)
    Mail-->>Admin: (correo llega al alumno, no al admin)
    Modelo-->>Ctrl: { success:true }
    Ctrl-->>JS: JSON
    JS-->>Admin: toastr + refresca la lista
```

### 10.3 Admin cancela (rechaza) una solicitud pendiente

```mermaid
sequenceDiagram
    actor Admin
    participant JS as script_solicitudes.js
    participant Ctrl as controller_solicitudes.php
    participant Modelo as model_solicitudes.php
    participant BD as PostgreSQL
    participant Mail as services/auth_mailer.php

    Admin->>JS: Clic en el botón rojo "Cancelar" de una fila pendiente/en_revision
    JS-->>Admin: bootbox.confirm('¿Desea cancelar esta solicitud?')
    Admin->>JS: Confirma
    JS->>Ctrl: POST action=3 (updateEstado) { id_solicitud, estado:'cancelado', comentarios:'' }
    Ctrl->>Modelo: updateEstado(id, 'cancelado', admin, '')
    Modelo->>BD: SELECT estado, tipo_solicitud, id_espacio, id_usuario WHERE id_solicitud=?
    Modelo->>BD: UPDATE solicitudes_espacios SET estado='cancelado', revisado_por=admin, fecha_revision=NOW()
    Note over Modelo: estadoAnterior era 'pendiente' (no 'aprobado'), así que NO entra a revertir ninguna asignación<br/><i>└ nunca llegó a existir una asignación real: no hay nada que deshacer en asignaciones_espacios ni en espacios</i>
    Modelo->>BD: SELECT correo del alumno + datos del espacio
    Modelo->>Mail: auth_send_email(alumno, 'Solicitud rechazada', html + motivo si lo hay)
    Mail-->>Admin: (correo llega al alumno)
    Modelo-->>Ctrl: { success:true }
    Ctrl-->>JS: JSON
    JS-->>Admin: toastr + refresca lista
```

### 10.4 Admin cancela una solicitud que YA estaba aprobada (revierte la asignación)

```mermaid
sequenceDiagram
    actor Admin
    participant JS as script_solicitudes.js
    participant Ctrl as controller_solicitudes.php
    participant Modelo as model_solicitudes.php
    participant BD as PostgreSQL

    Admin->>JS: En una fila ya "Aprobada", clic en "Cancelar aprobación"
    JS-->>Admin: bootbox.confirm(...)
    Admin->>JS: Confirma
    JS->>Ctrl: POST action=3 (updateEstado) { id_solicitud, estado:'cancelado' }
    Ctrl->>Modelo: updateEstado(id, 'cancelado', admin, '')<br/><i>└ el MISMO botón "Cancelar" y la misma llamada hacen cosas distintas según si la solicitud ya estaba aprobada (10.4) o no (10.3) — el modelo decide mirando el estadoAnterior que leyó antes de sobreescribirlo</i>
    Modelo->>BD: SELECT estado, tipo_solicitud, id_espacio, id_usuario WHERE id_solicitud=?
    Modelo->>BD: UPDATE solicitudes_espacios SET estado='cancelado'

    alt estadoAnterior === 'aprobado' AND tipo === nueva_asignacion
        Modelo->>BD: UPDATE asignaciones_espacios SET estado_asignacion='cancelado' WHERE usuario Y espacio coinciden Y estaba 'aprobado'<br/><i>└ SÍ revierte la asignación real que se había creado en el diagrama 10.2 — esta es la diferencia clave con 10.3</i>
        Modelo->>BD: UPDATE espacios SET estado_actual='disponible'
        Modelo->>BD: UPDATE alumno_periodos SET asistio=false para el periodo vigente<br/><i>└ ya no tiene espacio: se le quita el "Sí" que se había puesto automáticamente al aprobar</i>
    else tipo === cancelacion
        Note over Modelo: una solicitud de "cancelación" rechazada/cancelada NO toca nada más<br/><i>└ el espacio original sigue ocupado exactamente igual que antes de pedir la cancelación</i>
    end
    Modelo-->>Ctrl: { success:true }
    Ctrl-->>JS: JSON
    JS-->>Admin: toastr + refresca lista
```

### 10.5 Un alumno retira su propia solicitud pendiente

```mermaid
sequenceDiagram
    actor Alumno
    participant JS as script_solicitudes.js
    participant Ctrl as controller_solicitudes.php
    participant Modelo as model_solicitudes.php
    participant BD as PostgreSQL

    Alumno->>JS: Clic en "Retirar" sobre su propia solicitud pendiente
    JS-->>Alumno: bootbox.confirm('¿Deseas retirar esta solicitud?')
    Alumno->>JS: Confirma
    JS->>Ctrl: POST action=3 (updateEstado) { id_solicitud, estado:'cancelado', comentarios:'Retirada por el solicitante' }

    Ctrl->>Ctrl: rol === 'alumno'<br/><i>└ el alumno pasa por un candado extra que el admin no tiene</i>
    alt estado enviado !== 'cancelado'
        Ctrl-->>JS: { success:false, message:'No autorizado' }<br/><i>└ un alumno JAMÁS puede mandar estado:'aprobado', aunque manipule el request a mano</i>
    else estado === 'cancelado'
        Ctrl->>Modelo: perteneceAlUsuario(id_solicitud, id_usuario_sesion, 'pendiente')
        Modelo->>BD: SELECT 1 WHERE id_solicitud=? AND id_usuario=? AND estado='pendiente'
        alt No es suya, o ya no está pendiente
            Modelo-->>Ctrl: false
            Ctrl-->>JS: { success:false, message:'Solo puedes retirar tus propias solicitudes pendientes' }
        else Sí es suya y sigue pendiente
            Ctrl->>Modelo: updateEstado(id, 'cancelado', id_usuario_sesion, comentarios)<br/><i>└ esta es la ÚNICA acción de updateEstado con una capa extra de permisos DENTRO del controlador — 10.2/10.3/10.4 las puede disparar cualquier rol distinto de alumno sin chequeo adicional</i>
            Modelo->>BD: UPDATE solicitudes_espacios SET estado='cancelado', revisado_por=el propio alumno
            Modelo-->>Ctrl: { success:true }
        end
    end
    Ctrl-->>JS: JSON
    JS-->>Alumno: toastr + refresca su lista
```

### 10.6 Aviso automático de fin de periodo (respaldo del cron, se dispara al cargar la página)

Este flujo no lo dispara nadie a propósito: pasa solo, "de pasada", cada vez que un alumno abre la pantalla donde se le muestra su nivel académico. Es un respaldo del cron (`scripts/procesar_vencimientos.php`) por si ese proceso automático no corrió ese día.

```mermaid
sequenceDiagram
    actor Alumno
    participant JS as JS de la vista
    participant Ctrl as controller_solicitudes.php
    participant Modelo as model_solicitudes.php
    participant BD as PostgreSQL
    participant Mail as services/auth_mailer.php

    Alumno->>JS: Abre cualquier pantalla que consulta su nivel académico
    JS->>Ctrl: POST action=6 (getNivelAcademico)

    Ctrl->>Modelo: getAvisosRenovacionGlobal()<br/><i>└ se revisa ANTES de limpiar asignaciones vencidas, para no depender solo del cron nocturno</i>
    Modelo->>BD: ¿el periodo activo o próximo termina hoy o mañana, y aún no se avisó?<br/><i>└ una columna aviso_fin_enviado evita mandar el mismo aviso dos veces</i>
    Modelo-->>Ctrl: lista de alumnos con espacio asignado (vacía si no aplica)

    Ctrl->>Modelo: limpiarAsignacionesVencidas()<br/><i>└ libera espacios cuya fecha_fin ya pasó, para que la pantalla que está por cargar ya muestre datos al día</i>
    Ctrl->>Modelo: getNivelAcademicoUsuario(id_usuario)
    Modelo-->>Ctrl: datos del alumno (nivel, fecha límite, periodo activo)

    Ctrl-->>JS: json_encode(datos) + flush()<br/><i>└ igual que en 10.1: la respuesta al navegador sale primero, los correos (si hay que mandar alguno) se mandan después, sin que el alumno tenga que esperar</i>
    Note over Ctrl,JS: La respuesta ya llegó al alumno que abrió la pantalla

    opt Sí hay avisos pendientes (de CUALQUIER alumno, no solo el que abrió la pantalla)
        loop por cada alumno con espacio asignado
            Ctrl->>Mail: auth_send_aviso_renovacion_email(aviso)<br/><i>└ igual que en 10.1, el controlador ya no arma el HTML — solo entrega los datos de cada alumno (nombre, espacio, fecha) y el diseño del correo vive en auth_mailer.php</i>
            Mail-->>Alumno: Correo "El periodo termina mañana, renueva tu espacio"
        end
    end
```

---

## 11. Módulo Asignaciones

### 11.1 Admin crea una asignación manual (directa, sin pasar por Solicitudes)

```mermaid
sequenceDiagram
    actor Admin
    participant JS as script_asignaciones.js
    participant Ctrl as controller_asignaciones.php
    participant Modelo as model_asignaciones.php
    participant BD as PostgreSQL
    participant Mail as services/auth_mailer.php

    Admin->>JS: Llena "Nueva asignación" (alumno, espacio, periodo, horario) y guarda
    JS->>Ctrl: POST action=3 (saveAsignacion) { id_usuario, id_espacio, id_aprobado_por, fecha_inicio, fecha_fin, horario_dias, hora_inicio, hora_fin, observaciones, id_periodo }
    Ctrl->>Modelo: saveAsignacion(...)
    Modelo->>BD: ¿el alumno ya tiene una asignación aprobada vigente?
    alt Ya tiene espacio activo
        Modelo-->>Ctrl: { success:false, message:'El alumno ya tiene un espacio asignado activo' }
    else No tiene
        Modelo->>BD: SELECT id FROM periodos WHERE id=? AND (activo OR proximo)<br/><i>└ acepta el periodo si es CUALQUIERA de los dos "vigentes" (el actual Enero-Julio, o el próximo Agosto-Diciembre) — no exige que sea específicamente uno de los dos</i>
        alt Periodo no válido
            Modelo-->>Ctrl: { success:false, message:'Selecciona un periodo válido' }
        else Periodo ok
            Modelo->>Modelo: calcularFechaFinPorNivel(id_usuario)<br/><i>└ ignora la fecha_fin que mandó el formulario y la recalcula server-side según nivel académico (Especialidad+1año, Maestría+3, Doctorado+5)</i>
            Modelo->>BD: INSERT INTO solicitudes_espacios (..., estado='aprobado', revisado_por=admin)<br/><i>└ es un atajo que SE SALTA el flujo Solicitud→Aprobación (módulo 10), pero deja el mismo rastro histórico que si hubiera pasado por ahí — el reporte no distingue si nació de una solicitud real o de este atajo</i>
            Modelo->>BD: INSERT INTO asignaciones_espacios (..., estado_asignacion='aprobado')
            Modelo->>BD: UPDATE espacios SET estado_actual='ocupado'
            Modelo->>BD: INSERT/UPDATE alumno_periodos SET asistio=true para el periodo elegido
            Modelo->>BD: SELECT correo del alumno
            Modelo->>Mail: auth_send_email(alumno, 'Espacio asignado', html)
            Modelo-->>Ctrl: { success:true, id }
        end
    end
    Ctrl-->>JS: JSON
    JS-->>Admin: toastr + refresca tabla
```

### 11.2 Admin cancela una asignación desde el módulo de Asignaciones

```mermaid
sequenceDiagram
    actor Admin
    participant JS as script_asignaciones.js
    participant Ctrl as controller_asignaciones.php
    participant Modelo as model_asignaciones.php
    participant BD as PostgreSQL

    Admin->>JS: Clic en "Cancelar" sobre una asignación activa
    JS-->>Admin: confirmación
    JS->>Ctrl: POST action=4 (updateEstado) { id_asignacion, estado:'cancelado' }
    Ctrl->>Modelo: updateEstado(id_asignacion, 'cancelado')
    Modelo->>BD: SELECT id_espacio, id_usuario WHERE id_asignacion=?
    Modelo->>BD: UPDATE asignaciones_espacios SET estado_asignacion='cancelado' WHERE id_asignacion=?
    alt estado === 'cancelado' y sí afectó una fila
        Modelo->>BD: UPDATE espacios SET estado_actual='disponible'
        Modelo->>BD: UPDATE solicitudes_espacios SET estado='cancelado' WHERE mismo usuario/espacio Y estado='aprobado'<br/><i>└ sincroniza la solicitud que originó esta asignación, para que no quede huérfana como "aprobada" en la otra pantalla</i>
        Modelo->>BD: UPDATE alumno_periodos SET asistio=false para el periodo vigente
    end
    Modelo-->>Ctrl: { success: filas_afectadas > 0 }
    Ctrl-->>JS: JSON
    JS-->>Admin: toastr + refresca tabla
```

---

## 12. Módulo Reporte de Alumnos

### 12.1 Admin cambia el estatus de un alumno

```mermaid
sequenceDiagram
    actor Admin
    participant JS as script_reporte_alumnos.js
    participant Ctrl as controller_reporte_alumnos.php
    participant Val as services/ReporteAlumnosService.php
    participant Modelo as model_reporte_alumnos.php
    participant BD as PostgreSQL

    Admin->>JS: Abre el modal de un alumno y cambia el dropdown de estatus<br/><i>└ el mismo modal edita 3 cosas independientes según el "modo" con el que se abrió (estatus, fecha_asignacion, fecha_llave) — cada modo manda una action distinta (14, 21, 15) y solo toca su propia columna</i>
    JS->>Ctrl: POST action=14 (updateReporteAlumno) { id_usuario, estatus_estudiante }

    Ctrl->>Val: ReporteAlumnosService::validateEstatus(estatus)<br/><i>└ whitelist fija: aunque el navegador mande cualquier texto, solo estos 7 valores se aceptan (Activo, Semipresencial, Estancia, Trabaja modalidad remota, Permiso, Baja, Graduado). Esta revisión vivía antes DENTRO del modelo — se movió aquí para que el modelo se quede solo con la consulta SQL</i>
    Val-->>Ctrl: array de errores, vacío si es válido
    alt Estatus no está en la whitelist
        Ctrl-->>JS: { success:false, error:'Estatus no válido', errores:{estatus_estudiante:'Estatus no válido.'} }
    else Válido
    Ctrl->>Modelo: updateReporteAlumno(...)
        Modelo->>BD: UPDATE usuarios SET estatus_estudiante = ? WHERE id_usuario = ?
        Modelo-->>Ctrl: { success:true }
    end
    Ctrl-->>JS: JSON
    JS-->>Admin: toastr + refresca solo esa fila
```

### 12.2 Admin captura el año de un periodo (columna Enero-Julio o Agosto-Diciembre)

```mermaid
sequenceDiagram
    actor Admin
    participant JS as script_reporte_alumnos.js
    participant Ctrl as controller_reporte_alumnos.php
    participant Val as services/ReporteAlumnosService.php
    participant Modelo as model_reporte_alumnos.php
    participant BD as PostgreSQL

    Admin->>JS: Escribe el año en la columna del periodo y guarda<br/><i>└ el nombre de la columna (Enero-Julio / Agosto-Diciembre) es fijo, aquí solo se captura A QUÉ AÑO corresponde ese periodo — capturar el año todavía no lo habilita para recibir solicitudes, eso es un paso aparte (ver 12.3)</i>
    JS->>Ctrl: POST action=17 (setPeriodoSlot) { slot:'activo'|'proximo', anio }

    Ctrl->>Val: ReporteAlumnosService::validatePeriodoSlot(anio)<br/><i>└ revisa que el año esté en un rango razonable (2020-2099) — antes esta revisión vivía dentro del modelo, mezclada con la lógica de guardar; ahora el modelo solo recibe un año ya garantizado válido</i>
    Val-->>Ctrl: array de errores, vacío si es válido
    alt Año fuera de rango
        Ctrl-->>JS: { success:false, error:'Año no válido', errores:{anio:'Año no válido.'} }
    else Año válido
    Ctrl->>Modelo: setPeriodoSlot(slot, anio)
    Modelo->>BD: ¿ya existe un periodo con ese nombre y año?
    alt Ya existe y no es este mismo slot, y ya terminó (fecha_fin en el pasado)
        Modelo-->>Ctrl: { success:false, error:'Ese periodo ya terminó y no se puede volver a usar' }
    else Se puede usar
        Modelo->>BD: INSERT o UPDATE en periodos con las fechas de inicio/fin calculadas según el año
        Modelo->>BD: libera ese slot de quien lo tuviera antes, y lo asigna al periodo elegido
        Modelo-->>Ctrl: { success:true }
    end
    end
    Ctrl-->>JS: JSON
    JS-->>Admin: toastr + refresca la columna
```

### 12.3 Admin activa/desactiva un periodo académico (habilita las solicitudes)

```mermaid
sequenceDiagram
    actor Admin
    participant JS as script_reporte_alumnos.js
    participant Ctrl as controller_reporte_alumnos.php
    participant Modelo as model_reporte_alumnos.php
    participant BD as PostgreSQL

    Admin->>JS: Clic en el switch "Activar periodo" (columna Enero-Julio o Agosto-Diciembre)<br/><i>└ habilitado=true es la ÚNICA condición real que revisa saveSolicitud (10.1) para dejar elegir ese periodo: este switch es, en la práctica, el interruptor general de "¿se pueden mandar solicitudes ahorita?"</i>
    JS->>Ctrl: POST action=22 (setPeriodoHabilitado) { slot:'activo'|'proximo', habilitado:1|0 }
    Ctrl->>Modelo: setPeriodoHabilitado(slot, habilitado)
    Modelo->>BD: UPDATE periodos SET habilitado=? WHERE [slot]=true RETURNING id<br/><i>└ [slot] no es un parámetro: es literalmente la columna 'activo' o 'proximo', decidida en PHP antes de armar el SQL — nunca llega texto de usuario ahí</i>
    alt No hay ningún periodo capturado en ese slot todavía
        BD-->>Modelo: 0 filas
        Modelo-->>Ctrl: { success:false, error:'Captura el año primero' }
    else Sí hay un periodo en ese slot
        opt Se está habilitando (no deshabilitando)
            Modelo->>BD: UPDATE periodos SET habilitado=false WHERE [otro_slot]=true AND habilitado=true<br/><i>└ solo puede haber UN periodo habilitado a la vez entre Enero-Julio y Agosto-Diciembre: activar uno apaga el otro automáticamente</i>
        end
        Modelo-->>Ctrl: { success:true }
    end
    Ctrl-->>JS: JSON
    JS-->>Admin: toastr + refresca el switch
```

---

## 13. Mapa completo del sistema

| Módulo | Controlador | Servicio(s) de validación | Modelo | ¿Requiere rol admin? |
|---|---|---|---|---|
| Login/Registro | `controller/signin/controller_login.php` | `services/RegistroValidationService.php` | `model/signin/model_login.php` | No (pre-sesión) |
| Inicio / Dashboard | `controller/inicio/controller_inicio.php` | — (solo lectura, nada que validar) | `model/inicio/model_inicio.php` | No — solo login |
| Espacios | `controller/espacios/controller_espacios.php` | `services/EspacioService.php` | `model/espacios/model_espacios.php` | No — solo login |
| Edificios | `controller/edificios/controller_edificios.php` | `services/EdificioService.php` | `model/edificios/model_edificios.php` | **Sí** |
| Oficinas | `controller/oficinas/controller_oficinas.php` | `services/OficinaService.php` | `model/oficinas/model_oficinas.php` | **Sí** |
| Solicitudes | `controller/solicitudes/controller_solicitudes.php` | — (las validaciones de este módulo dependen de la BD, se quedaron en el modelo) | `model/solicitudes/model_solicitudes.php` | No — interno diferencia por rol |
| Asignaciones | `controller/asignaciones/controller_asignaciones.php` | — (igual que Solicitudes) | `model/asignaciones/model_asignaciones.php` | No — solo login |
| Usuarios | `controller/usuarios/controller_usuarios.php` | `services/UsuarioService.php` | `model/usuarios/model_usuarios.php` | Mixto: gestión → **admin**, autoservicio → login |
| Reporte de Alumnos | `controller/reporte_alumnos/controller_reporte_alumnos.php` | `services/ReporteAlumnosService.php` | `model/reporte_alumnos/model_reporte_alumnos.php` | **Sí** |

Todos los módulos comparten además `services/Auth.php` (sesión/roles/CSRF) y `services/auth_mailer.php` (todo el diseño y envío de correos).

**La regla de oro de todo el sistema:**

```
Vista → (Auth) → Controlador → (Val, si aplica) → Modelo → BD → JSON → JS actualiza el DOM
```

Nunca al revés, y la Vista **nunca** debería hablar directo con la BD. La diferencia clave del servicio de validación (`Val`) es que **no habla con la BD**: solo revisa la forma de los datos que mandó el navegador. Si encuentra un error, el controlador corta ahí — el modelo, y por lo tanto la base de datos, nunca se enteran de esa solicitud fallida.

### ¿Por qué algunos módulos NO tienen servicio de validación?

Solicitudes y Asignaciones son los únicos módulos sin una clase `services/*Service.php` propia. No es un descuido: sus validaciones (¿ya tiene un espacio activo?, ¿el periodo está habilitado?, ¿su límite académico ya venció?) necesitan **consultar la base de datos para saber la respuesta** — no son revisiones de formato que se puedan hacer solo mirando el texto que llegó del formulario. Por eso se quedaron dentro del modelo, que es quien ya tiene la conexión abierta para consultar.
