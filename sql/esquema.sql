-- Barbería Contrapelo (negocio ficticio) · Esquema de la base de datos
-- MySQL / MariaDB (XAMPP), InnoDB, utf8mb4_spanish_ci.
-- Lo ejecuta instalar.php. También vale desde la consola:
--   C:\xampp\mysql\bin\mysql.exe -u root < sql\esquema.sql
-- Las fechas se guardan como DATETIME en hora local de Europe/Madrid calculada en PHP
-- (no se toca la zona horaria de MySQL).

CREATE DATABASE IF NOT EXISTS barberia_contrapelo CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci;
USE barberia_contrapelo;

CREATE TABLE servicios (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre        VARCHAR(80)  NOT NULL,
  descripcion   VARCHAR(160) NULL,
  duracion_min  SMALLINT UNSIGNED NOT NULL,
  precio_cent   INT UNSIGNED NOT NULL,
  destacado     TINYINT(1) NOT NULL DEFAULT 0,
  activo        TINYINT(1) NOT NULL DEFAULT 1,
  orden         SMALLINT NOT NULL DEFAULT 0,
  creado_en     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

CREATE TABLE barberos (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre         VARCHAR(60) NOT NULL,
  especialidad   VARCHAR(80) NULL,
  dias_trabajo   VARCHAR(13) NOT NULL DEFAULT '2,3,4,5,6',
  usuario        VARCHAR(40) NULL UNIQUE,
  password_hash  VARCHAR(255) NULL,
  rol            ENUM('barbero','admin') NOT NULL DEFAULT 'barbero',
  activo         TINYINT(1) NOT NULL DEFAULT 1,
  orden          SMALLINT NOT NULL DEFAULT 0,
  creado_en      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

CREATE TABLE horario (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  dia_semana   TINYINT UNSIGNED NOT NULL,
  hora_inicio  TIME NOT NULL,
  hora_fin     TIME NOT NULL,
  INDEX (dia_semana)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

CREATE TABLE dias_cerrados (
  id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  fecha   DATE NOT NULL UNIQUE,
  motivo  VARCHAR(80) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

CREATE TABLE clientes (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre     VARCHAR(80) NOT NULL,
  telefono   VARCHAR(15) NOT NULL UNIQUE,
  notas      TEXT NULL,
  creado_en  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

CREATE TABLE citas (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cliente_id     INT UNSIGNED NOT NULL,
  barbero_id     INT UNSIGNED NOT NULL,
  servicio_id    INT UNSIGNED NOT NULL,
  inicio         DATETIME NOT NULL,
  fin            DATETIME NOT NULL,
  duracion_min   SMALLINT UNSIGNED NOT NULL,
  precio_cent    INT UNSIGNED NOT NULL,
  estado         ENUM('pendiente','hecha','cancelada','no_presentado') NOT NULL DEFAULT 'pendiente',
  cancelada_por  ENUM('cliente','barberia') NULL,
  nota_cliente   VARCHAR(200) NULL,
  codigo         CHAR(6)  NOT NULL UNIQUE,
  token          CHAR(32) NOT NULL UNIQUE,
  creado_en      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_barbero_inicio (barbero_id, inicio),
  INDEX idx_inicio (inicio),
  INDEX idx_cliente (cliente_id, inicio),
  FOREIGN KEY (cliente_id)  REFERENCES clientes(id),
  FOREIGN KEY (barbero_id)  REFERENCES barberos(id),
  FOREIGN KEY (servicio_id) REFERENCES servicios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;

CREATE TABLE intentos (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tipo       ENUM('login','cancelar') NOT NULL,
  ip         VARCHAR(45) NOT NULL,
  creado_en  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (tipo, ip, creado_en)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_spanish_ci;
