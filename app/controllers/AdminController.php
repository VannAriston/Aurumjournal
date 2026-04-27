<?php
class AdminController extends Controller {
    private UserModel $u;
    private InviteModel $inv;

    public function __construct() {
        $this->u   = new UserModel();
        $this->inv = new InviteModel();
    }

    private function requireAdmin(): void {
        $this->requireAuth();
        if (!$this->u->isAdmin($_SESSION['user_id'])) {
            http_response_code(403);
            die('<div style="font-family:monospace;padding:40px;background:#09090b;color:#f87171;min-height:100vh">
                 <h2>403 — Accès refusé</h2>
                 <p style="margin-top:8px;color:#71717a">Réservé aux administrateurs.</p>
                 <a href="javascript:history.back()" style="color:#c9a84c;margin-top:12px;display:inline-block">← Retour</a>
                 </div>');
        }
    }

    public function index(): void {
        $this->requireAdmin();
        $this->view('admin/index', [
            'users'        => $this->u->getAllUsers(),
            'globalStats'  => $this->u->getGlobalStats(),
            'requests'     => $this->inv->getAllRequests(),
            'pendingCount' => $this->inv->getPendingCount(),
            'flash'        => $this->getFlash(),
            'csrf_token'   => $this->generateCsrf(),
        ]);
    }

    // ── Demandes d'inscription ───────────────────────────────────
    public function approveRequest(): void {
        $this->requireAdmin();
        $this->verifyCsrf();
        $id  = (int)($_POST['request_id'] ?? 0);
        $req = $this->inv->getRequest($id);
        if (!$req) { $this->redirect('/admin'); }

        $code      = $this->inv->generateCode($id, $req['email']);
        $expiresAt = date('d/m/Y à H:i', strtotime('+7 days'));
        $registerUrl = APP_URL . '/index.php/auth/register';

        // ── Envoi email à l'utilisateur avec le code ──────────
        $mailSent = false;
        try {
            $mailer  = new Mailer();
            $html    = Mailer::templateCodeSent($req['username'], $code, $registerUrl, $expiresAt);
            $mailSent = $mailer->send($req['email'], $req['username'], '🎉 Ton accès au Trade Journal est approuvé !', $html);
        } catch (Exception $e) {
            error_log('[Mail] Erreur envoi code : ' . $e->getMessage());
        }

        $msg = '✓ Demande approuvée. Code : <strong>' . $code . '</strong>';
        $msg .= $mailSent
            ? ' — Email envoyé automatiquement à ' . htmlspecialchars($req['email']) . ' ✓'
            : ' — ⚠️ Email non envoyé (vérifie la config SMTP). Envoie le code manuellement à ' . htmlspecialchars($req['email']);

        $this->flash('success', $msg);
        $this->redirect('/admin');
    }

    public function rejectRequest(): void {
        $this->requireAdmin();
        $this->verifyCsrf();
        $id = (int)($_POST['request_id'] ?? 0);
        $this->inv->updateStatus($id, 'rejected');
        $this->flash('success', 'Demande rejetée.');
        $this->redirect('/admin');
    }

    public function deleteRequest(): void {
        $this->requireAdmin();
        $this->verifyCsrf();
        $id = (int)($_POST['request_id'] ?? 0);
        $this->inv->deleteRequest($id);
        $this->flash('success', 'Demande supprimée.');
        $this->redirect('/admin');
    }

    // ── Gestion utilisateurs ────────────────────────────────────
    public function setRole(): void {
        $this->requireAdmin();
        $this->verifyCsrf();
        $id   = (int)($_POST['user_id'] ?? 0);
        $role = in_array($_POST['role'] ?? '', ['user','admin']) ? $_POST['role'] : 'user';
        if ($id === $_SESSION['user_id']) {
            $this->flash('error', 'Tu ne peux pas modifier ton propre rôle.');
            $this->redirect('/admin');
        }
        $this->u->setRole($id, $role);
        $this->flash('success', 'Rôle mis à jour !');
        $this->redirect('/admin');
    }

    public function deleteUser(): void {
        $this->requireAdmin();
        $this->verifyCsrf();
        $id = (int)($_POST['user_id'] ?? 0);
        if ($id === $_SESSION['user_id']) {
            $this->flash('error', 'Tu ne peux pas supprimer ton propre compte.');
            $this->redirect('/admin');
        }
        $this->u->deleteUser($id);
        $this->flash('success', 'Utilisateur supprimé.');
        $this->redirect('/admin');
    }

    public function resetPassword(): void {
        $this->requireAdmin();
        $this->verifyCsrf();
        $id       = (int)($_POST['user_id'] ?? 0);
        $password = $_POST['new_password'] ?? '';
        if (strlen($password) < 8) {
            $this->flash('error', 'Mot de passe trop court (8 car. min).');
            $this->redirect('/admin');
        }
        $this->u->updatePassword($id, $password);
        $this->flash('success', 'Mot de passe réinitialisé !');
        $this->redirect('/admin');
    }

    // ── Accès gratuit ────────────────────────────────────────────
    public function grantFreeAccess(): void {
        $this->requireAdmin();
        $this->verifyCsrf();
        $id   = (int)($_POST['user_id'] ?? 0);
        $sub  = new SubscriptionModel();
        $user = $this->u->findById($id);
        $sub->grantFreeAccess($id);

        // Email de notification à l'utilisateur
        if ($user) {
            try {
                $mailer = new Mailer();
                $html   = Mailer::templateFreeAccessGranted($user['username'], APP_URL . '/index.php/dashboard');
                $mailer->send($user['email'], $user['username'], '🎁 Tu bénéficies d\'un accès gratuit !', $html);
            } catch (Exception $e) { error_log('[Mail] ' . $e->getMessage()); }
        }

        $this->flash('success', '🎁 Accès gratuit accordé' . ($user ? ' à ' . htmlspecialchars($user['username']) : '') . ' — Email envoyé.');
        $this->redirect('/admin');
    }

    public function revokeFreeAccess(): void {
        $this->requireAdmin();
        $this->verifyCsrf();
        $id   = (int)($_POST['user_id'] ?? 0);
        $sub  = new SubscriptionModel();
        $user = $this->u->findById($id);
        $sub->revokeFreeAccess($id);

        // Email de notification à l'utilisateur
        if ($user) {
            try {
                $mailer = new Mailer();
                $html   = Mailer::templateFreeAccessRevoked($user['username'], APP_URL . '/index.php/pricing');
                $mailer->send($user['email'], $user['username'], 'ℹ️ Ton accès gratuit a pris fin', $html);
            } catch (Exception $e) { error_log('[Mail] ' . $e->getMessage()); }
        }

        $this->flash('success', 'Accès gratuit révoqué' . ($user ? ' pour ' . htmlspecialchars($user['username']) : '') . ' — Email envoyé.');
        $this->redirect('/admin');
    }
}
