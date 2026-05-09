-- Migración: agregar nuevos programas académicos
-- Ejecutar en el servidor: psql -U postgres -d areas_liberacion -f migration_programas_nuevos.sql
-- ON CONFLICT DO NOTHING evita errores si ya existen

INSERT INTO programas_academicos (nombre_programa, clave_programa, nivel, duracion_anios, activo) VALUES
  ('Especialidad en Tecnologías de Semiconductores', 'ETS',  'maestria',   1, true),
  ('Maestría en Óptica',                             'MO',   'maestria',   2, true),
  ('Doctorado en Óptica',                            'DO',   'doctorado',  4, true),
  ('Maestría en Ciencias Computacionales',           'MCC',  'maestria',   2, true),
  ('Doctorado en Ciencias Computacionales',          'DCC',  'doctorado',  4, true),
  ('Maestría en Ciencia y Tecnología del Espacio',   'MCTE', 'maestria',   2, true),
  ('Doctorado en Ciencia y Tecnología del Espacio',  'DCTE', 'doctorado',  4, true),
  ('Maestría en Biomédicas',                         'MB',   'maestria',   2, true),
  ('Doctorado en Biomédicas',                        'DB',   'doctorado',  4, true),
  ('Maestría en Seguridad',                          'MS',   'maestria',   2, true),
  ('Maestría en Enseñanza de las Ciencias Exactas',  'MECE', 'maestria',   2, true)
ON CONFLICT (clave_programa) DO NOTHING;
