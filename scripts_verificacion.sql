-- ============================================================
-- SCRIPTS ÚTILES PARA VERIFICACIÓN Y TESTING
-- Sistema INAOE - Gestión de Establecimientos
-- ============================================================

-- ============================================================
-- 1. VERIFICAR ESTRUCTURA DE TABLAS
-- ============================================================

-- Ver estructura de la tabla oficinas
\d oficinas

-- Ver estructura de espacios (verificar campo id_oficina)
\d espacios

-- Ver estructura de usuarios (verificar campos de estudiante)
\d usuarios

-- ============================================================
-- 2. CONSULTAS DE VERIFICACIÓN
-- ============================================================

-- Verificar que existen oficinas
SELECT COUNT(*) AS total_oficinas FROM oficinas WHERE activo = true;

-- Ver todas las oficinas con su edificio
SELECT o.codigo_oficina, o.nombre_oficina, e.nombre_edificio, o.piso
FROM oficinas o
LEFT JOIN edificios e ON o.id_edificio = e.id_edificio
WHERE o.activo = true
ORDER BY e.nombre_edificio, o.codigo_oficina;

-- Ver espacios vinculados a oficinas
SELECT 
    e.codigo_espacio,
    e.nombre_espacio,
    o.codigo_oficina,
    o.nombre_oficina,
    ed.nombre_edificio
FROM espacios e
LEFT JOIN oficinas o ON e.id_oficina = o.id_oficina
LEFT JOIN edificios ed ON e.id_edificio = ed.id_edificio
WHERE e.activo = true
ORDER BY ed.nombre_edificio, o.codigo_oficina;

-- Ver usuarios tipo alumno con sus datos académicos
SELECT 
    u.matricula,
    u.nombre_completo,
    u.nivel_academico,
    u.fecha_ingreso,
    u.semestre_actual,
    p.nombre_programa,
    t.nombre_completo AS tutor
FROM usuarios u
LEFT JOIN programas_academicos p ON u.id_programa = p.id_programa
LEFT JOIN usuarios t ON u.tutor_id = t.id_usuario
WHERE u.id_rol = (SELECT id_rol FROM roles WHERE nombre = 'alumno')
  AND u.activo = true;

-- ============================================================
-- 3. DATOS DE PRUEBA ADICIONALES
-- ============================================================

-- Insertar más oficinas de ejemplo
INSERT INTO oficinas (id_edificio, codigo_oficina, nombre_oficina, piso, responsable) VALUES
    ((SELECT id_edificio FROM edificios WHERE clave_edificio = 'EDA'), 'A-OFF-03', 'Oficina de Astrofísica', 2, 'Dr. Pérez'),
    ((SELECT id_edificio FROM edificios WHERE clave_edificio = 'EDB'), 'B-OFF-04', 'Oficina de Cómputo', 3, 'Dra. García'),
    ((SELECT id_edificio FROM edificios WHERE clave_edificio = 'EDC'), 'C-OFF-02', 'Oficina de Tutorías', 1, 'Mtro. López');

-- Crear un usuario de prueba tipo alumno con todos los campos
INSERT INTO usuarios (
    matricula, nombre_completo, correo_institucional, 
    password_hash, id_rol, id_programa,
    nivel_academico, fecha_ingreso, semestre_actual, 
    generacion, telefono
) VALUES (
    'ALU001',
    'Juan Pérez Estudiante',
    'juan.perez@inaoep.mx',
    crypt('Alumno123!', gen_salt('bf')),
    (SELECT id_rol FROM roles WHERE nombre = 'alumno'),
    (SELECT id_programa FROM programas_academicos WHERE clave_programa = 'MCC'),
    'maestria',
    '2024-08-15',
    3,
    '2024',
    '2222000000'
);

-- ============================================================
-- 4. CONSULTAS DE ESTADÍSTICAS
-- ============================================================

-- Resumen de oficinas por edificio
SELECT 
    e.nombre_edificio,
    COUNT(o.id_oficina) AS total_oficinas,
    COUNT(CASE WHEN o.activo THEN 1 END) AS oficinas_activas
FROM edificios e
LEFT JOIN oficinas o ON e.id_edificio = o.id_edificio
GROUP BY e.id_edificio, e.nombre_edificio
ORDER BY e.nombre_edificio;

-- Espacios por oficina
SELECT 
    o.codigo_oficina,
    o.nombre_oficina,
    COUNT(e.id_espacio) AS total_espacios,
    COUNT(CASE WHEN e.estado_actual = 'disponible' THEN 1 END) AS disponibles,
    COUNT(CASE WHEN e.estado_actual = 'ocupado' THEN 1 END) AS ocupados
