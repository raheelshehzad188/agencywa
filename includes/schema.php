<?php
/**
 * AgencyWA — separate agency site (own DB). Talks to CenterWA via API + webhooks.
 */

declare(strict_types=1);

return [
    // owners
    "CREATE TABLE IF NOT EXISTS owners (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      name VARCHAR(120) NOT NULL,
      email VARCHAR(190) NOT NULL,
      password VARCHAR(255) NOT NULL,
      created_at DATETIME NOT NULL,
      UNIQUE KEY owners_email_unique (email)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    // end users (agency customers)
    "CREATE TABLE IF NOT EXISTS users (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      name VARCHAR(120) NOT NULL,
      email VARCHAR(190) NOT NULL,
      phone VARCHAR(32) NULL DEFAULT NULL,
      password VARCHAR(255) NOT NULL,
      status ENUM('active','disabled') NOT NULL DEFAULT 'active',
      created_at DATETIME NOT NULL,
      updated_at DATETIME NOT NULL,
      UNIQUE KEY users_email_unique (email)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    // local mirror of CenterWA sessions
    "CREATE TABLE IF NOT EXISTS sessions (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      user_id INT UNSIGNED NULL DEFAULT NULL,
      session_name VARCHAR(120) NOT NULL,
      display_name VARCHAR(120) NULL DEFAULT NULL,
      public_token VARCHAR(64) NOT NULL,
      phone VARCHAR(32) NULL DEFAULT NULL,
      status VARCHAR(32) NOT NULL DEFAULT 'pending',
      qr_code LONGTEXT NULL DEFAULT NULL,
      connected_at DATETIME NULL DEFAULT NULL,
      disconnected_at DATETIME NULL DEFAULT NULL,
      last_activity DATETIME NULL DEFAULT NULL,
      created_at DATETIME NOT NULL,
      updated_at DATETIME NOT NULL,
      UNIQUE KEY sessions_name_unique (session_name),
      UNIQUE KEY sessions_token_unique (public_token),
      KEY sessions_user_id (user_id),
      KEY sessions_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS messages (
      id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      session_id INT UNSIGNED NOT NULL,
      message_id VARCHAR(120) NULL DEFAULT NULL,
      direction ENUM('inbound','outbound') NOT NULL DEFAULT 'inbound',
      from_number VARCHAR(64) NULL DEFAULT NULL,
      to_number VARCHAR(64) NULL DEFAULT NULL,
      message_type VARCHAR(40) NOT NULL DEFAULT 'text',
      text TEXT NULL DEFAULT NULL,
      status VARCHAR(40) NULL DEFAULT NULL,
      raw_payload LONGTEXT NULL DEFAULT NULL,
      created_at DATETIME NOT NULL,
      KEY messages_session_id (session_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS webhook_logs (
      id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      event VARCHAR(100) NOT NULL,
      session_name VARCHAR(120) NULL DEFAULT NULL,
      payload LONGTEXT NULL DEFAULT NULL,
      headers LONGTEXT NULL DEFAULT NULL,
      response LONGTEXT NULL DEFAULT NULL,
      ip VARCHAR(64) NULL DEFAULT NULL,
      created_at DATETIME NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    "CREATE TABLE IF NOT EXISTS settings (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      setting_key VARCHAR(100) NOT NULL,
      setting_value TEXT NULL DEFAULT NULL,
      UNIQUE KEY settings_key_unique (setting_key)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
];
