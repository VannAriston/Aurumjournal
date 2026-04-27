<?php
class TradeController extends Controller {
    private TradeModel $t;
    public function __construct() { $this->t = new TradeModel(); }

    public function index(): void {
        $this->requireSubscription();
        $uid      = $_SESSION['user_id'];
        $filter   = $this->sanitizeEnum($_GET['filter']    ?? 'all');
        $sort     = $this->sanitizeEnum($_GET['sort']      ?? 'date');
        $order    = strtoupper($this->sanitize($_GET['order'] ?? 'DESC'));
        $pair     = $this->sanitize($_GET['pair']      ?? '');
        $dateFrom = $this->sanitize($_GET['date_from'] ?? '');
        $dateTo   = $this->sanitize($_GET['date_to']   ?? '');
        $dir      = $this->sanitizeEnum($_GET['direction'] ?? '');

        $this->view('trades/index', [
            'trades'      => $this->t->getAllByUser($uid, $filter, $sort, $order, $pair, $dateFrom, $dateTo, $dir),
            'stats'       => $this->t->getStats($uid),
            'capital'     => $_SESSION['capital'],
            'filter'      => $filter, 'sort' => $sort, 'order' => $order,
            'pair'        => $pair, 'dateFrom' => $dateFrom, 'dateTo' => $dateTo, 'dir' => $dir,
            'usedPairs'   => $this->t->getUsedPairs($uid),
            'flash'       => $this->getFlash(),
            'csrf_token'  => $this->generateCsrf(),
        ]);
    }

    public function create(): void {
        $this->requireSubscription();
        $this->view('trades/form', [
            'trade'         => null,
            'action'        => APP_URL.'/index.php/trades/store',
            'existingPairs' => $this->t->getUsedPairs($_SESSION['user_id']),
            'csrf_token'    => $this->generateCsrf(),
            'flash'         => $this->getFlash(),
        ]);
    }

    public function store(): void {
        $this->requireSubscription();
        $this->verifyCsrf();
        $d = $this->extractData();

        // Bloquer si le trade en perte ferait passer le capital en négatif
        if ($d['pnl'] < 0) {
            $uid      = $_SESSION['user_id'];
            $tx       = new TransactionModel();
            $capital  = $tx->computeCurrentCapital($uid, $_SESSION['capital_initial'],
                        (float)($this->t->getStats($uid)['total_pnl'] ?? 0));
            if ($capital <= 0) {
                $this->flash('error', 'Impossible d\'enregistrer une perte — ton solde est déjà à zéro.');
                $this->redirect('/trades/create');
            }
            if (abs($d['pnl']) > $capital) {
                $this->flash('error', 'La perte ($' . number_format(abs($d['pnl']), 2) . ') dépasse ton solde disponible ($' . number_format($capital, 2) . '). Ajuste le montant.');
                $this->redirect('/trades/create');
            }
        }

        $d['user_id']    = $_SESSION['user_id'];
        $d['screenshot'] = $this->handleScreenshot($_FILES['screenshot'] ?? []);
        $this->t->create($d);
        $this->flash('success', 'Trade enregistré ✓');
        $this->redirect('/trades');
    }

    public function edit(): void {
        $this->requireSubscription();
        $id    = (int)($_GET['id'] ?? 0);
        $trade = $this->t->findById($id, $_SESSION['user_id']);
        if (!$trade) $this->redirect('/trades');
        $this->view('trades/form', [
            'trade'         => $trade,
            'action'        => APP_URL.'/index.php/trades/update?id='.$id,
            'existingPairs' => $this->t->getUsedPairs($_SESSION['user_id']),
            'csrf_token'    => $this->generateCsrf(),
            'flash'         => $this->getFlash(),
        ]);
    }

