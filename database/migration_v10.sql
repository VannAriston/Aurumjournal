USE trading_journal;

-- Checklists de stratégie
CREATE TABLE IF NOT EXISTS strategy_checklists (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT          NOT NULL,
    name       VARCHAR(100) NOT NULL,
    position   INT          NOT NULL DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id)
);

-- Items de chaque checklist
CREATE TABLE IF NOT EXISTS strategy_items (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    checklist_id INT          NOT NULL,
    user_id      INT          NOT NULL,
    label        VARCHAR(200) NOT NULL,
    checked      TINYINT(1)   NOT NULL DEFAULT 0,
    position     INT          NOT NULL DEFAULT 0,
    FOREIGN KEY (checklist_id) REFERENCES strategy_checklists(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)      REFERENCES users(id)                ON DELETE CASCADE,
    INDEX idx_checklist_id (checklist_id)
);
