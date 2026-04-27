# 🚀 Sistema de Gestión INAOE - Guía de Instalación y Ejecución

## 📋 Requisitos Previos

### Software necesario:
- **PostgreSQL 15** (con base de datos configurada)
- **XAMPP** (para PHP con OpenSSL y extensiones PostgreSQL)

---

## 🔧 Configuración Paso a Paso

### 1. **Configurar PostgreSQL**

#### 1.1 Verificar que PostgreSQL esté corriendo:
- Abrir **Servicios de Windows** (`services.msc`)
- Buscar `postgresql-x64-15`
- Verificar que esté **"En ejecución"** en el puerto **5432**

#### 1.2 Crear la base de datos:
```sql
-- Conectarse como usuario postgres y ejecutar:
CREATE DATABASE areas_liberacion;
```

#### 1.3 Configurar contraseña de usuario postgres:
- Si no recuerdas la contraseña, resetéala desde **pgAdmin** o línea de comandos
- La contraseña debe ser: `nueva_password` (o cambiarla en el archivo .env)

---

### 2. **Configurar XAMPP y PHP**

#### 2.1 Instalar XAMPP:
- Descargar desde: https://www.apachefriends.org/download.html
- Instalar **solo PHP** (no necesitas Apache ni MySQL)

#### 2.2 Configurar PATH del sistema:
1. Presionar `Windows + R` → Escribir `sysdm.cpl` → Enter
2. Ir a "**Opciones avanzadas**" → "**Variables de entorno**"
3. En "**Variables del sistema**" buscar `Path` → "**Editar**"
4. Agregar: `C:\xampp\php`
5. **Mover esta entrada ARRIBA** de todas las demás
6. **Aceptar → Aceptar → Aceptar**

#### 2.3 Verificar que XAMPP esté configurado:
Abrir **PowerShell** y ejecutar:
```powershell
php -v
# Debe mostrar: PHP 8.2.x (y ruta de XAMPP)

php -m | findstr "openssl pgsql"
# Debe mostrar: openssl, pdo_pgsql, pgsql
```

---

### 3. **Configurar la Base de Datos**

#### 3.1 Ejecutar scripts de base de datos:
```bash
# Navegar a la carpeta del proyecto
cd "ruta/del/proyecto"

# Ejecutar script principal
"C:\Program Files\PostgreSQL\15\bin\psql.exe" -U postgres -d areas_liberacion -f database.sql

# Ejecutar migración de oficinas
"C:\Program Files\PostgreSQL\15\bin\psql.exe" -U postgres -d areas_liberacion -f migration_oficinas.sql
```

#### 3.2 Verificar que las tablas se crearon:
El script debe crear estas tablas principales:
- `usuarios` (con el usuario admin)
- `roles`
- `edificios`
- `oficinas`
- `espacios`
- Y otras tablas del sistema

---

### 4. **Configurar Gmail para Envío de Correos**

#### 4.1 Preparar cuenta Gmail:
1. **Activar verificación en 2 pasos:**
   - Ir a: https://myaccount.google.com/security
   - Activar "**Verificación en 2 pasos**"

2. **Generar contraseña de aplicación:**
   - Ir a: https://myaccount.google.com/apppasswords
   - Crear nueva contraseña para "**Mail**"
   - **Guardar la contraseña** de 16 caracteres

#### 4.2 Configurar archivo `.env`:
```env
# Base de datos
DB_HOST=localhost
DB_PORT=5432
DB_NAME=areas_liberacion
DB_USER=postgres
DB_PASS=nueva_password

# SMTP Gmail
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_USER=tu_correo@gmail.com
SMTP_PASS=contraseña_de_aplicacion_16_caracteres
SMTP_SECURE=tls
SMTP_FROM=tu_correo@gmail.com
SMTP_FROM_NAME="INAOE Sistema"

# App
APP_BASE_URL=http://localhost:8000
```

**⚠️ IMPORTANTE:** Reemplazar `tu_correo@gmail.com` y la contraseña de aplicación con los valores reales.

---

### 5. **Instalar Dependencias**

