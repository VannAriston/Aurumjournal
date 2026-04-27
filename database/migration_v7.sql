USE trading_journal;

-- Table rate limiting générique (login déjà dans login_attempts)
CREATE TABLE IF NOT EXISTS rate_limits (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    action       VARCHAR(50)  NOT NULL,
    ip           VARCHAR(45)  NOT NULL,
    identifier   VARCHAR(255) NOT NULL DEFAULT '',
    attempted_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_action_ip (action, ip),
    INDEX idx_attempted_at (attempted_at)
);
