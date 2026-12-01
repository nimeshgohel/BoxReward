-- BoxReward schema. Importing this file DELETES and recreates the boxreward tables.
CREATE DATABASE IF NOT EXISTS boxreward CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE boxreward;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS rate_limits, password_resets, settings, admin_activity_logs, fraud_logs,
    point_transactions, reward_redemptions, rewards, product_codes, product_batches, products, users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(100) NOT NULL,
    email           VARCHAR(190) NOT NULL,
    phone           VARCHAR(20) NULL,
    password_hash   VARCHAR(255) NOT NULL,
    role            ENUM('customer','admin') NOT NULL DEFAULT 'customer',
    points_balance  INT UNSIGNED NOT NULL DEFAULT 0,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_role_created (role, created_at)
) ENGINE=InnoDB;

CREATE TABLE products (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sku          VARCHAR(40) NOT NULL,
    name         VARCHAR(120) NOT NULL,
    description  TEXT NULL,
    points       INT UNSIGNED NOT NULL,
    image        VARCHAR(255) NULL,
    is_active    TINYINT(1) NOT NULL DEFAULT 1,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_products_sku (sku)
) ENGINE=InnoDB;

CREATE TABLE product_batches (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id  INT UNSIGNED NOT NULL,
    batch_code  VARCHAR(40) NOT NULL,
    quantity    INT UNSIGNED NOT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_batches_code (batch_code),
    CONSTRAINT fk_batches_product FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;

CREATE TABLE product_codes (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id      INT UNSIGNED NOT NULL,
    batch_id        INT UNSIGNED NOT NULL,
    code            CHAR(18) NOT NULL,
    status          ENUM('unused','redeemed','disabled') NOT NULL DEFAULT 'unused',
    redeemed_by     INT UNSIGNED NULL,
    redeemed_at     DATETIME NULL,
    points_awarded  INT UNSIGNED NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_codes_code (code),
    KEY idx_codes_status (status),
    KEY idx_codes_batch (batch_id, status),
    KEY idx_codes_user (redeemed_by),
    CONSTRAINT fk_codes_product FOREIGN KEY (product_id) REFERENCES products(id),
    CONSTRAINT fk_codes_batch FOREIGN KEY (batch_id) REFERENCES product_batches(id),
    CONSTRAINT fk_codes_user FOREIGN KEY (redeemed_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE rewards (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title            VARCHAR(120) NOT NULL,
    description      VARCHAR(500) NOT NULL,
    type             ENUM('voucher','discount','merchandise','offer') NOT NULL,
    points_required  INT UNSIGNED NOT NULL,
    stock            INT UNSIGNED NOT NULL DEFAULT 0,
    image            VARCHAR(255) NOT NULL,
    is_featured      TINYINT(1) NOT NULL DEFAULT 0,
    is_active        TINYINT(1) NOT NULL DEFAULT 1,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_rewards_active (is_active, points_required)
) ENGINE=InnoDB;

CREATE TABLE reward_redemptions (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id        INT UNSIGNED NOT NULL,
    reward_id      INT UNSIGNED NOT NULL,
    reference      VARCHAR(30) NOT NULL,
    request_token  CHAR(32) NOT NULL,
    points_spent   INT UNSIGNED NOT NULL,
    status         ENUM('pending','fulfilled','cancelled') NOT NULL DEFAULT 'pending',
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_redemptions_reference (reference),
    UNIQUE KEY uq_redemptions_request (user_id, request_token),
    KEY idx_redemptions_created (created_at),
    CONSTRAINT fk_redemptions_user FOREIGN KEY (user_id) REFERENCES users(id),
    CONSTRAINT fk_redemptions_reward FOREIGN KEY (reward_id) REFERENCES rewards(id)
) ENGINE=InnoDB;

CREATE TABLE point_transactions (
    id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id          INT UNSIGNED NOT NULL,
    type             ENUM('earn','redeem','adjust') NOT NULL,
    points           INT NOT NULL,
    balance_after    INT UNSIGNED NOT NULL,
    product_code_id  BIGINT UNSIGNED NULL,
    redemption_id    INT UNSIGNED NULL,
    description      VARCHAR(190) NOT NULL,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_tx_code (product_code_id),
    UNIQUE KEY uq_tx_redemption (redemption_id),
    KEY idx_tx_user (user_id, created_at),
    CONSTRAINT fk_tx_user FOREIGN KEY (user_id) REFERENCES users(id),
    CONSTRAINT fk_tx_code FOREIGN KEY (product_code_id) REFERENCES product_codes(id),
    CONSTRAINT fk_tx_redemption FOREIGN KEY (redemption_id) REFERENCES reward_redemptions(id)
) ENGINE=InnoDB;

CREATE TABLE fraud_logs (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NULL,
    event_type  VARCHAR(40) NOT NULL,
    severity    ENUM('low','medium','high') NOT NULL,
    code_hint   VARCHAR(20) NULL,
    details     VARCHAR(255) NOT NULL,
    ip_address  VARCHAR(45) NOT NULL,
    user_agent  VARCHAR(255) NOT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_fraud_created (created_at),
    KEY idx_fraud_user (user_id, event_type),
    CONSTRAINT fk_fraud_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE admin_activity_logs (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id    INT UNSIGNED NOT NULL,
    action      VARCHAR(80) NOT NULL,
    details     VARCHAR(500) NULL,
    ip_address  VARCHAR(45) NOT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_admin_logs_created (created_at),
    CONSTRAINT fk_admin_logs_user FOREIGN KEY (admin_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE settings (
    setting_key    VARCHAR(60) PRIMARY KEY,
    setting_value  VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE password_resets (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    token_hash  CHAR(64) NOT NULL,
    expires_at  DATETIME NOT NULL,
    used_at     DATETIME NULL,
    UNIQUE KEY uq_resets_token (token_hash),
    CONSTRAINT fk_resets_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE rate_limits (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    bucket      CHAR(64) NOT NULL,
    created_at  DATETIME NOT NULL,
    KEY idx_rate_bucket (bucket, created_at)
) ENGINE=InnoDB;
