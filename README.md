# Sistema de Gestión INAOE - Guía de Instalación

## 📋 Requisitos Previos

- PostgreSQL 12 o superior
- PHP 7.4 o superior
- Servidor web (Apache/Nginx)
- Extensiones PHP requeridas:
  - pgsql
  - mbstring
  - json

---

## 🚀 Instalación Rápida

### 1. Clonar o descargar el proyecto
```bash
cd /ruta/proyecto
```

### 2. Configurar la base de datos

#### 2.1 Crear base de datos
```sql
CREATE DATABASE inaoe_db;
```

#### 2.2 Ejecutar script principal
```bash
psql -U postgres -d inaoe_db -f database.sql
```

#### 2.3 Aplicar migración de oficinas
```bash
psql -U postgres -d inaoe_db -f migration_oficinas.sql
```

### 3. Configurar conexión a BD
Editar `model/db_connection.php`:
```php
$this->host = "localhost";
$this->port = "5432";
$this->dbname = "inaoe_db";
$this->user = "tu_usuario";
$this->password = "tu_password";
```

### 4. Configurar servidor web
Apuntar el DocumentRoot a la carpeta del proyecto.

---

## 👤 Credenciales por Defecto

- **Usuario**: admin@inaoep.mx
- **Contraseña**: Admin1234!

**⚠️ IMPORTANTE**: Cambiar la contraseña en producción.

---

## 📁 Estructura del Proyecto

```
├── model/                    # Modelos (lógica de datos)
│   ├── db_connection.php
│   ├── edificios/
│   ├── oficinas/            # ✨ NUEVO
│   ├── espacios/
│   ├── usuarios/
│   └── solicitudes/
├── controller/              # Controladores (lógica de negocio)
│   ├── edificios/
│   ├── oficinas/           # ✨ NUEVO
│   ├── espacios/
│   ├── usuarios/
│   └── solicitudes/
├── view/                    # Vistas (interfaz)
│   ├── oficinas/           # ✨ NUEVO
│   ├── edificios/
│   ├── espacios/
│   ├── usuarios/
│   └── solicitudes/
├── assets/                  # Recursos estáticos
│   ├── css/
│   ├── js/
│   └── jspdf/
├── database.sql            # Script principal de BD
├── migration_oficinas.sql  # ✨ Migración de oficinas
└── index.php               # Punto de entrada
```

---

## 🔑 Diagrama de Secuencia: Inicio de Sesión

Recorrido completo de una petición de login, capa por capa (MVC), con los nombres reales de archivos, clases y métodos del proyecto:

```mermaid
sequenceDiagram
    autonumber
    actor U as Usuario
    participant V as index.php<br/>(Vista: formulario)
    participant JS as script_login.js<br/>(Vista: lógica cliente)
    participant C as controller_login.php<br/>(Controlador: loginController)
    participant M as model_login.php<br/>(Modelo: clase login)
    participant B as Model.php<br/>(Modelo base abstracto)
    participant D as db_connection.php<br/>(DBconnection)
    participant PG as PostgreSQL

    Note over V: index.php es la vista principal: aquí vive<br/>el formulario que espera correo + contraseña
    loop Se repite mientras las credenciales no sean válidas
        U->>V: Escribe correo + contraseña<br/>y da clic en "ENTRAR"
        V->>JS: Evento submit de #login-form
        activate JS
        JS->>JS: event.preventDefault()<br/>valida que ambos campos no estén vacíos
        Note right of JS: Si algún campo está vacío, ni siquiera<br/>se manda la petición — se avisa aquí mismo
        JS->>C: POST controller/signin/controller_login.php<br/>{action:1, username, password}
        deactivate JS
        activate C
        C->>C: $_POST["action"]==1 → $obj->loginUser()
        C->>M: new login()<br/>$login->loginUser($username, $password)
        activate M
        M->>M: session_start()<br/>normaliza correo (trim + strtolower)
        M->>B: $this->queryParams(SQL, [correo])
        activate B
        B->>D: $this->db()->queryParams(SQL, params)
        activate D
        D->>PG: pg_query_params()<br/>SELECT u.*, r.nombre AS rol<br/>FROM usuarios u JOIN roles r<br/>WHERE LOWER(correo_institucional)=$1
        activate PG
        PG-->>D: fila de usuario + rol (o vacío)
        deactivate PG
        D-->>B: resultado (resource)
        deactivate D
        B-->>M: resultado (resource)
        deactivate B

        Note over M: Validaciones en cascada<br/>(cualquiera detiene el flujo)
        M->>M: pg_fetch_assoc(resultado)
        M->>M: password_verify(password, hash)
        M->>M: revisa email_verificado_at

        alt Credenciales válidas y cuenta verificada
            M->>M: $_SESSION[id_usuario, username,<br/>name, rol, id_rol] = ...
            Note right of M: Aquí nace la sesión: estos 5 datos<br/>son los que todo el resto del sistema va a leer
            M->>B: $this->query(UPDATE ultimo_acceso)
            B->>D: db()->query(SQL)
            D->>PG: pg_query() UPDATE usuarios<br/>SET ultimo_acceso = NOW()
            PG-->>D: OK
            M-->>C: json_encode({success:true, rol})
        else Usuario no existe / password incorrecta /<br/>correo no verificado
            M-->>C: json_encode({success:false, code, message})
            Note right of M: Cualquiera de las 3 validaciones que falle<br/>corta el flujo aquí — no se crea sesión
        end
        deactivate M

        C-->>JS: echo $data (JSON) — respuesta HTTP
        deactivate C
        activate JS
        break response.success === true
            JS->>V: location.href = "view/home/home.php"
            Note left of V: Login correcto → entra al Dashboard,<br/>el ciclo de intentos termina aquí
        end
        JS->>U: bootbox.alert(response.message)
        Note left of U: Login falló → el formulario se queda visible<br/>viendo el motivo exacto, y el ciclo se repite
        deactivate JS
    end
```

