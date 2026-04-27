USE trading_journal;

-- Table abonnements
CREATE TABLE IF NOT EXISTS subscriptions (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT           NOT NULL UNIQUE,
    plan            ENUM('monthly','annual','free') NOT NULL DEFAULT 'monthly',
    status          ENUM('active','grace','expired','cancelled') NOT NULL DEFAULT 'expired',
    free_access     TINYINT(1)    NOT NULL DEFAULT 0,   -- accès gratuit offert par admin
    starts_at       DATETIME,
    expires_at      DATETIME,
    grace_until     DATETIME,                            -- expiration + 3 jours
    payment_method  ENUM('stripe','paypal','admin') DEFAULT NULL,
    stripe_id       VARCHAR(255) DEFAULT NULL,           -- Stripe subscription/payment ID
    paypal_id       VARCHAR(255) DEFAULT NULL,           -- PayPal order ID
    amount_paid     DECIMAL(8,2) DEFAULT 0.00,
    currency        VARCHAR(3) DEFAULT 'EUR',
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_status (status),
    INDEX idx_expires (expires_at)
);

-- Table historique des paiements
CREATE TABLE IF NOT EXISTS payments (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT           NOT NULL,
    plan            ENUM('monthly','annual') NOT NULL,
    amount          DECIMAL(8,2)  NOT NULL,
    currency        VARCHAR(3)    NOT NULL DEFAULT 'EUR',
    payment_method  ENUM('stripe','paypal') NOT NULL,
    payment_id      VARCHAR(255)  NOT NULL,
    status          ENUM('pending','completed','failed','refunded') NOT NULL DEFAULT 'pending',
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_payment_id (payment_id)
);
