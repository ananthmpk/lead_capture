
CREATE DATABASE IF NOT EXISTS lead_capture_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE lead_capture_db;

-- ── Users ─────────────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS users (
    id         INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    name       VARCHAR(100)    NOT NULL,
    email      VARCHAR(150)    NOT NULL,
    password   VARCHAR(255)    NOT NULL,  -- bcrypt hash
    created_at DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Leads ─────────────────────────────────────────────────────

CREATE TABLE IF NOT EXISTS leads (
    id         INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    user_id    INT UNSIGNED    NOT NULL,
    name       VARCHAR(100)    NOT NULL,
    email      VARCHAR(150)    NOT NULL,
    phone      VARCHAR(20)     NOT NULL,
    source     VARCHAR(50)     NOT NULL,  -- website, referral, social, email, phone, other
    notes      TEXT,
    status     VARCHAR(20)     NOT NULL DEFAULT 'new',  -- new, contacted, qualified, converted, lost
    created_at DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    KEY idx_leads_user_id  (user_id),
    KEY idx_leads_status   (status),
    KEY idx_leads_source   (source),
    KEY idx_leads_created  (created_at),

    CONSTRAINT fk_leads_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Rate Limits ───────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS rate_limits (
    ip_address    VARCHAR(45)  NOT NULL,  
    window_start  INT UNSIGNED NOT NULL,  
    request_count SMALLINT     NOT NULL DEFAULT 1,

    PRIMARY KEY (ip_address, window_start)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── Sample Admin User ─────────────────────────────────────────
-- Password: admin123  (bcrypt hash)
INSERT INTO users (name, email, password) VALUES
(
    'Admin User',
    'admin@example.com',
    '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'
);
