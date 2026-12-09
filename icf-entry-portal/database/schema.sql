CREATE DATABASE IF NOT EXISTS icf_entry_portal
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE icf_entry_portal;

CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name VARCHAR(120) NOT NULL,
    username VARCHAR(40) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'staff') NOT NULL DEFAULT 'staff',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_username (username),
    KEY idx_users_role (role)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS entries (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    entry_code VARCHAR(40) NOT NULL,
    visitor_name VARCHAR(120) NOT NULL,
    phone_number VARCHAR(20) NOT NULL,
    destination_unit ENUM('LHB', 'SHL', 'FUR') NOT NULL,
    place VARCHAR(160) NOT NULL,
    purpose_of_visit VARCHAR(500) NOT NULL,
    other_details TEXT NULL,
    created_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_entries_entry_code (entry_code),
    KEY idx_entries_name (visitor_name),
    KEY idx_entries_phone (phone_number),
    KEY idx_entries_unit (destination_unit),
    KEY idx_entries_created_at (created_at),
    CONSTRAINT fk_entries_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS entry_attachments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    entry_id BIGINT UNSIGNED NOT NULL,
    document_type ENUM('aadhaar', 'pan', 'ration_card', 'driving_licence', 'employee_id', 'other') NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    stored_name VARCHAR(80) NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    file_size BIGINT UNSIGNED NOT NULL,
    uploaded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_entry_document_type (entry_id, document_type),
    CONSTRAINT fk_attachments_entry FOREIGN KEY (entry_id) REFERENCES entries(id) ON DELETE CASCADE
) ENGINE=InnoDB;
