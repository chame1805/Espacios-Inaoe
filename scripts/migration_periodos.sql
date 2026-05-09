-- Migración: sistema dinámico de periodos
-- Ejecutar: psql -U postgres -d areas_liberacion -f migration_periodos.sql

CREATE TABLE IF NOT EXISTS periodos (
    id             SERIAL PRIMARY KEY,
    nombre_periodo VARCHAR(100) NOT NULL,
    anio           INTEGER      NOT NULL,
    activo         BOOLEAN      DEFAULT TRUE,
    created_at     TIMESTAMP    DEFAULT NOW(),
    updated_at     TIMESTAMP    DEFAULT NOW(),
    UNIQUE(nombre_periodo, anio)
);

CREATE TABLE IF NOT EXISTS alumno_periodos (
    id          SERIAL PRIMARY KEY,
    id_usuario  INTEGER  NOT NULL,
    id_periodo  INTEGER  NOT NULL REFERENCES periodos(id) ON DELETE CASCADE,
    asistio     BOOLEAN  DEFAULT FALSE,
    created_at  TIMESTAMP DEFAULT NOW(),
    UNIQUE(id_usuario, id_periodo)
);

-- Agregar constraint unique si la tabla ya existe (idempotente)
DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conname = 'periodos_nombre_periodo_anio_key'
    ) THEN
        ALTER TABLE periodos ADD CONSTRAINT periodos_nombre_periodo_anio_key UNIQUE (nombre_periodo, anio);
    END IF;
END$$;
