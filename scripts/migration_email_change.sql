-- Migración: columnas para cambio de correo con verificación
-- Ejecutar: psql -U postgres -d areas_liberacion -f migration_email_change.sql

ALTER TABLE usuarios
    ADD COLUMN IF NOT EXISTS pending_email                  VARCHAR(255),
    ADD COLUMN IF NOT EXISTS email_change_token             VARCHAR(100),
    ADD COLUMN IF NOT EXISTS email_change_token_expires_at  TIMESTAMP;
