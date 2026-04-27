<?php
class ProfileController extends Controller {
    private UserModel $u;

    public function __construct() { $this->u = new UserModel(); }

    public function index(): void {
        $this->requireAuth();
        $user = $this->u->findById($_SESSION['user_id']);
        $this->view('profile/index', [
            'user'       => $user,
            'flash'      => $this->getFlash(),
            'csrf_token' => $this->generateCsrf(),
        ]);
    }

    public function updateProfile(): void {
        $this->requireAuth();
        $this->verifyCsrf();
        $uid      = $_SESSION['user_id'];
        $username = $this->sanitize($_POST['username'] ?? '');
        $email    = $this->sanitize($_POST['email']    ?? '');

        if (strlen($username) < 3) {
            $this->flash('error', 'Pseudo trop court (3 car. min).');
            $this->redirect('/profile');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->flash('error', 'Email invalide.');
            $this->redirect('/profile');
        }

        $ok = $this->u->updateProfile($uid, $username, $email);
        if (!$ok) {
            $this->flash('error', 'Ce pseudo ou email est déjà utilisé.');
            $this->redirect('/profile');
        }

        $_SESSION['username'] = $username;
        $this->flash('success', 'Profil mis à jour !');
        $this->redirect('/profile');
    }

    public function updatePassword(): void {
        $this->requireAuth();
        $this->verifyCsrf();
        $uid     = $_SESSION['user_id'];
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password']     ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        $user = $this->u->findById($uid);
        if (!password_verify($current, $user['password'])) {
            $this->flash('error', 'Mot de passe actuel incorrect.');
            $this->redirect('/profile');
        }
        if (strlen($new) < 8) {
            $this->flash('error', 'Nouveau mot de passe trop court (8 car. min).');
            $this->redirect('/profile');
        }
        if ($new !== $confirm) {
            $this->flash('error', 'Les nouveaux mots de passe ne correspondent pas.');
            $this->redirect('/profile');
        }

        $this->u->updatePassword($uid, $new);
        $this->flash('success', 'Mot de passe modifié avec succès !');
        $this->redirect('/profile');
    }
}
