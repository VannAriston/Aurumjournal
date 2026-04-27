USE trading_journal;

-- Demandes d'inscription
CREATE TABLE IF NOT EXISTS registration_requests (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    username   VARCHAR(50)  NOT NULL,
    email      VARCHAR(150) NOT NULL UNIQUE,
    message    TEXT,
    status     ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_status (status)
);

-- Codes d'invitation (générés par l'admin après approbation)
CREATE TABLE IF NOT EXISTS invite_codes (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    code        VARCHAR(20) NOT NULL UNIQUE,
    email       VARCHAR(150) NOT NULL,
    request_id  INT NOT NULL,
    used        TINYINT(1) NOT NULL DEFAULT 0,
    expires_at  DATETIME NOT NULL,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (request_id) REFERENCES registration_requests(id) ON DELETE CASCADE,
    INDEX idx_code (code),
    INDEX idx_email (email)
);