FROM oficinas o
LEFT JOIN espacios e ON e.id_oficina = o.id_oficina AND e.activo = true
WHERE o.activo = true
GROUP BY o.id_oficina, o.codigo_oficina, o.nombre_oficina
ORDER BY o.codigo_oficina;

-- Estadísticas de usuarios por rol
SELECT 
    r.nombre AS rol,
    COUNT(u.id_usuario) AS total_usuarios,
    COUNT(CASE WHEN u.activo THEN 1 END) AS usuarios_activos
FROM roles r
LEFT JOIN usuarios u ON u.id_rol = r.id_rol
GROUP BY r.id_rol, r.nombre
ORDER BY r.nombre;

-- Alumnos por programa y nivel académico
SELECT 
    p.nombre_programa,
    u.nivel_academico,
    COUNT(*) AS total_alumnos
FROM usuarios u
INNER JOIN programas_academicos p ON u.id_programa = p.id_programa
WHERE u.id_rol = (SELECT id_rol FROM roles WHERE nombre = 'alumno')
  AND u.activo = true
  AND u.nivel_academico IS NOT NULL
GROUP BY p.id_programa, p.nombre_programa, u.nivel_academico
ORDER BY p.nombre_programa, u.nivel_academico;

-- ============================================================
-- 5. CONSULTAS DE INTEGRIDAD
-- ============================================================

-- Espacios sin oficina asignada (pueden necesitar corrección)
SELECT 
    e.id_espacio,
    e.codigo_espacio,
    e.nombre_espacio,
    ed.nombre_edificio
FROM espacios e
LEFT JOIN edificios ed ON e.id_edificio = ed.id_edificio
WHERE e.id_oficina IS NULL
  AND e.activo = true;

-- Oficinas sin espacios
SELECT 
    o.codigo_oficina,
    o.nombre_oficina,
    e.nombre_edificio
FROM oficinas o
LEFT JOIN edificios e ON o.id_edificio = e.id_edificio
LEFT JOIN espacios esp ON esp.id_oficina = o.id_oficina AND esp.activo = true
WHERE o.activo = true
  AND esp.id_espacio IS NULL
ORDER BY e.nombre_edificio, o.codigo_oficina;

-- ============================================================
-- 6. LIMPIEZA Y MANTENIMIENTO
-- ============================================================

-- Eliminar solicitudes de prueba (cuidado en producción!)
-- DELETE FROM solicitudes_espacios WHERE motivo LIKE '%prueba%';

-- Desactivar oficinas no utilizadas
-- UPDATE oficinas 
-- SET activo = false 
-- WHERE id_oficina NOT IN (SELECT DISTINCT id_oficina FROM espacios WHERE id_oficina IS NOT NULL);

-- ============================================================
-- 7. ASIGNAR ESPACIOS EXISTENTES A OFICINAS
-- ============================================================

-- Si tienes espacios sin oficina, puedes asignarlos manualmente:

-- Ejemplo: Asignar todos los espacios del Edificio A piso 1 a oficina A-OFF-01
-- UPDATE espacios 
-- SET id_oficina = (SELECT id_oficina FROM oficinas WHERE codigo_oficina = 'A-OFF-01')
-- WHERE id_edificio = (SELECT id_edificio FROM edificios WHERE clave_edificio = 'EDA')
--   AND piso = 1
--   AND id_oficina IS NULL;

-- ============================================================
-- 8. BACKUP ANTES DE CAMBIOS IMPORTANTES
-- ============================================================

-- Crear backup de tablas importantes
-- pg_dump -U postgres -d inaoe_db -t oficinas -t espacios -t usuarios > backup_$(date +%Y%m%d).sql

-- Restaurar desde backup
-- psql -U postgres -d inaoe_db < backup_20260312.sql

-- ============================================================
-- 9. PERMISOS Y ROLES (opcional)
-- ============================================================

-- Crear rol de solo lectura para reportes
-- CREATE ROLE reportes_readonly;
-- GRANT CONNECT ON DATABASE inaoe_db TO reportes_readonly;
-- GRANT USAGE ON SCHEMA public TO reportes_readonly;
-- GRANT SELECT ON ALL TABLES IN SCHEMA public TO reportes_readonly;

-- ============================================================
-- 10. ÍNDICES ADICIONALES PARA MEJOR PERFORMANCE (opcional)
-- ============================================================

-- Solo si notas lentitud en consultas específicas
-- CREATE INDEX idx_espacios_oficina_estado ON espacios(id_oficina, estado_actual) WHERE activo = true;
-- CREATE INDEX idx_usuarios_rol_programa ON usuarios(id_rol, id_programa) WHERE activo = true;
-- CREATE INDEX idx_solicitudes_usuario_estado ON solicitudes_espacios(id_usuario, estado);

-- ============================================================
-- FIN DE SCRIPTS ÚTILES
-- ============================================================