    public function update(): void {
        $this->requireSubscription();
        $this->verifyCsrf();
        $id    = (int)($_GET['id'] ?? 0);
        $trade = $this->t->findById($id, $_SESSION['user_id']);
        if (!$trade) $this->redirect('/trades');
        $d = $this->extractData();
        $d['screenshot'] = $this->handleScreenshot($_FILES['screenshot'] ?? [], $trade['screenshot'] ?? null);

        // Bloquer si la nouvelle valeur ferait passer le capital en négatif
        // (on soustrait l'ancien P&L pour calculer le capital sans ce trade)
        if ($d['pnl'] < 0) {
            $uid         = $_SESSION['user_id'];
            $tx          = new TransactionModel();
            $totalPnl    = (float)($this->t->getStats($uid)['total_pnl'] ?? 0);
            $capitalSansTradeActuel = $tx->computeCurrentCapital($uid, $_SESSION['capital_initial'], $totalPnl - (float)$trade['pnl']);
            if ($capitalSansTradeActuel + $d['pnl'] < 0) {
                $this->flash('error', 'La perte ($' . number_format(abs($d['pnl']), 2) . ') ferait passer ton solde en négatif. Ajuste le montant.');
                $this->redirect('/trades/edit?id=' . $id);
            }
        }

        // Suppression manuelle de la capture si case cochée
        if (!empty($_POST['delete_screenshot'])) {
            $this->deleteScreenshot($trade['screenshot']);
            $d['screenshot'] = null;
        }

        $this->t->update($id, $_SESSION['user_id'], $d);
        $this->flash('success', 'Trade mis à jour ✓');
        $this->redirect('/trades');
    }

    public function delete(): void {
        $this->requireSubscription();
        $id    = (int)($_GET['id'] ?? 0);
        $trade = $this->t->findById($id, $_SESSION['user_id']);
        if ($trade) $this->deleteScreenshot($trade['screenshot'] ?? null);
        $this->t->delete($id, $_SESSION['user_id']);
        $this->flash('success', 'Trade supprimé.');
        $this->redirect('/trades');
    }

    public function screenshot(): void {
        $this->requireSubscription();
        $file = $this->sanitize($_GET['file'] ?? '');
        // Sécurité : uniquement des noms de fichiers simples, pas de path traversal
        if (!preg_match('/^sc_[a-f0-9_]+\.(jpg|png|gif|webp)$/i', $file)) {
            http_response_code(404); exit;
        }
        $path = ROOT . '/uploads/screenshots/' . $file;
        if (!file_exists($path)) { http_response_code(404); exit; }

        // Vérifie que le trade appartient bien à l'utilisateur connecté
        $trade = $this->t->findByScreenshot($file, $_SESSION['user_id']);
        if (!$trade) { http_response_code(403); exit; }

        $mime = mime_content_type($path);
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($path));
        header('Cache-Control: private, max-age=3600');
        readfile($path);
        exit;
    }

    public function export(): void {
        $this->requireSubscription();
        $rows = $this->t->exportCsv($_SESSION['user_id']);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="trades_'.date('Y-m-d').'.csv"');
        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
        fputcsv($out, ['Date','Paire','Direction','Résultat','P&L','R:R','Setup','Note','Screenshot'], ';');
        foreach ($rows as $r) fputcsv($out, array_values($r), ';');
        fclose($out); exit;
    }

    private function extractData(): array {
        $result = $this->sanitizeEnum($_POST['result'] ?? 'be');
        $pnl    = (float)($_POST['pnl'] ?? 0);
        if ($result === 'win'  && $pnl < 0) $pnl = abs($pnl);
        if ($result === 'loss' && $pnl > 0) $pnl = -$pnl;
        if ($result === 'slp'  && $pnl < 0) $pnl = abs($pnl); // SL en profit toujours positif
        return [
            'date'      => $this->sanitizeEnum($_POST['date']      ?? date('Y-m-d')),
            'pair'      => $this->sanitize($_POST['pair']      ?? 'XAU/USD'),
            'direction' => $this->sanitizeEnum($_POST['direction'] ?? 'LONG'),
            'result'    => $result, 'pnl' => $pnl,
            'rr'        => $this->sanitize($_POST['rr']    ?? ''),
            'setup'     => $this->sanitize($_POST['setup'] ?? ''),
            'note'      => $this->sanitize($_POST['note']  ?? ''),
        ];
    }
}
