<?php
abstract class Controller {

    // ── Vue ──────────────────────────────────────────────────────
    protected function view(string $view, array $data = [], string $layout = 'main'): void {
        extract($data);
        $content    = ROOT . '/app/views/' . $view . '.php';
        $layoutFile = ROOT . '/app/views/layouts/' . $layout . '.php';
        if (!file_exists($content)) die("Vue introuvable : $view");
        ob_start();
        require $content;
        $pageContent = ob_get_clean();
        require $layoutFile;
    }

    protected function redirect(string $path): void {
        header('Location: ' . APP_URL . '/index.php' . $path);
        exit;
    }

    protected function requireAuth(): void {
        // Timeout de session : 2h d'inactivité
        if (!empty($_SESSION['user_id'])) {
            $timeout = 2 * 3600; // 2 heures
            if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout) {
                session_unset();
                session_destroy();
                session_start();
                $this->flash('error', 'Session expirée pour inactivité. Reconnecte-toi.');
                $this->redirect('/auth/login');
            }
            $_SESSION['last_activity'] = time();
        }
        if (empty($_SESSION['user_id'])) $this->redirect('/auth/login');
    }

    protected function requireGuest(): void {
        if (!empty($_SESSION['user_id'])) $this->redirect('/dashboard');
    }

    protected function flash(string $type, string $msg): void {
        $_SESSION['flash'] = ['type' => $type, 'message' => $msg];
    }

    protected function getFlash(): ?array {
        $f = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $f;
    }

    protected function sanitize(string $v): string {
        // On nettoie les balises HTML et les espaces, mais on n'encode PAS les caractères
        // spéciaux ici — l'encodage se fait à l'affichage via htmlspecialchars() dans les vues
        return strip_tags(trim($v));
    }

    // Sanitize pour les valeurs qui ne doivent contenir que des caractères simples (enum, tri...)
    protected function sanitizeEnum(string $v): string {
        return htmlspecialchars(strip_tags(trim($v)), ENT_QUOTES, 'UTF-8');
    }

    // ── CSRF ─────────────────────────────────────────────────────
    protected function generateCsrf(): string {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    protected function verifyCsrf(): void {
        $token = $_POST['_csrf'] ?? '';
        if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
            http_response_code(403);
            die('<div style="font-family:monospace;padding:40px;background:#09090b;color:#f87171;min-height:100vh">
                 <h2>403 — Requête invalide</h2>
                 <p style="margin-top:8px;color:#71717a">Token de sécurité invalide ou expiré.</p>
                 <a href="javascript:history.back()" style="color:#c9a84c;margin-top:12px;display:inline-block">← Retour</a>
                 </div>');
        }
        // On ne régénère plus le token après chaque usage
        // Il reste valide toute la session et change uniquement à la (re)connexion
    }

    // ── Rate Limiting ─────────────────────────────────────────────
    // $action : nom de l'action (ex: 'register_request', 'login')
    // $max    : nb max de tentatives
    // $window : fenêtre en secondes (ex: 3600 = 1h)
    // $identifier : email ou autre identifiant optionnel
    protected function checkRateLimit(string $action, int $max, int $window, string $identifier = ''): bool {
        $ip  = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $db  = Database::getInstance();

        // Purge des anciennes entrées
        $db->prepare("DELETE FROM rate_limits WHERE attempted_at < DATE_SUB(NOW(), INTERVAL {$window} SECOND)")->execute();

        // Compte les tentatives récentes
        $stmt = $db->prepare(
            'SELECT COUNT(*) FROM rate_limits WHERE action=? AND ip=? AND attempted_at > DATE_SUB(NOW(), INTERVAL ? SECOND)'
        );
        $stmt->execute([$action, $ip, $window]);
        $count = (int)$stmt->fetchColumn();

        if ($count >= $max) return false; // Bloqué

        // Enregistre la tentative
        $db->prepare('INSERT INTO rate_limits (action,ip,identifier) VALUES (?,?,?)')->execute([$action, $ip, $identifier]);
        return true;
    }

    protected function getRateLimitRemaining(string $action, int $window): int {
        $ip  = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $db  = Database::getInstance();
        $stmt = $db->prepare(
            'SELECT MIN(attempted_at) FROM rate_limits WHERE action=? AND ip=? AND attempted_at > DATE_SUB(NOW(), INTERVAL ? SECOND)'
        );
        $stmt->execute([$action, $ip, $window]);
        $oldest = $stmt->fetchColumn();
        if (!$oldest) return 0;
        $elapsed = time() - strtotime($oldest);
        return max(0, $window - $elapsed);
    }


    // ── Vérification abonnement ───────────────────────────────────
    protected function requireSubscription(): void {
        $this->requireAuth();
        $uid    = $_SESSION['user_id'];
        $subM   = new SubscriptionModel();
        $access = $subM->hasAccess($uid);

        if (!$access['access']) {
            $this->flash('error', 'Ton abonnement a expiré. Renouvelle pour accéder à toutes les fonctionnalités.');
            $this->redirect('/pricing');
        }

        // Bannière grâce — stockée en session pour affichage dans le layout
        if ($access['status'] === 'grace') {
            $_SESSION['sub_warning'] = 'Ton abonnement expire le ' . date('d/m/Y', strtotime($access['sub']['grace_until'])) . '. <a href="' . APP_URL . '/index.php/pricing" style="color:var(--gold)">Renouveler →</a>';
        } else {
            unset($_SESSION['sub_warning']);
        }
    }

    // ── Upload screenshot ─────────────────────────────────────────
    protected function handleScreenshot(array $file, ?string $oldFile = null): ?string {
        if (empty($file['name']) || $file['error'] === UPLOAD_ERR_NO_FILE) return $oldFile;
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $this->flash('error', 'Erreur lors de l\'upload.');
            return $oldFile;
        }
        if ($file['size'] > 5 * 1024 * 1024) {
            $this->flash('error', 'Image trop lourde (max 5 Mo).');
            return $oldFile;
        }
        $finfo    = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);
        $allowed  = ['image/jpeg','image/png','image/gif','image/webp'];
        if (!in_array($mimeType, $allowed)) {
            $this->flash('error', 'Format non autorisé (JPG, PNG, GIF, WebP).');
            return $oldFile;
        }
        $ext      = ['image/jpeg'=>'jpg','image/png'=>'png','image/gif'=>'gif','image/webp'=>'webp'][$mimeType];
        $filename = 'sc_' . bin2hex(random_bytes(8)) . '_' . time() . '.' . $ext;
        $dir      = ROOT . '/uploads/screenshots/';
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        if (!move_uploaded_file($file['tmp_name'], $dir . $filename)) {
            $this->flash('error', 'Impossible de sauvegarder l\'image.');
            return $oldFile;
        }
        if ($oldFile && file_exists($dir . $oldFile)) unlink($dir . $oldFile);
        return $filename;
    }

    protected function deleteScreenshot(?string $filename): void {
        if ($filename) {
            $path = ROOT . '/uploads/screenshots/' . $filename;
            if (file_exists($path)) unlink($path);
        }
    }
}
