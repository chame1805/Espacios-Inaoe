-- Correcciones funcionales 15-03-2026

ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS activation_token VARCHAR(128);
ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS activation_token_expires_at TIMESTAMP;
ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS email_verificado_at TIMESTAMP;
ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS reset_token VARCHAR(128);
ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS reset_token_expires_at TIMESTAMP;

CREATE INDEX IF NOT EXISTS idx_usuarios_activation_token ON usuarios(activation_token);
CREATE INDEX IF NOT EXISTS idx_usuarios_reset_token ON usuarios(reset_token);

ALTER TABLE oficinas ADD COLUMN IF NOT EXISTS capacidad INT NOT NULL DEFAULT 1;

ALTER TABLE espacios ADD COLUMN IF NOT EXISTS id_oficina INT;

DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint WHERE conname = 'fk_espacios_oficina'
    ) THEN
        ALTER TABLE espacios
            ADD CONSTRAINT fk_espacios_oficina
            FOREIGN KEY (id_oficina) REFERENCES oficinas(id_oficina) ON DELETE RESTRICT;
    END IF;
END $$;

CREATE INDEX IF NOT EXISTS idx_espacios_oficina ON espacios(id_oficina);

UPDATE espacios e
SET id_oficina = o.id_oficina
FROM oficinas o
WHERE e.id_oficina IS NULL
  AND e.id_edificio = o.id_edificio
  AND o.activo = true;

UPDATE espacios
SET tiene_proyector = false,
    tiene_ac = false,
    tiene_internet = false,
    equipamiento_otro = NULL;
