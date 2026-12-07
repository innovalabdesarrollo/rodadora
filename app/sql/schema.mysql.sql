-- La Rodadora — padrón de escuelas (MariaDB / MySQL 8+)
-- Charset: utf8mb4 | PHP 8.4+ vía PDO

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS escuelas (
  id            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  cct           VARCHAR(20)  NOT NULL COMMENT 'Clave Centro de Trabajo SEP — única',
  nombre        VARCHAR(255) NOT NULL,
  nivel         ENUM('preescolar','primaria','secundaria') NOT NULL,
  sostenimiento VARCHAR(64)  NOT NULL DEFAULT 'público',
  turno         VARCHAR(64)  NULL,
  municipio     VARCHAR(120) NOT NULL DEFAULT 'Juárez',
  colonia       VARCHAR(180) NULL,
  domicilio     VARCHAR(255) NULL,
  codigo_postal  VARCHAR(10)  NULL,
  latitud       DECIMAL(10,7) NULL,
  longitud      DECIMAL(10,7) NULL,
  estatus       VARCHAR(40)  NOT NULL DEFAULT 'ACTIVO',
  fuente        VARCHAR(80)  NOT NULL DEFAULT 'SEP',
  notas         TEXT NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_escuelas_cct (cct),
  KEY idx_escuelas_nivel (nivel),
  KEY idx_escuelas_colonia (colonia),
  KEY idx_escuelas_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS problematicas (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  codigo      VARCHAR(40)  NOT NULL,
  nombre      VARCHAR(120) NOT NULL,
  descripcion TEXT NULL,
  activa      TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_problematicas_codigo (codigo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Relación N:M — una escuela puede tener varias problemáticas
CREATE TABLE IF NOT EXISTS escuela_problematica (
  escuela_id      BIGINT UNSIGNED NOT NULL,
  problematica_id INT UNSIGNED NOT NULL,
  severidad       ENUM('baja','media','alta') NOT NULL DEFAULT 'media',
  origen          VARCHAR(80) NULL COMMENT 'observación museo, encuesta, etc.',
  notas           TEXT NULL,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (escuela_id, problematica_id),
  CONSTRAINT fk_ep_escuela FOREIGN KEY (escuela_id) REFERENCES escuelas(id) ON DELETE CASCADE,
  CONSTRAINT fk_ep_prob FOREIGN KEY (problematica_id) REFERENCES problematicas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Lista de espera / invitaciones (esqueleto MVP)
CREATE TABLE IF NOT EXISTS lista_espera (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  escuela_id   BIGINT UNSIGNED NOT NULL,
  motivo       VARCHAR(255) NULL,
  contacto     VARCHAR(180) NULL,
  telefono     VARCHAR(40) NULL,
  estado       ENUM('pendiente','invitada','confirmada','atendida','cancelada') NOT NULL DEFAULT 'pendiente',
  problematica_foco_id INT UNSIGNED NULL,
  fecha_alta   DATE NOT NULL,
  notas        TEXT NULL,
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_lista_estado (estado),
  CONSTRAINT fk_lista_escuela FOREIGN KEY (escuela_id) REFERENCES escuelas(id) ON DELETE CASCADE,
  CONSTRAINT fk_lista_prob FOREIGN KEY (problematica_foco_id) REFERENCES problematicas(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO problematicas (codigo, nombre, descripcion) VALUES
  ('violencia', 'Violencia / entorno inseguro', 'Zona o comunidad con incidencia de violencia relevante para el enfoque museístico'),
  ('bullying', 'Bullying / convivencia', 'Problemas de convivencia escolar'),
  ('adicciones', 'Adicciones / prevención', 'Prevención de adicciones'),
  ('migracion', 'Migración / movilidad', 'Comunidades con alta movilidad o contexto migrante'),
  ('inclusion', 'Inclusión / diversidad', 'Necesidades de inclusión o diversidad'),
  ('ciencia', 'Interés STEM / ciencia', 'Escuelas prioritarias para material científico / STEM')
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre);

-- ver tambien migration_fuentes.mysql.sql
CREATE TABLE IF NOT EXISTS fuentes_datos (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  codigo VARCHAR(40) NOT NULL,
  nombre VARCHAR(120) NOT NULL,
  tipo VARCHAR(40) NOT NULL DEFAULT 'csv_url',
  url TEXT NULL,
  auth_tipo VARCHAR(40) NOT NULL DEFAULT 'none',
  auth_usuario VARCHAR(180) NULL,
  auth_secreto TEXT NULL,
  auth_header_name VARCHAR(80) DEFAULT 'Authorization',
  auth_query_param VARCHAR(80) NULL,
  field_map JSON NOT NULL,
  filtros_json JSON NOT NULL,
  activa TINYINT(1) NOT NULL DEFAULT 1,
  notas TEXT NULL,
  ultimo_sync_at TIMESTAMP NULL,
  ultimo_sync_ok TINYINT(1) NULL,
  ultimo_sync_msg TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_fuentes_codigo (codigo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
