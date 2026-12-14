-- ===========================================================================
-- Lengua y Literatura 9no EGB - Migración: AÑOS LECTIVOS
-- ===========================================================================
-- Para una base de datos que YA está en uso (por ejemplo, en el hosting).
-- Requiere haber ejecutado antes migracion_paralelos.sql.
-- Ejecútala UNA SOLA VEZ en phpMyAdmin: selecciona la base de datos,
-- pestaña "Importar", y carga este archivo.
--
-- Qué hace:
--   1. Crea la tabla anios_lectivos con el año en curso (2026-2027, régimen
--      Sierra-Amazonía). Si tu institución es del régimen Costa-Galápagos o
--      el año tiene otro nombre, cámbialo después en el panel: Años lectivos.
--   2. Asigna a ese año todos los paralelos y actividades que ya existen.
--   3. Permite repetir nombres de paralelo en años distintos (9no A de
--      2026-2027 y 9no A de 2027-2028).
--   4. Crea la tabla historial_paralelos (paralelo de cada estudiante en los
--      años archivados).
--
-- Si la ejecutas dos veces, se detiene en el paso 1 ("Duplicate entry")
-- sin cambiar nada más: no hace falta repetirla.
-- ===========================================================================

CREATE TABLE IF NOT EXISTS anios_lectivos (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    nombre          VARCHAR(30)     NOT NULL UNIQUE COMMENT 'Ej. 2026-2027',
    regimen         ENUM('sierra', 'costa') NOT NULL DEFAULT 'sierra' COMMENT 'Sierra-Amazonía o Costa-Galápagos',
    fecha_inicio    DATE            NOT NULL,
    fecha_fin       DATE            NOT NULL,
    estado          ENUM('activo', 'archivado') NOT NULL DEFAULT 'activo',
    archivado_en    DATETIME        NULL,
    created_at      DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_estado (estado)
) ENGINE=InnoDB;

INSERT INTO anios_lectivos (nombre, regimen, fecha_inicio, fecha_fin, estado)
VALUES ('2026-2027', 'sierra', '2026-09-01', '2027-06-30', 'activo');

-- Paralelos: pertenecen a un año; el nombre se repite entre años
ALTER TABLE paralelos ADD COLUMN anio_lectivo_id INT NULL AFTER id;
UPDATE paralelos SET anio_lectivo_id = (SELECT id FROM anios_lectivos WHERE nombre = '2026-2027');
ALTER TABLE paralelos
    MODIFY anio_lectivo_id INT NOT NULL,
    DROP INDEX nombre,
    ADD UNIQUE KEY uk_paralelo_anio_nombre (anio_lectivo_id, nombre),
    ADD CONSTRAINT fk_paralelos_anio FOREIGN KEY (anio_lectivo_id) REFERENCES anios_lectivos(id);

-- Actividades: pertenecen a un año
ALTER TABLE activities ADD COLUMN anio_lectivo_id INT NULL AFTER docente_id;
UPDATE activities SET anio_lectivo_id = (SELECT id FROM anios_lectivos WHERE nombre = '2026-2027');
ALTER TABLE activities
    MODIFY anio_lectivo_id INT NOT NULL,
    ADD INDEX idx_act_anio (anio_lectivo_id),
    ADD CONSTRAINT fk_activities_anio FOREIGN KEY (anio_lectivo_id) REFERENCES anios_lectivos(id);

-- Historial de paralelos de los estudiantes en años archivados
CREATE TABLE IF NOT EXISTS historial_paralelos (
    anio_lectivo_id INT             NOT NULL,
    estudiante_id   INT             NOT NULL,
    paralelo_id     INT             NOT NULL,
    PRIMARY KEY (anio_lectivo_id, estudiante_id),
    CONSTRAINT fk_hp_anio       FOREIGN KEY (anio_lectivo_id) REFERENCES anios_lectivos(id) ON DELETE CASCADE,
    CONSTRAINT fk_hp_estudiante FOREIGN KEY (estudiante_id)   REFERENCES users(id)          ON DELETE CASCADE,
    CONSTRAINT fk_hp_paralelo   FOREIGN KEY (paralelo_id)     REFERENCES paralelos(id)      ON DELETE CASCADE,
    INDEX idx_hp_paralelo (paralelo_id)
) ENGINE=InnoDB;