```bash
# En la carpeta del proyecto, ejecutar:
composer install
```

---

## 🎮 Cómo Ejecutar el Proyecto

### **Opción A: Script Automático**
```bash
# Ejecutar el script que verifica todo automáticamente:
.\xampp_completo.bat
```

### **Opción B: Comando Manual**
```powershell
# 1. Navegar a la carpeta del proyecto
cd "ruta/del/proyecto"

# 2. Iniciar servidor
"C:\xampp\php\php.exe" -S localhost:8000
```

### **Verificar que funcione:**
- Abrir navegador en: **http://localhost:8000/**
- Debe mostrar la página de login del sistema

---

## 🔐 Credenciales de Acceso

### **Usuario Administrador:**
- **Usuario:** `admin@inaoep.mx`
- **Contraseña:** `Admin1234!`

### **Registro de Alumnos:**
- Los alumnos pueden registrarse desde la página principal
- Recibirán correo de activación automáticamente
- Después de activar, pueden hacer login

---

## 📁 Estructura del Proyecto

```
├── model/              # Modelos (lógica de datos)
├── controller/         # Controladores (lógica de negocio)
├── view/              # Vistas (interfaz)
├── services/          # Servicios (correo, etc.)
├── assets/            # Recursos estáticos (CSS, JS)
├── vendor/            # Dependencias de Composer
├── .env               # ⚠️ CONFIGURACIÓN SENSIBLE
├── database.sql       # Script principal de BD
├── migration_oficinas.sql # Migración de oficinas
└── index.php          # Punto de entrada
```

---

## 🛠️ Solución de Problemas

### **Error: "Extension missing: openssl"**
- Verificar que XAMPP esté en el PATH del sistema
- Reiniciar todas las ventanas de comando
- Ejecutar: `xampp_completo.bat` en lugar de comando manual

### **Error: "Call to undefined function pg_connect"**
- XAMPP no tiene PostgreSQL habilitado
- Editar `C:\xampp\php\php.ini`:
  ```ini
  extension=pdo_pgsql
  extension=pgsql
  ```
- Reiniciar servidor PHP

### **Error de autenticación Gmail**
- Verificar verificación en 2 pasos esté **activada**
- Generar **nueva** contraseña de aplicación
- Verificar archivo `.env` tenga los datos correctos

### **Error de conexión PostgreSQL**
- Verificar servicio PostgreSQL esté corriendo
- Verificar puerto 5432 esté libre
- Verificar credenciales en `.env`
- Verificar base de datos `areas_liberacion` existe

---

## 🔒 Seguridad

### **Variables sensibles en .env:**
- **NUNCA** subir el archivo `.env` a repositorios públicos
- Cambiar contraseñas por defecto en producción
- Regenerar contraseñas de aplicación Gmail si es necesario

### **Usuario admin:**
- Cambiar la contraseña `Admin1234!` en producción
- Crear usuarios adicionales según necesidades

---

## 📞 Soporte

### **Si algo no funciona:**
1. **Verificar requisitos previos** están instalados
2. **Revisar logs** en la consola donde corre el servidor
3. **Verificar configuración** de PostgreSQL y Gmail
4. **Ejecutar scripts de diagnóstico** incluidos en el proyecto

### **Archivos de ayuda incluidos:**
- `debug_gmail.php` - Diagnóstico de configuración Gmail
- `limpiar_usuarios.php` - Limpiar usuarios de prueba
- `xampp_completo.bat` - Verificar instalación completa

---

## 📊 Funcionalidades del Sistema

- ✅ **Gestión de Usuarios** (admin, alumno, tutor, comité)
- ✅ **Gestión de Edificios y Oficinas**
- ✅ **Gestión de Espacios** (cubículos, aulas, laboratorios)
- ✅ **Sistema de Solicitudes** de espacios
- ✅ **Sistema de Asignaciones** con horarios
- ✅ **Envío de Correos** de activación automáticos
- ✅ **Reportes** y exportación de datos

---

**🎓 Desarrollado para INAOE**
**✨ Sistema completamente funcional y listo para producción**