DROP TABLE IF EXISTS intentos_login            CASCADE;
DROP TABLE IF EXISTS alumno_periodos           CASCADE;
DROP TABLE IF EXISTS periodos                  CASCADE;
DROP TABLE IF EXISTS solicitudes_espacios      CASCADE;
DROP TABLE IF EXISTS asignaciones_espacios     CASCADE;
DROP TABLE IF EXISTS espacios                  CASCADE;
DROP TABLE IF EXISTS oficinas                  CASCADE;
DROP TABLE IF EXISTS edificios                 CASCADE;
DROP TABLE IF EXISTS usuarios                  CASCADE;
DROP TABLE IF EXISTS programas_academicos      CASCADE;
DROP TABLE IF EXISTS roles                     CASCADE;

DROP TYPE IF EXISTS estado_espacio             CASCADE;
DROP TYPE IF EXISTS estado_tramite             CASCADE;
DROP TYPE IF EXISTS tipo_usuario               CASCADE;
DROP TYPE IF EXISTS tipo_solicitud_espacio     CASCADE;
DROP TYPE IF EXISTS tipo_espacio_enum          CASCADE;
DROP TYPE IF EXISTS nivel_academico            CASCADE;

-- ==============================================================
-- 1. EXTENSIONES
-- ==============================================================
CREATE EXTENSION IF NOT EXISTS "pgcrypto";
CREATE EXTENSION IF NOT EXISTS "unaccent";

-- ==============================================================
-- 2. ENUMS
-- ==============================================================

CREATE TYPE tipo_usuario AS ENUM (
    'admin',
    'alumno'
);

CREATE TYPE estado_espacio AS ENUM (
    'disponible',
    'ocupado',
    'mantenimiento',
    'reservado'
);

CREATE TYPE estado_tramite AS ENUM (
    'pendiente',
    'en_revision',
    'aprobado',
    'rechazado',
    'completado',
    'cancelado',
    'con_observaciones',
    'vencido'
);

CREATE TYPE tipo_solicitud_espacio AS ENUM (
    'nueva_asignacion',
    'renovacion',
    'cancelacion',
    'cambio_espacio'
);

CREATE TYPE tipo_espacio_enum AS ENUM (
    'cubiculo',
    'aula',
    'laboratorio',
    'auditorio',
    'sala_reuniones',
    'biblioteca',
    'otro'
);

CREATE TYPE nivel_academico AS ENUM (
    'maestria',
    'doctorado',
    'especialidad'
);

-- ==============================================================
-- 3. CATALOGOS BASE
-- ==============================================================

CREATE TABLE roles (
    id_rol       SERIAL PRIMARY KEY,
    nombre       tipo_usuario NOT NULL UNIQUE
);

CREATE TABLE programas_academicos (
    id_programa     SERIAL PRIMARY KEY,
    nombre_programa VARCHAR(200) NOT NULL,
    nivel           nivel_academico NOT NULL,
    activo          BOOLEAN DEFAULT TRUE
);

CREATE TABLE edificios (
    id_edificio          SERIAL PRIMARY KEY,
    nombre_edificio      VARCHAR(100) NOT NULL UNIQUE,
    clave_edificio       VARCHAR(10)  UNIQUE,
    num_pisos            INT DEFAULT 1,
    descripcion          TEXT,
    ubicacion_referencia VARCHAR(200),
    activo               BOOLEAN DEFAULT TRUE
);

-- ==============================================================
-- 4. OFICINAS
-- ==============================================================

