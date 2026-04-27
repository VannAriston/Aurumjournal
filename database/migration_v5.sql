USE trading_journal;

-- Colonne rôle utilisateur (user / admin)
ALTER TABLE users
    ADD COLUMN IF NOT EXISTS role ENUM('user','admin') NOT NULL DEFAULT 'user';

-- Premier utilisateur devient admin (à ajuster selon ton ID)
-- UPDATE users SET role='admin' WHERE id=1;
