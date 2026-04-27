USE trading_journal;

-- Colonne screenshot sur les trades
ALTER TABLE trades
    ADD COLUMN IF NOT EXISTS screenshot VARCHAR(255) DEFAULT NULL;

-- Table pour limiter les tentatives de login (brute force)
CREATE TABLE IF NOT EXISTS login_attempts (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    ip         VARCHAR(45) NOT NULL,
    email      VARCHAR(150) NOT NULL,
    attempted_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ip_email (ip, email),
    INDEX idx_attempted_at (attempted_at)
);
