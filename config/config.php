<?php
// ── Base de données ───────────────────────────────────────────
define('DB_HOST',    'localhost');
define('DB_NAME',    'trading_journal');  // ← local XAMPP
define('DB_USER',    'root');
define('DB_PASS',    '');
define('DB_CHARSET', 'utf8mb4');

// ── Application ───────────────────────────────────────────────
define('APP_NAME', 'Aurum Journal');

// APP_URL auto-détecté
$_s    = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$_h    = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
define('APP_URL', $_s . '://' . $_h . $_base);
define('VIEWS_PATH', ROOT . '/app/views');

// ── Email SMTP Gmail (local) ──────────────────────────────────
define('MAIL_HOST',      'smtp.gmail.com');
define('MAIL_PORT',      465);
define('MAIL_USER',      'moukassavann5@gmail.com');
define('MAIL_PASS',      'maenuhxvizwmqsdg');
define('MAIL_FROM',      'moukassavann5@gmail.com');
define('MAIL_FROM_NAME', 'Aurum Journal');
define('ADMIN_EMAIL',    'moukassavann5@gmail.com');
define('MAIL_DEBUG',     false);

// ── Sécurité sessions ─────────────────────────────────────────
define('SESSION_TIMEOUT', 7200); // 2 heures d'inactivité

// ── Abonnements & Tarifs ──────────────────────────────────────
define('PRICE_MONTHLY',     10.00);   // €/mois
define('PRICE_ANNUAL',     100.00);   // €/an
define('GRACE_DAYS',            3);   // jours de grâce après expiration

// ── Stripe ────────────────────────────────────────────────────
define('STRIPE_PUBLIC_KEY',  'pk_test_VOTRE_CLE_PUBLIQUE_STRIPE');
define('STRIPE_SECRET_KEY',  'sk_test_VOTRE_CLE_SECRETE_STRIPE');
define('STRIPE_WEBHOOK_SECRET', 'whsec_VOTRE_SECRET_WEBHOOK');

// ── PayPal ────────────────────────────────────────────────────
define('PAYPAL_CLIENT_ID',     'VOTRE_CLIENT_ID_PAYPAL');
define('PAYPAL_CLIENT_SECRET', 'VOTRE_CLIENT_SECRET_PAYPAL');
define('PAYPAL_MODE',          'sandbox');
