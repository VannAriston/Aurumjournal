<?php
class WalletController extends Controller {
    private TransactionModel $tx;
    private TradeModel $t;

    public function __construct() {
        $this->tx = new TransactionModel();
        $this->t  = new TradeModel();
    }

    public function index(): void {
        $this->requireSubscription();
        $uid            = $_SESSION['user_id'];
        $capitalInitial = $_SESSION['capital_initial'];
        $totalPnl       = (float)($this->t->getStats($uid)['total_pnl'] ?? 0);
        $currentCapital = $this->tx->computeCurrentCapital($uid, $capitalInitial, $totalPnl);

        // Mettre à jour la session
        $_SESSION['capital'] = $currentCapital;

        $this->view('wallet/index', [
            'transactions'   => $this->tx->getAllByUser($uid),
            'capitalInitial' => $capitalInitial,
            'currentCapital' => $currentCapital,
            'totalPnl'       => $totalPnl,
            'netTx'          => $this->tx->getNetTransactions($uid),
            'flash'          => $this->getFlash(),
            'csrf_token'     => $this->generateCsrf(),
        ]);
    }

    public function store(): void {
        $this->verifyCsrf();
        $this->requireSubscription();
        $uid    = $_SESSION['user_id'];
        $date   = $this->sanitize($_POST['date']   ?? date('Y-m-d'));
        $type   = in_array($_POST['type'] ?? '', ['deposit','withdrawal']) ? $_POST['type'] : 'deposit';
        $amount = abs((float)($_POST['amount'] ?? 0));
        $note   = $this->sanitize($_POST['note'] ?? '');

        if ($amount <= 0) {
            $this->flash('error', 'Le montant doit être supérieur à 0.');
            $this->redirect('/wallet');
        }

        // Bloquer le retrait si le montant dépasse le solde actuel
        if ($type === 'withdrawal') {
            $totalPnl       = (float)($this->t->getStats($uid)['total_pnl'] ?? 0);
            $currentCapital = $this->tx->computeCurrentCapital($uid, $_SESSION['capital_initial'], $totalPnl);
            if ($amount > $currentCapital) {
                $this->flash('error', 'Retrait impossible — montant supérieur au solde disponible ($' . number_format($currentCapital, 2) . ').');
                $this->redirect('/wallet');
            }
            if ($currentCapital <= 0) {
                $this->flash('error', 'Retrait impossible — ton solde est à zéro ou négatif.');
                $this->redirect('/wallet');
            }
        }

        $this->tx->create($uid, $date, $type, $amount, $note);

        // Recalcule et sauvegarde le capital en session
        $totalPnl = (float)($this->t->getStats($uid)['total_pnl'] ?? 0);
        $_SESSION['capital'] = $this->tx->computeCurrentCapital($uid, $_SESSION['capital_initial'], $totalPnl);

        $this->flash('success', $type === 'deposit' ? 'Dépôt enregistré ✓' : 'Retrait enregistré ✓');
        $this->redirect('/wallet');
    }

    public function delete(): void {
        $this->requireSubscription();
        $id = (int)($_GET['id'] ?? 0);
        $this->tx->delete($id, $_SESSION['user_id']);

        // Recalcule capital
        $uid      = $_SESSION['user_id'];
        $totalPnl = (float)($this->t->getStats($uid)['total_pnl'] ?? 0);
        $_SESSION['capital'] = $this->tx->computeCurrentCapital($uid, $_SESSION['capital_initial'], $totalPnl);

        $this->flash('success', 'Transaction supprimée.');
        $this->redirect('/wallet');
    }

    public function setInitial(): void {
        $this->verifyCsrf();
        $this->requireSubscription();
        $capital = max(1, (float)($_POST['capital_initial'] ?? 1000));
        $uid     = $_SESSION['user_id'];

        // Sauvegarde en base
        (new UserModel())->updateCapitalInitial($uid, $capital);
        $_SESSION['capital_initial'] = $capital;

        // Recalcule capital courant
        $totalPnl = (float)($this->t->getStats($uid)['total_pnl'] ?? 0);
        $_SESSION['capital'] = $this->tx->computeCurrentCapital($uid, $capital, $totalPnl);

        $this->flash('success', 'Capital initial mis à jour ✓');
        $this->redirect('/wallet');
    }
}
