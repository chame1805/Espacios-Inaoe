-- Agregar columna para equipamiento adicional en espacios
ALTER TABLE espacios 
ADD COLUMN equipamiento_otro TEXT DEFAULT NULL;

-- Comentario
COMMENT ON COLUMN espacios.equipamiento_otro IS 'Equipamiento adicional separado por ||';