CREATE TABLE oficinas (
    id_oficina        SERIAL PRIMARY KEY,
    id_edificio       INT REFERENCES edificios(id_edificio) ON DELETE RESTRICT,
    codigo_oficina    VARCHAR(20)  NOT NULL UNIQUE,
    nombre_oficina    VARCHAR(100) NOT NULL,
    piso              INT     NOT NULL DEFAULT 1,
    capacidad         INT     NOT NULL DEFAULT 1,
    descripcion       TEXT,
    responsable       VARCHAR(200),
    telefono_oficina  VARCHAR(20),
    tiene_proyector   BOOLEAN DEFAULT FALSE,
    tiene_internet    BOOLEAN DEFAULT FALSE,
    tiene_ac          BOOLEAN DEFAULT FALSE,
    equipamiento_otro TEXT,
    activo            BOOLEAN DEFAULT TRUE,
    updated_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_oficinas_edificio ON oficinas(id_edificio);
CREATE INDEX idx_oficinas_codigo   ON oficinas(codigo_oficina);

-- ==============================================================
-- 5. USUARIOS
-- ==============================================================

CREATE TABLE usuarios (
    id_usuario                   SERIAL PRIMARY KEY,
    matricula                    VARCHAR(20)  UNIQUE NOT NULL,
    nombre_completo              VARCHAR(200) NOT NULL,
    correo_institucional         VARCHAR(150) UNIQUE NOT NULL,
    password_hash                VARCHAR(255) NOT NULL,
    id_rol                       INT REFERENCES roles(id_rol) ON DELETE RESTRICT,
    id_programa                  INT REFERENCES programas_academicos(id_programa) ON DELETE SET NULL,
    telefono                     VARCHAR(20),
    nivel_academico              nivel_academico,
    fecha_ingreso                DATE,
    activo                       BOOLEAN DEFAULT TRUE,
    ultimo_acceso                TIMESTAMP,
    fecha_registro               TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at                   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    email_verificado_at          TIMESTAMP,
    activation_token             VARCHAR(128),
    activation_token_expires_at  TIMESTAMP,
    reset_token                  VARCHAR(128),
    reset_token_expires_at       TIMESTAMP,
    estatus_estudiante           VARCHAR(100) DEFAULT 'Activo',
    pending_email                VARCHAR(255),
    email_change_token           VARCHAR(100),
    email_change_token_expires_at TIMESTAMP
);

CREATE INDEX idx_usuarios_correo           ON usuarios(correo_institucional);
CREATE INDEX idx_usuarios_matricula        ON usuarios(matricula);
CREATE INDEX idx_usuarios_rol              ON usuarios(id_rol);
CREATE INDEX idx_usuarios_activation_token ON usuarios(activation_token);
CREATE INDEX idx_usuarios_reset_token      ON usuarios(reset_token);

-- ==============================================================
-- 6. ESPACIOS
-- ==============================================================

CREATE TABLE espacios (
    id_espacio        SERIAL PRIMARY KEY,
    id_edificio       INT REFERENCES edificios(id_edificio) ON DELETE RESTRICT,
    id_oficina        INT REFERENCES oficinas(id_oficina)   ON DELETE SET NULL,
    codigo_espacio    VARCHAR(20) NOT NULL UNIQUE,
    nombre_espacio    VARCHAR(100),
    numero_oficina    VARCHAR(20),
    piso              INT NOT NULL DEFAULT 1,
    capacidad         INT NOT NULL DEFAULT 1,
    tipo_espacio      tipo_espacio_enum DEFAULT 'cubiculo',
    estado_actual     estado_espacio    DEFAULT 'disponible',
    tiene_proyector   BOOLEAN DEFAULT FALSE,
    tiene_ac          BOOLEAN DEFAULT FALSE,
    tiene_internet    BOOLEAN DEFAULT TRUE,
    descripcion       TEXT,
    equipamiento_otro TEXT,
    fecha_inicio      DATE,
    fecha_fin         DATE,
    horario           VARCHAR(100),
    activo            BOOLEAN DEFAULT TRUE,
    updated_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_espacios_estado   ON espacios(estado_actual);
CREATE INDEX idx_espacios_tipo     ON espacios(tipo_espacio);
CREATE INDEX idx_espacios_edificio ON espacios(id_edificio);
CREATE INDEX idx_espacios_oficina  ON espacios(id_oficina);

-- ==============================================================
-- 7. ASIGNACIONES Y SOLICITUDES
-- ==============================================================

CREATE TABLE asignaciones_espacios (
    id_asignacion      SERIAL PRIMARY KEY,
    id_usuario         INT REFERENCES usuarios(id_usuario) ON DELETE RESTRICT,
    id_espacio         INT REFERENCES espacios(id_espacio) ON DELETE RESTRICT,
    id_aprobado_por    INT REFERENCES usuarios(id_usuario) ON DELETE SET NULL,
    fecha_inicio       DATE NOT NULL,
    fecha_fin          DATE NOT NULL,
    horario_dias       VARCHAR(150),
    hora_inicio        TIME,
    hora_fin           TIME,
    estado_asignacion  estado_tramite DEFAULT 'aprobado',
    terminos_aceptados           BOOLEAN DEFAULT FALSE,
    observaciones                TEXT,
    fecha_entrega_llave          DATE,
    aviso_vencimiento_enviado    BOOLEAN DEFAULT FALSE,
    notif_prox_enviada           BOOLEAN DEFAULT FALSE,
    created_at                   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at                   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT chk_fechas_asignacion CHECK (fecha_fin >= fecha_inicio)
);

CREATE INDEX idx_asignaciones_usuario ON asignaciones_espacios(id_usuario);
CREATE INDEX idx_asignaciones_espacio ON asignaciones_espacios(id_espacio);
CREATE INDEX idx_asignaciones_estado  ON asignaciones_espacios(estado_asignacion);

CREATE TABLE solicitudes_espacios (
    id_solicitud            SERIAL PRIMARY KEY,
    id_usuario              INT REFERENCES usuarios(id_usuario) ON DELETE RESTRICT,
    id_espacio_solicitado   INT REFERENCES espacios(id_espacio) ON DELETE SET NULL,
    id_asignacion_origen    INT REFERENCES asignaciones_espacios(id_asignacion) ON DELETE SET NULL,
    tipo_solicitud          tipo_solicitud_espacio NOT NULL,
    estado                  estado_tramite DEFAULT 'pendiente',
    fecha_inicio_solicitada DATE,
    fecha_fin_solicitada    DATE,
    hora_inicio_solicitada  TIME,
    hora_fin_solicitada     TIME,
    motivo                  TEXT,
    notas_adicionales       TEXT,
    terminos_aceptados      BOOLEAN DEFAULT FALSE,
    revisado_por            INT REFERENCES usuarios(id_usuario) ON DELETE SET NULL,
    fecha_revision          TIMESTAMP,
    comentarios_admin       TEXT,
    created_at              TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at              TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_solicitudes_esp_usuario ON solicitudes_espacios(id_usuario);
CREATE INDEX idx_solicitudes_esp_estado  ON solicitudes_espacios(estado);
CREATE INDEX idx_solicitudes_esp_tipo    ON solicitudes_espacios(tipo_solicitud);

-- ==============================================================
-- 8. PERIODOS ACADEMICOS
-- ==============================================================

CREATE TABLE periodos (
    id             SERIAL PRIMARY KEY,
    nombre_periodo VARCHAR(100) NOT NULL,
    anio           INTEGER      NOT NULL,
    activo         BOOLEAN      DEFAULT TRUE,
    proximo        BOOLEAN      DEFAULT FALSE,
    habilitado     BOOLEAN      DEFAULT FALSE,
    fecha_inicio   DATE,
    fecha_fin      DATE,
    aviso_fin_enviado BOOLEAN   DEFAULT FALSE,
    updated_at     TIMESTAMP    DEFAULT NOW(),
    UNIQUE(nombre_periodo, anio)
);

CREATE TABLE alumno_periodos (
    id          SERIAL PRIMARY KEY,
    id_usuario  INTEGER  NOT NULL,
    id_periodo  INTEGER  NOT NULL REFERENCES periodos(id) ON DELETE CASCADE,
    asistio     BOOLEAN  DEFAULT FALSE,
    UNIQUE(id_usuario, id_periodo)
);

-- solicitudes_espacios se creó antes que periodos; el vínculo se agrega aquí.
ALTER TABLE solicitudes_espacios ADD COLUMN id_periodo INTEGER REFERENCES periodos(id);

-- ==============================================================
-- 9. TRIGGERS: updated_at automatico
-- ==============================================================

CREATE OR REPLACE FUNCTION fn_set_updated_at()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_usuarios_updated
    BEFORE UPDATE ON usuarios
    FOR EACH ROW EXECUTE FUNCTION fn_set_updated_at();

CREATE TRIGGER trg_oficinas_updated
    BEFORE UPDATE ON oficinas
    FOR EACH ROW EXECUTE FUNCTION fn_set_updated_at();

CREATE TRIGGER trg_espacios_updated
    BEFORE UPDATE ON espacios
    FOR EACH ROW EXECUTE FUNCTION fn_set_updated_at();

CREATE TRIGGER trg_asignaciones_updated
    BEFORE UPDATE ON asignaciones_espacios
    FOR EACH ROW EXECUTE FUNCTION fn_set_updated_at();

CREATE TRIGGER trg_solicitudes_esp_updated
    BEFORE UPDATE ON solicitudes_espacios
    FOR EACH ROW EXECUTE FUNCTION fn_set_updated_at();

CREATE TRIGGER trg_periodos_updated
    BEFORE UPDATE ON periodos
    FOR EACH ROW EXECUTE FUNCTION fn_set_updated_at();

-- ==============================================================
-- 10. SEED
-- ==============================================================

INSERT INTO roles (nombre) VALUES
    ('admin'),
    ('alumno');

INSERT INTO programas_academicos (nombre_programa, nivel) VALUES
    ('Maestría en Ciencias en la Especialidad de Astrofísica',  'maestria'),
    ('Doctorado en Ciencias en la Especialidad de Astrofísica', 'doctorado'),
    ('Maestría en Ciencias en la Especialidad de Electrónica',  'maestria'),
    ('Doctorado en Ciencias en la Especialidad de Electrónica', 'doctorado'),
    ('Especialidad en Tecnologías de Semiconductores',          'especialidad'),
    ('Maestría en Óptica',                                      'maestria'),
    ('Doctorado en Óptica',                                     'doctorado'),
    ('Maestría en Ciencias Computacionales',                    'maestria'),
    ('Doctorado en Ciencias Computacionales',                   'doctorado'),
    ('Maestría en Ciencia y Tecnología del Espacio',            'maestria'),
    ('Doctorado en Ciencia y Tecnología del Espacio',           'doctorado'),
    ('Maestría en Biomédicas',                                  'maestria'),
    ('Doctorado en Biomédicas',                                 'doctorado'),
    ('Maestría en Seguridad',                                   'maestria'),
    ('Maestría en Enseñanza de las Ciencias Exactas',           'maestria');

-- Admin: correo = admin@inaoep.mx  /  contraseña = Admin1234!
INSERT INTO usuarios (matricula, nombre_completo, correo_institucional, password_hash, id_rol, activo, email_verificado_at)
VALUES (
    'ADMIN001',
    'Administrador Sistema INAOE',
    'admin@inaoep.mx',
    '$2y$10$9n2YXhjMFFSP6YD0CGRAdeAtXDhzAUIPwFiawLXRXUJnNYtKhLA/K',
    (SELECT id_rol FROM roles WHERE nombre = 'admin'),
    true,
    NOW()
);

-- ==============================================================
-- 11. SEGURIDAD - RATE LIMITING DE LOGIN
-- ==============================================================

CREATE TABLE intentos_login (
    id_intento      SERIAL PRIMARY KEY,
    identificador   VARCHAR(255) UNIQUE NOT NULL, -- correo institucional normalizado (lowercase)
    intentos        INT NOT NULL DEFAULT 1,
    primer_intento  TIMESTAMP NOT NULL DEFAULT NOW(),
    ultimo_intento  TIMESTAMP NOT NULL DEFAULT NOW(),
    bloqueado_hasta TIMESTAMP
);