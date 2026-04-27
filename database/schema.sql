CREATE DATABASE IF NOT EXISTS trading_journal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE trading_journal;

CREATE TABLE IF NOT EXISTS users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    username   VARCHAR(50)   NOT NULL UNIQUE,
    email      VARCHAR(150)  NOT NULL UNIQUE,
    password   VARCHAR(255)  NOT NULL,
    capital    DECIMAL(12,2) NOT NULL DEFAULT 1000.00,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS trades (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT           NOT NULL,
    date       DATE          NOT NULL,
    pair       VARCHAR(20)   NOT NULL DEFAULT 'XAU/USD',
    direction  ENUM('LONG','SHORT') NOT NULL,
    result     ENUM('win','loss','be') NOT NULL,
    pnl        DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    rr         VARCHAR(10),
    setup      VARCHAR(100),
    note       TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_date   (user_id, date),
    INDEX idx_user_result (user_id, result)
);

CREATE OR REPLACE VIEW v_user_stats AS
SELECT
    user_id,
    COUNT(*)                                                                   AS total_trades,
    COALESCE(SUM(pnl), 0)                                                      AS total_pnl,
    SUM(CASE WHEN result='win'  THEN 1 ELSE 0 END)                             AS wins,
    SUM(CASE WHEN result='loss' THEN 1 ELSE 0 END)                             AS losses,
    SUM(CASE WHEN result='be'   THEN 1 ELSE 0 END)                             AS bes,
    ROUND(
        SUM(CASE WHEN result='win' THEN 1 ELSE 0 END) * 100.0 /
        NULLIF(SUM(CASE WHEN result != 'be' THEN 1 ELSE 0 END), 0)
    , 1)                                                                        AS win_rate,
    COALESCE(AVG(CASE WHEN result='win'  THEN pnl END), 0)                     AS avg_win,
    COALESCE(AVG(CASE WHEN result='loss' THEN pnl END), 0)                     AS avg_loss,
    COALESCE(MAX(pnl), 0)                                                      AS best_trade,
    COALESCE(MIN(pnl), 0)                                                      AS worst_trade
FROM trades
GROUP BY user_id;
