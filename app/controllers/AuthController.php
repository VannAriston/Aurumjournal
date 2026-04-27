<?php
class AuthController extends Controller {
    private UserModel $u;
    private PDO $db;

    public function __construct() {
        $this->u  = new UserModel();
        $this->db = Database::getInstance();
    }

    private function getIp(): string {
        return $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    private function countLoginAttempts(string $ip, string $email): int {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM login_attempts
             WHERE ip=? AND email=? AND attempted_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)'
        );
        $stmt->execute([$ip, $email]);
        return (int)$stmt->fetchColumn();
    }

    private function logLoginAttempt(string $ip, string $email): void {
        $this->db->prepare('INSERT INTO login_attempts (ip,email) VALUES (?,?)')->execute([$ip, $email]);
        $this->db->exec('DELETE FROM login_attempts WHERE attempted_at < DATE_SUB(NOW(), INTERVAL 1 HOUR)');
    }

    private function clearLoginAttempts(string $ip, string $email): void {
        $this->db->prepare('DELETE FROM login_attempts WHERE ip=? AND email=?')->execute([$ip, $email]);
    }

    // ── Login ────────────────────────────────────────────────────
    public function loginForm(): void {
        $this->requireGuest();
        $this->view('auth/login', ['flash'=>$this->getFlash(),'csrf_token'=>$this->generateCsrf()], 'auth');
    }

    public function login(): void {
        $this->requireGuest();
        $this->verifyCsrf();

        $email = $this->sanitize($_POST['email'] ?? '');
        $pass  = $_POST['password'] ?? '';
        $ip    = $this->getIp();

        // Brute force login : 5 essais / 15 min
        if ($this->countLoginAttempts($ip, $email) >= 5) {
            $this->flash('error', 'Trop de tentatives. Réessaie dans 15 minutes.');
            $this->redirect('/auth/login');
        }

        $user = $this->u->findByEmail($email);
        if (!$user || !password_verify($pass, $user['password'])) {
            $this->logLoginAttempt($ip, $email);
            $remaining = max(0, 5 - $this->countLoginAttempts($ip, $email));
            $this->flash('error', 'Email ou mot de passe incorrect. ('.$remaining.' essai(s) restant(s))');
            $this->redirect('/auth/login');
        }

        $this->clearLoginAttempts($ip, $email);

        $tx       = new TransactionModel();
        $tm       = new TradeModel();
        $capInit  = (float)($user['capital_initial'] ?? $user['capital'] ?? 1000);
        $totalPnl = (float)($tm->getStats($user['id'])['total_pnl'] ?? 0);
        $capital  = $tx->computeCurrentCapital($user['id'], $capInit, $totalPnl);

        $_SESSION['user_id']         = $user['id'];
        $_SESSION['username']        = $user['username'];
        $_SESSION['capital']         = $capital;
        $_SESSION['capital_initial'] = $capInit;
        $_SESSION['monthly_goal']    = (float)($user['monthly_goal'] ?? 0);
        $_SESSION['role']            = $user['role'] ?? 'user';
        $_SESSION['last_activity']   = time();
        session_regenerate_id(true);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); // Nouveau token à chaque login

        // ── Vérifier expiration de l'essai (Option B) ─────────
        $subM = new SubscriptionModel();
        if ($subM->checkTrialExpiry($user['id'])) {
            $subM->markTrialNotified($user['id']);
            try {
                $mailer = new Mailer();
                $html   = Mailer::templateTrialExpired($user['username'], APP_URL . '/index.php/pricing');
                $mailer->send($user['email'], $user['username'], '⏰ Ta période d\'essai est terminée', $html);
            } catch (Exception $e) { error_log('[Mail] ' . $e->getMessage()); }
        }

        $this->redirect('/dashboard');
    }

    // ── Demande d'accès ──────────────────────────────────────────
    public function requestForm(): void {
        $this->requireGuest();
        $this->view('auth/request', ['flash'=>$this->getFlash(),'csrf_token'=>$this->generateCsrf()], 'auth');
    }

    public function sendRequest(): void {
        $this->requireGuest();
        $this->verifyCsrf();

        // Rate limit : max 3 demandes par IP par heure
        if (!$this->checkRateLimit('register_request', 3, 3600)) {
            $wait = ceil($this->getRateLimitRemaining('register_request', 3600) / 60);
            $this->flash('error', "Trop de demandes. Réessaie dans environ {$wait} minute(s).");
            $this->redirect('/auth/request');
        }

        $username = $this->sanitize($_POST['username'] ?? '');
        $email    = $this->sanitize($_POST['email']    ?? '');
        $message  = $this->sanitize($_POST['message']  ?? '');

        if (strlen($username) < 3) {
            $this->flash('error', 'Pseudo trop court (3 car. min).');
            $this->redirect('/auth/request');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->flash('error', 'Email invalide.');
            $this->redirect('/auth/request');
        }
        if ($this->u->emailExists($email)) {
            $this->flash('error', 'Un compte existe déjà avec cet email.');
            $this->redirect('/auth/request');
        }

        $inv = new InviteModel();
        $id  = $inv->createRequest($username, $email, $message);
        if ($id === -1) {
            $this->flash('error', 'Une demande existe déjà pour cet email.');
            $this->redirect('/auth/request');
        }

        try {
            $mailer = new Mailer();
            $html   = Mailer::templateNewRequest($username, $email, $message, APP_URL.'/index.php/admin');
            $mailer->send(ADMIN_EMAIL, 'Admin', '🔔 Nouvelle demande d\'accès — '.$username, $html);
        } catch (Exception $e) {
            error_log('[Mail] '.$e->getMessage());
        }

        $this->flash('success', 'Demande envoyée ! L\'admin examinera ta demande et t\'enverra un code d\'accès.');
        $this->redirect('/auth/request');
    }

    // ── Inscription avec code ─────────────────────────────────────
    public function registerForm(): void {
        $this->requireGuest();
        $this->view('auth/register', ['flash'=>$this->getFlash(),'csrf_token'=>$this->generateCsrf()], 'auth');
    }

    public function register(): void {
        $this->requireGuest();
        $this->verifyCsrf();

        // Rate limit : max 5 tentatives d'inscription par IP par heure
        if (!$this->checkRateLimit('register', 5, 3600)) {
            $this->flash('error', 'Trop de tentatives. Réessaie dans 1 heure.');
            $this->redirect('/auth/register');
        }

        $code     = strtoupper(trim($_POST['invite_code'] ?? ''));
        $email    = $this->sanitize($_POST['email']    ?? '');
        $username = $this->sanitize($_POST['username'] ?? '');
        $pass     = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm']  ?? '';

        $inv    = new InviteModel();
        $invite = $inv->validateCode($code, $email);
        if (!$invite) {
            $this->flash('error', 'Code invalide, expiré, ou email ne correspondant pas.');
            $this->redirect('/auth/register');
        }
        if (strlen($username) < 3)                     { $this->flash('error', 'Pseudo trop court.');         $this->redirect('/auth/register'); }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $this->flash('error', 'Email invalide.');            $this->redirect('/auth/register'); }
        if (strlen($pass) < 8)                          { $this->flash('error', 'Mot de passe trop court.');  $this->redirect('/auth/register'); }
        if ($pass !== $confirm)                          { $this->flash('error', 'Mots de passe différents.'); $this->redirect('/auth/register'); }
        if ($this->u->emailExists($email))               { $this->flash('error', 'Email déjà utilisé.');      $this->redirect('/auth/register'); }
        if ($this->u->usernameExists($username))         { $this->flash('error', 'Pseudo déjà pris.');        $this->redirect('/auth/register'); }

        $id = $this->u->create($username, $email, $pass);
        $inv->markUsed($code);

        // ── Période d'essai 7 jours ────────────────────────────
        $trialEndsAt = date('Y-m-d H:i:s', strtotime('+7 days'));
        $this->u->setTrialEnd($id, $trialEndsAt);

        // ── Email de bienvenue avec période d'essai ────────────
        try {
            $mailer = new Mailer();
            $html   = Mailer::templateTrialWelcome($username, $trialEndsAt, APP_URL . '/index.php/pricing');
            $mailer->send($email, $username, '🎉 Bienvenue ! Tu as 7 jours d\'essai gratuit', $html);
        } catch (Exception $e) { error_log('[Mail] ' . $e->getMessage()); }

        $_SESSION['user_id']         = $id;
        $_SESSION['username']        = $username;
        $_SESSION['capital']         = 1000.0;
        $_SESSION['capital_initial'] = 1000.0;
        $_SESSION['monthly_goal']    = 0.0;
        $_SESSION['role']            = 'user';
        $_SESSION['last_activity']   = time();
        session_regenerate_id(true);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); // Nouveau token à chaque inscription
        $this->flash('success', 'Compte créé ! Bienvenue '.$username.' 🎉');
        $this->redirect('/dashboard');
    }

    public function logout(): void {
        session_unset();
        session_destroy();
        $this->redirect('/auth/login');
    }

    public function updateGoal(): void {
        $this->requireAuth();
        $this->verifyCsrf();
        $goal = max(0, (float)($_POST['monthly_goal'] ?? 0));
        $this->u->updateGoal($_SESSION['user_id'], $goal);
        $_SESSION['monthly_goal'] = $goal;
        $this->flash('success', 'Objectif mis à jour.');
        $this->redirect('/dashboard');
    }
}