### Paso a paso

1. **Usuario** llena correo/contraseña en `index.php` y da clic en "ENTRAR" (`<button type="submit">`).
2. **`script_login.js`** intercepta el `submit` de `#login-form` y llama `event.preventDefault()` para evitar el recargo de página; la petición se manda por AJAX.
3. jQuery hace **POST** a `controller/signin/controller_login.php` con `{action:1, username, password}`. El `action` es lo que este controlador usa para decidir qué método ejecutar (no hay rutas separadas).
4. En `controller_login.php`, el bloque `if ($_POST["action"]==1)` llama `$obj->loginUser()` sobre la instancia de `loginController`.
5. `loginController::loginUser()` crea `new login()` (clase modelo en `model_login.php`) y delega, pasando los datos sin lógica de negocio.
6. `login::loginUser()` arranca `session_start()` y normaliza el correo (`trim` + `strtolower`).
7. Llama `$this->queryParams(sql, params)`, heredado de la clase abstracta `Model` (`model/Model.php`).
8. `Model::db()` crea/reutiliza un `DBconnection` (lazy) y delega el query a `DBconnection::queryParams()`.
9. `db_connection.php` ejecuta `pg_query_params($conn, $sql, $params)` — el uso de parámetros (`$1`) evita inyección SQL.
10. El resultado sube por las mismas capas: `PostgreSQL → DBconnection → Model.php → login`.
11. El modelo valida en cascada con `pg_fetch_assoc()`: ¿existe la fila?, ¿coincide `password_verify()`?, ¿está `email_verificado_at` seteado? La primera que falle corta el flujo.
12. Si todo pasa: se llenan las claves de `$_SESSION` (`id_usuario`, `username`, `name`, `rol`, `id_rol`), se actualiza `ultimo_acceso`, y regresa `json_encode(['success'=>true,'rol'=>...])`.
13. `loginController::loginUser()` hace `echo $data` — ese `echo` es el cuerpo de la respuesta HTTP.
14. En `script_login.js`, si `response.success` es verdadero: `location.href = "view/home/home.php"` (termina el ciclo). Si es falso: `bootbox.alert(response.message)` muestra el motivo exacto y **el formulario se vuelve a mostrar** — el usuario repite desde el paso 1 tantas veces como sea necesario.

### Bifurcaciones de error

| Código | Dónde ocurre | Qué significa |
|---|---|---|
| `USER_NOT_FOUND` | Paso 11, antes de revisar password | No existe ninguna fila con ese correo en `usuarios` |
| `INVALID_PASSWORD` | Paso 11 | `password_verify()` falla contra el `password_hash` guardado |
| `EMAIL_NOT_VERIFIED` | Paso 11 | `email_verificado_at` está vacío (cuenta nunca activada por correo) |
| `success: true` | Paso 12 | Única rama que llena `$_SESSION` y permite pasar a vistas protegidas |

> `Auth::bootstrap()` (en `services/Auth.php`) es lo que valida la sesión en cada página protegida en peticiones *posteriores* al login — no aparece en este diagrama porque no ocurre durante el login mismo.

