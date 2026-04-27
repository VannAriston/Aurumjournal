USE trading_journal;

-- Colonne période d'essai sur users
ALTER TABLE users
    ADD COLUMN IF NOT EXISTS trial_ends_at   DATETIME DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS trial_notified  TINYINT(1) NOT NULL DEFAULT 0;  -- email fin essai envoyé

-- Colonne free_granted_at sur subscriptions (pour compter les jours gratuits)
ALTER TABLE subscriptions
    ADD COLUMN IF NOT EXISTS free_granted_at DATETIME DEFAULT NULL;

-- Mettre à jour les utilisateurs existants avec une période d'essai déjà expirée
-- (ils ont été créés avant cette fonctionnalité)
UPDATE users SET trial_ends_at = DATE_ADD(created_at, INTERVAL 7 DAY)
WHERE trial_ends_at IS NULL;
