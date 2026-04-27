<?php
// ── Base de données ───────────────────────────────────────────
define('DB_HOST',    'localhost');
define('DB_NAME',    'trading_journal');
define('DB_USER',    'root');       // ← ton user MySQL
define('DB_PASS',    '');           // ← mot de passe (vide sur XAMPP)
define('DB_CHARSET', 'utf8mb4');

// ── Application ───────────────────────────────────────────────
define('APP_NAME', 'XAU/USD Journal');

// APP_URL auto-détecté
$_s    = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$_h    = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
define('APP_URL', $_s . '://' . $_h . $_base);
define('VIEWS_PATH', ROOT . '/app/views');

// ── Email SMTP Gmail ──────────────────────────────────────────
define('MAIL_HOST',      'smtp.gmail.com');
define('MAIL_PORT',      465);
define('MAIL_USER',      'moukassavann5@gmail.com');       // ← Remplace avec ton Gmail
define('MAIL_PASS',      'maenuhxvizwmqsdg');      // ← Mot de passe d'application (16 car.)
define('MAIL_FROM',      'moukassavann5@gmail.com');
define('MAIL_FROM_NAME', 'XAU/USD Journal');
define('ADMIN_EMAIL',    'moukassavann5L@gmail.com');
define('MAIL_DEBUG',     false);

// ── Sécurité sessions ─────────────────────────────────────────
define('SESSION_TIMEOUT', 7200); // 2 heures d'inactivité

// ── Abonnements & Tarifs ──────────────────────────────────────
define('PRICE_MONTHLY',     10.00);   // €/mois
define('PRICE_ANNUAL',     100.00);   // €/an
define('GRACE_DAYS',            3);   // jours de grâce après expiration

// ── Stripe ────────────────────────────────────────────────────
// Clés disponibles sur dashboard.stripe.com → Développeurs → Clés API
define('STRIPE_PUBLIC_KEY',  'pk_test_VOTRE_CLE_PUBLIQUE_STRIPE');
define('STRIPE_SECRET_KEY',  'sk_test_VOTRE_CLE_SECRETE_STRIPE');
define('STRIPE_WEBHOOK_SECRET', 'whsec_VOTRE_SECRET_WEBHOOK');

// ── PayPal ────────────────────────────────────────────────────
// Clés disponibles sur developer.paypal.com → Applications
define('PAYPAL_CLIENT_ID',     'VOTRE_CLIENT_ID_PAYPAL');
define('PAYPAL_CLIENT_SECRET', 'VOTRE_CLIENT_SECRET_PAYPAL');
define('PAYPAL_MODE',          'sandbox'); // 'sandbox' pour test, 'live' pour prod
