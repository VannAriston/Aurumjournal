<?php
class Database {
    private static ?PDO $instance = null;

    public static function getInstance(): PDO {
        if (self::$instance === null) {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
            } catch (PDOException $e) {
                die('<div style="font-family:monospace;padding:40px;background:#09090b;color:#f87171">
                    <h2>Erreur base de données</h2>
                    <p style="margin-top:8px">' . htmlspecialchars($e->getMessage()) . '</p>
                    <p style="color:#71717a;margin-top:8px">Vérifie DB_USER et DB_PASS dans config/config.php</p>
                </div>');
            }
        }
        return self::$instance;
    }
}
