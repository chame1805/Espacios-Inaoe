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
