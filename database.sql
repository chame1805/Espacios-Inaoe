DROP TABLE IF EXISTS reportes                  CASCADE;
DROP TABLE IF EXISTS notificaciones            CASCADE;
DROP TABLE IF EXISTS examenes_programados      CASCADE;
DROP TABLE IF EXISTS historial_tramites        CASCADE;
DROP TABLE IF EXISTS validaciones_expediente   CASCADE;
DROP TABLE IF EXISTS documentos_expediente     CASCADE;
DROP TABLE IF EXISTS expedientes_grado         CASCADE;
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
    'alumno',
    'tutor',
    'comite'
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
    'licenciatura',
    'maestria',
    'doctorado',
    'especialidad'
);

-- ==============================================================
-- 3. CATALOGOS BASE
-- ==============================================================

CREATE TABLE roles (
    id_rol       SERIAL PRIMARY KEY,
    nombre       tipo_usuario NOT NULL UNIQUE,
    descripcion  TEXT,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE programas_academicos (
    id_programa     SERIAL PRIMARY KEY,
    nombre_programa VARCHAR(200) NOT NULL,
    clave_programa  VARCHAR(20) UNIQUE,
    nivel           nivel_academico NOT NULL,
    duracion_anios  INT,
    activo          BOOLEAN DEFAULT TRUE,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE edificios (
    id_edificio          SERIAL PRIMARY KEY,
    nombre_edificio      VARCHAR(100) NOT NULL UNIQUE,
    clave_edificio       VARCHAR(10)  UNIQUE,
    num_pisos            INT DEFAULT 1,
    descripcion          TEXT,
    ubicacion_referencia VARCHAR(200),
    activo               BOOLEAN DEFAULT TRUE,
    created_at           TIMESTAMP DEFAULT CURRENT_TIMESTAMP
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
    created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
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
    generacion                   VARCHAR(10),
    foto_perfil_url              TEXT,
    nivel_academico              nivel_academico,
    fecha_ingreso                DATE,
    semestre_actual              INT DEFAULT 1,
    tutor_id                     INT,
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
    periodo_ene_jul_2026         BOOLEAN DEFAULT FALSE,
    periodo_ago_dic_2026         BOOLEAN DEFAULT FALSE,
    pending_email                VARCHAR(255),
    email_change_token           VARCHAR(100),
    email_change_token_expires_at TIMESTAMP
);

CREATE INDEX idx_usuarios_correo           ON usuarios(correo_institucional);
CREATE INDEX idx_usuarios_matricula        ON usuarios(matricula);
CREATE INDEX idx_usuarios_rol              ON usuarios(id_rol);
CREATE INDEX idx_usuarios_activation_token ON usuarios(activation_token);
CREATE INDEX idx_usuarios_reset_token      ON usuarios(reset_token);

ALTER TABLE usuarios ADD CONSTRAINT fk_usuarios_tutor
    FOREIGN KEY (tutor_id) REFERENCES usuarios(id_usuario) ON DELETE SET NULL;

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
    responsable       VARCHAR(200),
    telefono_oficina  VARCHAR(20),
    fecha_inicio      DATE,
    fecha_fin         DATE,
    horario           VARCHAR(100),
    activo            BOOLEAN DEFAULT TRUE,
    created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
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
    codigo_acceso                VARCHAR(20),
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
    horario_dias_solicitado VARCHAR(150),
    hora_inicio_solicitada  TIME,
    hora_fin_solicitada     TIME,
    motivo                  TEXT,
    notas_adicionales       TEXT,
    terminos_aceptados      BOOLEAN DEFAULT FALSE,
    revisado_por            INT REFERENCES usuarios(id_usuario) ON DELETE SET NULL,
    fecha_revision          TIMESTAMP,
    comentarios_admin       TEXT,
    formato_descargado      BOOLEAN DEFAULT FALSE,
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
    fecha_inicio   DATE,
    fecha_fin      DATE,
    aviso_fin_enviado BOOLEAN   DEFAULT FALSE,
    created_at     TIMESTAMP    DEFAULT NOW(),
    updated_at     TIMESTAMP    DEFAULT NOW(),
    UNIQUE(nombre_periodo, anio)
);

CREATE TABLE alumno_periodos (
    id          SERIAL PRIMARY KEY,
    id_usuario  INTEGER  NOT NULL,
    id_periodo  INTEGER  NOT NULL REFERENCES periodos(id) ON DELETE CASCADE,
    asistio     BOOLEAN  DEFAULT FALSE,
    created_at  TIMESTAMP DEFAULT NOW(),
    UNIQUE(id_usuario, id_periodo)
);

-- ==============================================================
-- 9. MODULO DE EXAMENES DE GRADO
-- ==============================================================

CREATE TABLE expedientes_grado (
    id_expediente           SERIAL PRIMARY KEY,
    id_alumno               INT REFERENCES usuarios(id_usuario) ON DELETE RESTRICT,
    id_tutor                INT REFERENCES usuarios(id_usuario) ON DELETE SET NULL,
    numero_solicitud        VARCHAR(30) UNIQUE,
    titulo_tesis            TEXT,
    resumen_tesis           TEXT,
    porcentaje_avance       DECIMAL(5,2) DEFAULT 0.00
                            CHECK (porcentaje_avance BETWEEN 0 AND 100),
    estado_proceso          estado_tramite DEFAULT 'pendiente',
    fecha_inicio_tramite    DATE DEFAULT CURRENT_DATE,
    fecha_entrega_docs      DATE,
    fecha_aprobacion_tutor  TIMESTAMP,
    fecha_aprobacion_comite TIMESTAMP,
    observaciones_generales TEXT,
    created_at              TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at              TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_expedientes_alumno ON expedientes_grado(id_alumno);
CREATE INDEX idx_expedientes_estado ON expedientes_grado(estado_proceso);
CREATE INDEX idx_expedientes_numero ON expedientes_grado(numero_solicitud);

CREATE TABLE documentos_expediente (
    id_documento       SERIAL PRIMARY KEY,
    id_expediente      INT REFERENCES expedientes_grado(id_expediente) ON DELETE CASCADE,
    nombre_archivo     VARCHAR(255) NOT NULL,
    url_almacenamiento TEXT NOT NULL,
    tipo_documento     VARCHAR(100) NOT NULL,
    estado_validacion  estado_tramite DEFAULT 'pendiente',
    es_obligatorio     BOOLEAN DEFAULT TRUE,
    version            INT DEFAULT 1,
    comentarios_admin  TEXT,
    revisado_por       INT REFERENCES usuarios(id_usuario) ON DELETE SET NULL,
    fecha_revision     TIMESTAMP,
    fecha_subida       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at         TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_documentos_expediente ON documentos_expediente(id_expediente);
CREATE INDEX idx_documentos_estado     ON documentos_expediente(estado_validacion);
CREATE INDEX idx_documentos_tipo       ON documentos_expediente(tipo_documento);

CREATE TABLE validaciones_expediente (
    id_validacion    SERIAL PRIMARY KEY,
    id_expediente    INT REFERENCES expedientes_grado(id_expediente) ON DELETE CASCADE,
    id_validador     INT REFERENCES usuarios(id_usuario) ON DELETE RESTRICT,
    rol_validador    tipo_usuario NOT NULL,
    etapa            VARCHAR(100),
    decision         estado_tramite NOT NULL,
    comentarios      TEXT,
    firma_digital    VARCHAR(255),
    fecha_validacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_validaciones_expediente ON validaciones_expediente(id_expediente);
CREATE INDEX idx_validaciones_validador  ON validaciones_expediente(id_validador);

CREATE TABLE historial_tramites (
    id_historial    SERIAL PRIMARY KEY,
    id_expediente   INT REFERENCES expedientes_grado(id_expediente) ON DELETE CASCADE,
    estado_anterior estado_tramite,
    estado_nuevo    estado_tramite NOT NULL,
    cambiado_por    INT REFERENCES usuarios(id_usuario) ON DELETE SET NULL,
    observaciones   TEXT,
    fecha_cambio    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_historial_expediente ON historial_tramites(id_expediente);
CREATE INDEX idx_historial_fecha      ON historial_tramites(fecha_cambio);

CREATE TABLE examenes_programados (
    id_examen        SERIAL PRIMARY KEY,
    id_expediente    INT REFERENCES expedientes_grado(id_expediente) ON DELETE RESTRICT,
    id_espacio       INT REFERENCES espacios(id_espacio) ON DELETE SET NULL,
    fecha_examen     TIMESTAMP NOT NULL,
    duracion_minutos INT DEFAULT 120,
    estado_examen    VARCHAR(50) DEFAULT 'programado',
    sinodales        TEXT,
    resultado        VARCHAR(50),
    calificacion     DECIMAL(4,2),
    acta_generada    BOOLEAN DEFAULT FALSE,
    url_acta         TEXT,
    observaciones    TEXT,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_examenes_expediente ON examenes_programados(id_expediente);
CREATE INDEX idx_examenes_fecha      ON examenes_programados(fecha_examen);

-- ==============================================================
-- 10. NOTIFICACIONES
-- ==============================================================

CREATE TABLE notificaciones (
    id_notificacion SERIAL PRIMARY KEY,
    id_usuario      INT REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
    titulo          VARCHAR(200) NOT NULL,
    mensaje         TEXT NOT NULL,
    tipo            VARCHAR(50) DEFAULT 'info',
    modulo_origen   VARCHAR(50),
    id_referencia   INT,
    leido           BOOLEAN DEFAULT FALSE,
    fecha_leido     TIMESTAMP,
    fecha_envio     TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_notif_usuario ON notificaciones(id_usuario);
CREATE INDEX idx_notif_leido   ON notificaciones(leido);

-- ==============================================================
-- 11. REPORTES
-- ==============================================================

CREATE TABLE reportes (
    id_reporte        SERIAL PRIMARY KEY,
    generado_por      INT REFERENCES usuarios(id_usuario) ON DELETE SET NULL,
    tipo_reporte      VARCHAR(100) NOT NULL,
    parametros_filtro JSONB,
    url_archivo       TEXT,
    formato           VARCHAR(10) DEFAULT 'pdf',
    created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_reportes_tipo      ON reportes(tipo_reporte);
CREATE INDEX idx_reportes_generador ON reportes(generado_por);

-- ==============================================================
-- 12. TRIGGERS: updated_at automatico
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

CREATE TRIGGER trg_expedientes_updated
    BEFORE UPDATE ON expedientes_grado
    FOR EACH ROW EXECUTE FUNCTION fn_set_updated_at();

CREATE TRIGGER trg_documentos_updated
    BEFORE UPDATE ON documentos_expediente
    FOR EACH ROW EXECUTE FUNCTION fn_set_updated_at();

CREATE TRIGGER trg_examenes_updated
    BEFORE UPDATE ON examenes_programados
    FOR EACH ROW EXECUTE FUNCTION fn_set_updated_at();

CREATE TRIGGER trg_periodos_updated
    BEFORE UPDATE ON periodos
    FOR EACH ROW EXECUTE FUNCTION fn_set_updated_at();

-- ==============================================================
-- 13. SEED
-- ==============================================================

INSERT INTO roles (nombre, descripcion) VALUES
    ('admin',  'Administrador del sistema'),
    ('alumno', 'Alumno de posgrado'),
    ('tutor',  'Tutor académico'),
    ('comite', 'Miembro del comité académico');

INSERT INTO programas_academicos (nombre_programa, clave_programa, nivel, duracion_anios) VALUES
    ('Maestría en Ciencias en la Especialidad de Astrofísica',  'MCA',  'maestria',  2),
    ('Doctorado en Ciencias en la Especialidad de Astrofísica', 'DCA',  'doctorado', 4),
    ('Maestría en Ciencias en la Especialidad de Electrónica',  'MCE',  'maestria',  2),
    ('Doctorado en Ciencias en la Especialidad de Electrónica', 'DCE',  'doctorado', 4),
    ('Especialidad en Tecnologías de Semiconductores',          'ETS',  'especialidad', 1),
    ('Maestría en Óptica',                                      'MO',   'maestria',  2),
    ('Doctorado en Óptica',                                     'DO',   'doctorado', 4),
    ('Maestría en Ciencias Computacionales',                    'MCC',  'maestria',  2),
    ('Doctorado en Ciencias Computacionales',                   'DCC',  'doctorado', 4),
    ('Maestría en Ciencia y Tecnología del Espacio',            'MCTE', 'maestria',  2),
    ('Doctorado en Ciencia y Tecnología del Espacio',           'DCTE', 'doctorado', 4),
    ('Maestría en Biomédicas',                                  'MB',   'maestria',  2),
    ('Doctorado en Biomédicas',                                 'DB',   'doctorado', 4),
    ('Maestría en Seguridad',                                   'MS',   'maestria',  2),
    ('Maestría en Enseñanza de las Ciencias Exactas',           'MECE', 'maestria',  2);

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