---

## 🎯 Características Principales

### ✅ Gestión de Edificios
- Crear, editar y desactivar edificios
- Asignar pisos y ubicación
- Ver espacios por edificio

### ✅ Gestión de Oficinas (NUEVO)
- Crear oficinas dentro de edificios
- Asignar responsables y contactos
- Vincular espacios a oficinas
- Organización jerárquica: Edificio → Oficina → Espacio

### ✅ Gestión de Espacios
- Cubículos, aulas, laboratorios, etc.
- Estados: disponible, ocupado, mantenimiento, reservado
- Equipamiento: proyector, AC, internet
- **Ahora vinculados a oficinas**

### ✅ Gestión de Usuarios
- Roles: admin, alumno, tutor, comité
- Programas académicos
- **NUEVO**: Campos para estudiantes:
  - Nivel académico
  - Fecha de ingreso
  - Semestre actual
  - Tutor asignado

### ✅ Sistema de Solicitudes
- Nueva asignación de espacio
- Renovación de asignación
- Cambio de espacio
- Cancelación
- **Los alumnos pueden crear solicitudes**

### ✅ Sistema de Asignaciones
- Asignar espacios a usuarios
- Definir horarios y días
- Códigos de acceso
- Aprobaciones

---

## 🔐 Roles y Permisos

| Rol       | Permisos                                      |
|-----------|-----------------------------------------------|
| **Admin** | Acceso completo al sistema                   |
| **Alumno**| Crear solicitudes, ver sus asignaciones      |
| **Tutor** | Ver información de alumnos asignados         |
| **Comité**| Aprobar/rechazar solicitudes (configurable) |

---

## 📊 Flujo de Trabajo

### Para Administradores

1. **Configurar estructura**
   - Crear edificios
   - Crear oficinas en cada edificio
   - Crear espacios en cada oficina

2. **Gestionar usuarios**
   - Registrar usuarios (admin, alumnos, tutores)
   - Asignar programas y tutores a alumnos
   - Configurar datos académicos

3. **Aprobar solicitudes**
   - Revisar solicitudes pendientes
   - Aprobar o rechazar con comentarios
   - Sistema crea asignaciones automáticamente

### Para Alumnos

1. **Iniciar sesión**
2. **Solicitar espacio**
   - Seleccionar tipo de solicitud
   - Elegir espacio disponible
   - Especificar fechas y horarios
   - Justificar motivo
3. **Esperar aprobación**
4. **Ver espacios asignados**

---

## 🛠️ Tareas Pendientes

### Alta Prioridad
- [ ] Actualizar menú lateral (sidebar) con enlace a Oficinas
- [ ] Modificar formulario de usuarios para incluir campos de estudiante
- [ ] Actualizar formulario de espacios con selector de oficinas
- [ ] Definir cambios en "Equipamiento" según requerimientos

### Media Prioridad
- [ ] Agregar validaciones JavaScript para nuevos campos
- [ ] Implementar notificaciones en tiempo real
- [ ] Agregar exportación de reportes en PDF/Excel

### Baja Prioridad
- [ ] Dashboard con estadísticas
- [ ] Sistema de notificaciones por correo
- [ ] Historial de cambios por entidad

---

## 🐛 Solución de Problemas

### Error de conexión a BD
```
Verificar: model/db_connection.php
- Host correcto
- Puerto correcto (5432 por defecto)
- Credenciales válidas
- Base de datos existe
```

### No se ven las oficinas
```
Verificar:
- Migración aplicada: migration_oficinas.sql
- Permisos de BD correctos
- Tablas creadas: SELECT * FROM oficinas;
```

### Error al crear espacio
```
Verificar:
- Oficina existe y está activa
- Código único del espacio
- Todos los campos requeridos completados
```

---

## 📞 Soporte

Para reportar problemas o solicitar funcionalidades:
1. Revisar documentación: `CAMBIOS_REALIZADOS.md`
2. Verificar logs del servidor web
3. Revisar logs de PostgreSQL

---

## 📝 Changelog

### v2.0.0 (12 de marzo de 2026)
- ✨ Sistema de gestión de oficinas
- ✨ Vinculación espacios → oficinas
- ✨ Campos adicionales para estudiantes
- ✨ Permisos para alumnos en solicitudes
- 🔧 Mejoras en estructura de BD
- 📚 Documentación completa

### v1.0.0
- Sistema base de edificios y espacios
- Gestión de usuarios
- Sistema de solicitudes y asignaciones

---

**Desarrollado para INAOE** 🎓
