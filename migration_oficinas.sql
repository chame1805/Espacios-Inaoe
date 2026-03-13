-- ==============================================================
-- MIGRACIÓN: Sistema de Oficinas y Mejoras de Estudiantes
-- ==============================================================
-- Este archivo agrega:
-- 1. Tabla de oficinas (entre edificios y espacios)
-- 2. Campos adicionales para estudiantes
-- 3. Modificaciones a la estructura existente
-- ==============================================================

-- ==============================================================
-- 1. CREAR TABLA OFICINAS
-- ==============================================================

CREATE TABLE oficinas (
    id_oficina           SERIAL PRIMARY KEY,
    id_edificio          INT REFERENCES edificios(id_edificio) ON DELETE RESTRICT,
    codigo_oficina       VARCHAR(20) NOT NULL UNIQUE,
    nombre_oficina       VARCHAR(100) NOT NULL,
    piso                 INT NOT NULL DEFAULT 1,
    descripcion          TEXT,
    responsable          VARCHAR(200),
    telefono_oficina     VARCHAR(20),
    activo               BOOLEAN DEFAULT TRUE,
    created_at           TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at           TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_oficinas_edificio ON oficinas(id_edificio);
CREATE INDEX idx_oficinas_codigo ON oficinas(codigo_oficina);

-- ==============================================================
-- 2. MODIFICAR TABLA ESPACIOS - Agregar relación con oficinas
-- ==============================================================

ALTER TABLE espacios ADD COLUMN id_oficina INT;
ALTER TABLE espacios ADD CONSTRAINT fk_espacios_oficina 
    FOREIGN KEY (id_oficina) REFERENCES oficinas(id_oficina) ON DELETE RESTRICT;

CREATE INDEX idx_espacios_oficina ON espacios(id_oficina);

-- ==============================================================
-- 3. AGREGAR CAMPOS DE ESTUDIANTES A USUARIOS
-- ==============================================================

ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS nivel_academico nivel_academico;
ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS fecha_ingreso DATE;
ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS semestre_actual INT DEFAULT 1;
ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS tutor_id INT REFERENCES usuarios(id_usuario) ON DELETE SET NULL;

CREATE INDEX idx_usuarios_tutor ON usuarios(tutor_id);

-- ==============================================================
-- 4. TRIGGER PARA updated_at EN OFICINAS
-- ==============================================================

CREATE TRIGGER trg_oficinas_updated
    BEFORE UPDATE ON oficinas
    FOR EACH ROW EXECUTE FUNCTION fn_set_updated_at();

-- ==============================================================
-- 5. DATOS INICIALES - OFICINAS DE EJEMPLO
-- ==============================================================

INSERT INTO oficinas (id_edificio, codigo_oficina, nombre_oficina, piso, descripcion) VALUES
    (1, 'A-OFF-01', 'Oficina de Coordinación',     1, 'Oficina administrativa principal'),
    (1, 'A-OFF-02', 'Oficina de Investigación',    1, 'Oficina para investigadores'),
    (2, 'B-OFF-01', 'Oficina de Posgrado',         1, 'Coordinación de posgrado'),
    (2, 'B-OFF-02', 'Oficina de Óptica',           2, 'Departamento de óptica'),
    (2, 'B-OFF-03', 'Oficina de Electrónica',      2, 'Departamento de electrónica'),
    (3, 'C-OFF-01', 'Oficina de Servicios',        1, 'Servicios escolares'),
    (4, 'CARO-OFF-01', 'Oficina de Radioastronomía', 1, 'Departamento de radioastronomía');

-- ==============================================================
-- 6. ACTUALIZAR ESPACIOS EXISTENTES - Asignarlos a oficinas
-- ==============================================================

-- Asignar espacios del Edificio B a oficinas correspondientes
UPDATE espacios SET id_oficina = (SELECT id_oficina FROM oficinas WHERE codigo_oficina = 'B-OFF-01' LIMIT 1)
WHERE codigo_espacio IN ('B-101', 'B-102', 'B-103');

-- Asignar espacios del Edificio C
UPDATE espacios SET id_oficina = (SELECT id_oficina FROM oficinas WHERE codigo_oficina = 'C-OFF-01' LIMIT 1)
WHERE codigo_espacio IN ('C-201', 'C-202');

-- Asignar laboratorio
UPDATE espacios SET id_oficina = (SELECT id_oficina FROM oficinas WHERE codigo_oficina = 'A-OFF-02' LIMIT 1)
WHERE codigo_espacio = 'A-LAB1';

-- ==============================================================
-- 7. COMENTARIOS EN TABLAS
-- ==============================================================

COMMENT ON TABLE oficinas IS 'Oficinas dentro de los edificios que contienen espacios';
COMMENT ON COLUMN oficinas.codigo_oficina IS 'Código único de la oficina';
COMMENT ON COLUMN espacios.id_oficina IS 'Oficina a la que pertenece el espacio';
COMMENT ON COLUMN usuarios.nivel_academico IS 'Nivel académico del estudiante (licenciatura, maestría, doctorado)';
COMMENT ON COLUMN usuarios.fecha_ingreso IS 'Fecha de ingreso del estudiante al programa';
COMMENT ON COLUMN usuarios.semestre_actual IS 'Semestre actual del estudiante';
COMMENT ON COLUMN usuarios.tutor_id IS 'ID del tutor asignado al estudiante';

