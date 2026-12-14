-- ===========================================================================
-- Lengua y Literatura 9no EGB - Migración: PARALELOS
-- ===========================================================================
-- Para una base de datos que YA está en uso (por ejemplo, en el hosting).
-- Ejecútala UNA SOLA VEZ en phpMyAdmin: selecciona la base de datos,
-- pestaña "Importar" (o "SQL"), y carga este archivo.
--
-- Qué hace:
--   1. Crea las tablas paralelos, docente_paralelos y activity_paralelos.
--   2. Añade a users la columna paralelo_id (paralelo de cada estudiante).
--   3. Crea el paralelo "9no A" y le asigna TODOS los estudiantes, docentes
--      y actividades que ya existen, para que nada deje de verse.
--      Después puedes crear más paralelos y redistribuir desde el panel.
--
-- Si la ejecutas dos veces, el paso 2 dará error ("Duplicate column name")
-- y no se cambiará nada más: no hace falta repetirla.
-- ===========================================================================

CREATE TABLE IF NOT EXISTS paralelos (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    nombre          VARCHAR(50)     NOT NULL UNIQUE,
    descripcion     VARCHAR(255)    NULL,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

ALTER TABLE users
    ADD COLUMN paralelo_id INT NULL COMMENT 'Solo estudiantes: su paralelo' AFTER rol,
    ADD INDEX idx_paralelo (paralelo_id),
    ADD CONSTRAINT fk_users_paralelo FOREIGN KEY (paralelo_id) REFERENCES paralelos(id) ON DELETE SET NULL;

CREATE TABLE IF NOT EXISTS docente_paralelos (
    docente_id      INT             NOT NULL,
    paralelo_id     INT             NOT NULL,
    PRIMARY KEY (docente_id, paralelo_id),
    CONSTRAINT fk_dp_docente  FOREIGN KEY (docente_id)  REFERENCES users(id)     ON DELETE CASCADE,
    CONSTRAINT fk_dp_paralelo FOREIGN KEY (paralelo_id) REFERENCES paralelos(id) ON DELETE CASCADE,
    INDEX idx_dp_paralelo (paralelo_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS activity_paralelos (
    activity_id     INT             NOT NULL,
    paralelo_id     INT             NOT NULL,
    PRIMARY KEY (activity_id, paralelo_id),
    CONSTRAINT fk_ap_activity FOREIGN KEY (activity_id) REFERENCES activities(id) ON DELETE CASCADE,
    CONSTRAINT fk_ap_paralelo FOREIGN KEY (paralelo_id) REFERENCES paralelos(id)  ON DELETE CASCADE,
    INDEX idx_ap_paralelo (paralelo_id)
) ENGINE=InnoDB;

-- Paralelo inicial con todo lo existente
INSERT INTO paralelos (nombre, descripcion) VALUES ('9no A', 'Paralelo inicial (creado por la migración)');

UPDATE users u
    JOIN paralelos p ON p.nombre = '9no A'
    SET u.paralelo_id = p.id
    WHERE u.rol = 'estudiante' AND u.paralelo_id IS NULL;

INSERT IGNORE INTO docente_paralelos (docente_id, paralelo_id)
    SELECT u.id, p.id FROM users u JOIN paralelos p ON p.nombre = '9no A'
    WHERE u.rol = 'docente';

INSERT IGNORE INTO activity_paralelos (activity_id, paralelo_id)
    SELECT a.id, p.id FROM activities a JOIN paralelos p ON p.nombre = '9no A';
