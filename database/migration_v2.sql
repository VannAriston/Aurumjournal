USE trading_journal;

-- Colonne objectif mensuel sur les utilisateurs
ALTER TABLE users
    ADD COLUMN IF NOT EXISTS monthly_goal DECIMAL(10,2) NOT NULL DEFAULT 0.00;

-- Table objectifs mensuels par mois (pour historique)
CREATE TABLE IF NOT EXISTS monthly_goals (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT           NOT NULL,
    month      CHAR(7)       NOT NULL,
    goal       DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_user_month (user_id, month),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
