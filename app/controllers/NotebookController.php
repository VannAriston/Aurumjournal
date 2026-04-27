<?php
class NotebookController extends Controller {
    private NotebookModel $n;

    public function __construct() {
        $this->n = new NotebookModel();
    }

    public function index(): void {
        $this->requireSubscription();
        $this->view('notebook/index', [
            'notebook' => $this->n->get($_SESSION['user_id']),
            'flash'    => $this->getFlash(),
            'csrf_token' => $this->generateCsrf(),
        ]);
    }

    public function save(): void {
        $this->verifyCsrf();
        $this->requireSubscription();
        $uid = $_SESSION['user_id'];
        $this->n->save(
            $uid,
            $this->sanitize($_POST['objectives']     ?? ''),
            $this->sanitize($_POST['notes']          ?? ''),
            $this->sanitize($_POST['trading_rules']  ?? ''),
            $this->sanitize($_POST['mental_journal'] ?? '')
        );
        $this->flash('success', 'Bloc-notes sauvegardé ✓');
        $this->redirect('/notebook');
    }
}
