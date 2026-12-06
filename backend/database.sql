-- =========================================================
-- Agenda de Contactos Full Stack - Script de base de datos
-- MySQL 5.7+ / MariaDB 10.3+
-- Ejecutar dentro de la base de datos creada en el hosting
-- (en AlwaysData la BD se crea desde el panel, p. ej. equipo1_agenda).
-- =========================================================

-- CREATE DATABASE IF NOT EXISTS agenda_contactos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE agenda_contactos;

SET NAMES utf8mb4;

DROP TABLE IF EXISTS contactos;
DROP TABLE IF EXISTS usuarios;

CREATE TABLE usuarios (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    nombre_de_usuario VARCHAR(50)  NOT NULL UNIQUE,
    password          VARCHAR(255) NOT NULL,          -- hash generado con password_hash()
    foto              VARCHAR(255) NULL,
    token             VARCHAR(255) NULL,
    token_expiracion  DATETIME     NULL,
    fecha_registro    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_usuarios_token (token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE contactos (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id     INT          NOT NULL,
    nombre         VARCHAR(100) NOT NULL,
    apellido       VARCHAR(100) NULL,
    telefono       VARCHAR(20)  NOT NULL,
    email          VARCHAR(120) NULL,
    direccion      VARCHAR(255) NULL,
    notas          TEXT         NULL,
    foto           VARCHAR(255) NOT NULL,
    fecha_creacion TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_contactos_usuario (usuario_id),
    CONSTRAINT fk_contactos_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
