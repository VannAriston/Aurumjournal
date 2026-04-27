USE trading_journal;

-- Table transactions (dépôts et retraits manuels)
CREATE TABLE IF NOT EXISTS transactions (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT           NOT NULL,
    date       DATE          NOT NULL,
    type       ENUM('deposit','withdrawal') NOT NULL,
    amount     DECIMAL(10,2) NOT NULL,
    note       VARCHAR(255),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_tx_user_date (user_id, date)
);

-- Bloc-notes par utilisateur (4 sections fixes)
CREATE TABLE IF NOT EXISTS notebook (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT  NOT NULL UNIQUE,
    objectives   TEXT,
    notes        TEXT,
    trading_rules TEXT,
    mental_journal TEXT,
    updated_at   DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Objectif mensuel en % + capital de début de mois
ALTER TABLE monthly_goals
    ADD COLUMN IF NOT EXISTS goal_pct  DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    ADD COLUMN IF NOT EXISTS start_capital DECIMAL(12,2) NOT NULL DEFAULT 0.00;

-- Colonne capital_initial sur users (capital de départ avant tout trade/transaction)
ALTER TABLE users
    ADD COLUMN IF NOT EXISTS capital_initial DECIMAL(12,2) NOT NULL DEFAULT 1000.00;

-- S'assurer que monthly_goal existe
ALTER TABLE users
    ADD COLUMN IF NOT EXISTS monthly_goal DECIMAL(10,2) NOT NULL DEFAULT 0.00;
