CREATE DATABASE IF NOT EXISTS bank_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bank_system;

CREATE TABLE admins (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(120) NOT NULL,
 email VARCHAR(190) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE users (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(120) NOT NULL,
 email VARCHAR(190) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 account_number CHAR(10) NOT NULL UNIQUE,
 balance DECIMAL(15,2) NOT NULL DEFAULT 0.00,
 status ENUM('pending','active','blocked') NOT NULL DEFAULT 'pending',
 email_verified_at DATETIME NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_users_status(status)
) ENGINE=InnoDB;

CREATE TABLE otp_codes (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 purpose ENUM('registration','login','transfer') NOT NULL,
 code_hash VARCHAR(255) NOT NULL,
 attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
 expires_at DATETIME NOT NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_otp_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 INDEX idx_otp_lookup(user_id,purpose,expires_at)
) ENGINE=InnoDB;

CREATE TABLE pending_transfers (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 sender_id BIGINT UNSIGNED NOT NULL,
 receiver_id BIGINT UNSIGNED NOT NULL,
 amount DECIMAL(15,2) NOT NULL,
 otp_hash VARCHAR(255) NOT NULL,
 attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
 expires_at DATETIME NOT NULL,
 consumed_at DATETIME NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_pt_sender FOREIGN KEY(sender_id) REFERENCES users(id),
 CONSTRAINT fk_pt_receiver FOREIGN KEY(receiver_id) REFERENCES users(id),
 INDEX idx_pending_sender(sender_id,expires_at)
) ENGINE=InnoDB;

CREATE TABLE transactions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 reference CHAR(24) NOT NULL,
 user_id BIGINT UNSIGNED NOT NULL,
 counterparty_id BIGINT UNSIGNED NULL,
 type ENUM('deposit','withdrawal','transfer_debit','transfer_credit') NOT NULL,
 amount DECIMAL(15,2) NOT NULL,
 status ENUM('completed','reversed') NOT NULL DEFAULT 'completed',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_tx_user FOREIGN KEY(user_id) REFERENCES users(id),
 CONSTRAINT fk_tx_counterparty FOREIGN KEY(counterparty_id) REFERENCES users(id),
 INDEX idx_tx_user_date(user_id,created_at),
 INDEX idx_tx_reference(reference)
) ENGINE=InnoDB;

-- Local demo admin: admin@bank.local / password
-- Replace this hash and password immediately if exposing the app beyond localhost.
INSERT INTO admins(name,email,password_hash) VALUES
('System Administrator','admin@bank.local','$2y$12$XV7h0g6qMInpQWhoOgb9BOpjplWv/2ZB2IWa5Zf3YX0ws6Tn/Lac2');
