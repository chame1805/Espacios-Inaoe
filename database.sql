-- ============================================================
--  Script de inicialización de base de datos
--  Sistema de Liberación de Áreas - INAOE
--  Generado: 2026-03-06
-- ============================================================

\c areas_liberacion;

-- ============================================================
--  TABLA: type_users  (tipos de usuario: Admin, Coord, Área)
-- ============================================================
CREATE TABLE IF NOT EXISTS type_users (
    id_type_users SERIAL PRIMARY KEY,
    name          VARCHAR(100) NOT NULL,
    status        SMALLINT     NOT NULL DEFAULT 1
);

-- ============================================================
--  TABLA: areas  (áreas del instituto)
-- ============================================================
CREATE TABLE IF NOT EXISTS areas (
    id_area SERIAL PRIMARY KEY,
    name    VARCHAR(150) NOT NULL,
    status  SMALLINT     NOT NULL DEFAULT 1
);

-- ============================================================
--  TABLA: users  (usuarios del sistema)
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id_user        SERIAL PRIMARY KEY,
    username       VARCHAR(100) NOT NULL UNIQUE,
    password       VARCHAR(255) NOT NULL,          -- almacenada como MD5
    name           VARCHAR(100) NOT NULL,
    surname        VARCHAR(100) NOT NULL,
    second_surname VARCHAR(100),
    fk_type        INTEGER      NOT NULL REFERENCES type_users(id_type_users),
    user_category  VARCHAR(100),
    permission     VARCHAR(100),
    date_register  TIMESTAMP    NOT NULL DEFAULT NOW(),
    status         SMALLINT     NOT NULL DEFAULT 1
);

-- ============================================================
--  TABLA: user_area  (relación usuario ↔ área)
-- ============================================================
CREATE TABLE IF NOT EXISTS user_area (
    id_user_area SERIAL PRIMARY KEY,
    fk_user      INTEGER NOT NULL REFERENCES users(id_user) ON DELETE CASCADE,
    fk_area      INTEGER NOT NULL REFERENCES areas(id_area)
);

-- ============================================================
--  DATOS INICIALES: tipos de usuario
-- ============================================================
INSERT INTO type_users (name, status) VALUES
    ('Administrador', 1),     -- id = 1
    ('Coordinador',   1),     -- id = 2
    ('Encargado de Área', 1)  -- id = 3
ON CONFLICT DO NOTHING;

-- ============================================================
--  DATOS INICIALES: áreas de ejemplo
-- ============================================================
INSERT INTO areas (name, status) VALUES
    ('Dirección General',       1),
    ('Recursos Humanos',        1),
    ('Departamento de Cómputo', 1),
    ('Biblioteca',              1),
    ('Servicios Escolares',     1)
ON CONFLICT DO NOTHING;

-- ============================================================
--  DATOS INICIALES: usuario administrador por defecto
--  usuario: admin   contraseña: admin123  (MD5)
-- ============================================================
INSERT INTO users (username, password, name, surname, second_surname, fk_type, user_category, date_register, status)
VALUES (
    'admin',
    MD5('admin123'),
    'Administrador',
    'Sistema',
    'INAOE',
    1,
    'Administrador',
    NOW(),
    1
) ON CONFLICT (username) DO NOTHING;

-- Asignar el admin al área 1
INSERT INTO user_area (fk_user, fk_area)
SELECT u.id_user, 1
FROM users u
WHERE u.username = 'admin'
  AND NOT EXISTS (
      SELECT 1 FROM user_area ua WHERE ua.fk_user = u.id_user
  );

