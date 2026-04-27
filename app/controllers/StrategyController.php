<?php
class StrategyController extends Controller {
    private StrategyModel $m;

    public function __construct() { $this->m = new StrategyModel(); }

    // ── Page principale ──────────────────────────────────────────
    public function index(): void {
        $this->requireSubscription();
        $this->view('strategy/index', [
            'checklists' => $this->m->getAllChecklists($_SESSION['user_id']),
            'flash'      => $this->getFlash(),
            'csrf_token' => $this->generateCsrf(),
        ]);
    }

    // ── Créer une checklist ──────────────────────────────────────
    public function createChecklist(): void {
        $this->requireSubscription();
        $this->verifyCsrf();
        $uid  = $_SESSION['user_id'];
        $name = $this->sanitize($_POST['name'] ?? '');
        if (strlen($name) < 1) {
            $this->flash('error', 'Donne un nom à ta stratégie.');
            $this->redirect('/strategy');
        }
        $this->m->createChecklist($uid, $name);
        $this->flash('success', 'Stratégie "' . $name . '" créée ✓');
        $this->redirect('/strategy');
    }

    // ── Renommer une checklist ───────────────────────────────────
    public function renameChecklist(): void {
        $this->requireSubscription();
        $this->verifyCsrf();
        $id   = (int)($_POST['checklist_id'] ?? 0);
        $name = $this->sanitize($_POST['name'] ?? '');
        if ($name) $this->m->renameChecklist($id, $_SESSION['user_id'], $name);
        $this->redirect('/strategy');
    }

    // ── Supprimer une checklist ──────────────────────────────────
    public function deleteChecklist(): void {
        $this->requireSubscription();
        $this->verifyCsrf();
        $id = (int)($_POST['checklist_id'] ?? 0);
        $this->m->deleteChecklist($id, $_SESSION['user_id']);
        $this->flash('success', 'Stratégie supprimée.');
        $this->redirect('/strategy');
    }

    // ── Ajouter un item ──────────────────────────────────────────
    public function addItem(): void {
        $this->requireSubscription();
        $this->verifyCsrf();
        $uid         = $_SESSION['user_id'];
        $checklistId = (int)($_POST['checklist_id'] ?? 0);
        $label       = $this->sanitize($_POST['label'] ?? '');
        if (!$label) { $this->redirect('/strategy'); }
        $this->m->addItem($checklistId, $uid, $label);
        $this->redirect('/strategy');
    }

    // ── Cocher/décocher un item (AJAX) ──────────────────────────
    public function toggleItem(): void {
        $this->requireSubscription();
        $this->verifyCsrf();
        $itemId = (int)($_POST['item_id'] ?? 0);
        $uid    = $_SESSION['user_id'];
        $state  = $this->m->toggleItem($itemId, $uid);
        header('Content-Type: application/json');
        echo json_encode(['checked' => $state]);
        exit;
    }

    // ── Supprimer un item ────────────────────────────────────────
    public function deleteItem(): void {
        $this->requireSubscription();
        $this->verifyCsrf();
        $this->m->deleteItem((int)($_POST['item_id'] ?? 0), $_SESSION['user_id']);
        $this->redirect('/strategy');
    }

    // ── Réinitialiser une checklist ──────────────────────────────
    public function resetChecklist(): void {
        $this->requireSubscription();
        $this->verifyCsrf();
        $id = (int)($_POST['checklist_id'] ?? 0);
        $this->m->resetChecklist($id, $_SESSION['user_id']);
        $this->flash('success', 'Checklist réinitialisée ✓');
        $this->redirect('/strategy');
    }

    // ── Réinitialiser toutes les checklists ──────────────────────
    public function resetAll(): void {
        $this->requireSubscription();
        $this->verifyCsrf();
        $this->m->resetAllChecklists($_SESSION['user_id']);
        $this->flash('success', 'Toutes les checklists réinitialisées ✓');
        $this->redirect('/strategy');
    }
    // ── Renommer un item ─────────────────────────────────────────
    public function renameItem(): void {
        $this->requireSubscription();
        $this->verifyCsrf();
        $itemId = (int)($_POST['item_id'] ?? 0);
        $label  = trim($_POST['label'] ?? '');
        if ($label) {
            $this->m->renameItem($itemId, $_SESSION['user_id'], $label);
        }
        $this->redirect('/strategy');
    }
}