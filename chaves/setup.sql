-- ============================================================
-- CRUD App — Setup do Banco de Dados
-- Projeto: Servidor PHP + MySQL + ESP32 + LDR
-- Execute no phpMyAdmin ou via MySQL CLI
-- ============================================================

CREATE DATABASE IF NOT EXISTS projeto_chaves
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE projeto_chaves;

-- ============================================================
-- Remoção das tabelas antigas
-- Ordem correta por causa das chaves estrangeiras
-- ============================================================

DROP TABLE IF EXISTS iot_commands;
DROP TABLE IF EXISTS iot_readings;
DROP TABLE IF EXISTS iot_devices;
DROP TABLE IF EXISTS posts;
DROP TABLE IF EXISTS users;

-- ============================================================
-- Tabela: users
-- ============================================================

CREATE TABLE users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100)  NOT NULL,
    email      VARCHAR(150)  NOT NULL UNIQUE,
    password   VARCHAR(255)  NOT NULL,
    role       ENUM('admin', 'editor', 'visitor') NOT NULL DEFAULT 'visitor',
    job        VARCHAR(100)  DEFAULT NULL,
    active     TINYINT(1)    NOT NULL DEFAULT 1,
    created_at TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_role   (role),
    INDEX idx_active (active)
);

-- ============================================================
-- Tabela: posts
-- ============================================================

CREATE TABLE posts (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT          NOT NULL,
    title      VARCHAR(200) NOT NULL,
    slug       VARCHAR(220) NOT NULL,
    content    TEXT,
    status     ENUM('draft', 'published', 'archived') NOT NULL DEFAULT 'draft',
    created_at TIMESTAMP   DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP   DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uk_slug      (slug),
    INDEX      idx_status   (status),
    INDEX      idx_user_id  (user_id),

    CONSTRAINT fk_posts_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
);

-- ============================================================
-- Tabela: iot_devices
-- Guarda o estado atual do dispositivo IoT
-- ============================================================

CREATE TABLE iot_devices (
    id            INT AUTO_INCREMENT PRIMARY KEY,

    device_id     VARCHAR(64) NOT NULL UNIQUE,

    -- Campo antigo mantido por compatibilidade
    button        TINYINT(1) NOT NULL DEFAULT 0,

    -- Novos campos para o LDR
    ldr_digital   TINYINT(1) NOT NULL DEFAULT 0,
    ldr_analog    INT        NOT NULL DEFAULT 0,

    -- Saída digital LED GPIO 5
    led           TINYINT(1) NOT NULL DEFAULT 0,

    -- Última comunicação do ESP32
    last_seen     DATETIME DEFAULT NULL,

    created_at    DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_device_id   (device_id),
    INDEX idx_last_seen   (last_seen),
    INDEX idx_led         (led),
    INDEX idx_ldr_digital (ldr_digital)
);

-- ============================================================
-- Tabela: iot_readings
-- Guarda o histórico das leituras do ESP32
-- ============================================================

CREATE TABLE iot_readings (
    id            INT AUTO_INCREMENT PRIMARY KEY,

    device_id     VARCHAR(64) NOT NULL,

    button        TINYINT(1) NOT NULL DEFAULT 0,
    ldr_digital   TINYINT(1) NOT NULL DEFAULT 0,
    ldr_analog    INT        NOT NULL DEFAULT 0,
    led           TINYINT(1) NOT NULL DEFAULT 0,

    created_at    DATETIME DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_device_id   (device_id),
    INDEX idx_created_at  (created_at),

    CONSTRAINT fk_iot_readings_device
        FOREIGN KEY (device_id) REFERENCES iot_devices(device_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
);

-- ============================================================
-- Tabela: iot_commands
-- Guarda comandos pendentes para o ESP32
-- Exemplo: ligar/desligar LED
-- ============================================================

CREATE TABLE iot_commands (
    id          INT AUTO_INCREMENT PRIMARY KEY,

    device_id   VARCHAR(64) NOT NULL,
    command     VARCHAR(64) NOT NULL,
    value       TINYINT     NOT NULL DEFAULT 0,

    executed    TINYINT(1)  NOT NULL DEFAULT 0,

    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    executed_at DATETIME DEFAULT NULL,

    INDEX idx_device_pending (device_id, executed),
    INDEX idx_created_at     (created_at),

    CONSTRAINT fk_iot_commands_device
        FOREIGN KEY (device_id) REFERENCES iot_devices(device_id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
);

-- ============================================================
-- Usuário administrador padrão
-- Senha: admin123
-- Hash gerado com password_hash('admin123', PASSWORD_DEFAULT)
-- ============================================================

INSERT INTO users (
    name,
    email,
    password,
    role,
    job,
    active
) VALUES (
    'Administrador',
    'admin@ifsp.edu.br',
    '$2y$10$eImiTXuWVxfM37uY4JANjQ==',
    'admin',
    'Administrador do Sistema',
    1
);

-- ============================================================
-- Dispositivo padrão para testes
-- ============================================================

INSERT IGNORE INTO iot_devices (
    device_id,
    button,
    ldr_digital,
    ldr_analog,
    led,
    last_seen
) VALUES (
    'esp32-01',
    0,
    0,
    0,
    0,
    NULL
);