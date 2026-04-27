<?php
class DashboardController extends Controller {
    private TradeModel $t;
    private TransactionModel $tx;

    public function __construct() {
        $this->t  = new TradeModel();
        $this->tx = new TransactionModel();
    }

    public function index(): void {
        $this->requireSubscription();
        $uid         = $_SESSION['user_id'];
        $capInit     = $_SESSION['capital_initial'] ?? 1000;
        $month       = date('Y-m');

        // Capital courant recalculé
        $stats       = $this->t->getStats($uid);
        $totalPnl    = (float)($stats['total_pnl'] ?? 0);
        $capital     = $this->tx->computeCurrentCapital($uid, $capInit, $totalPnl);
        $_SESSION['capital'] = $capital;

        // Capital au début du mois courant
        $startCapital = $this->tx->getCapitalAtStartOfMonth($uid, $capInit, $month);

        // Objectif mensuel en %
        $goalPct     = (float)($_SESSION['monthly_goal'] ?? 0); // stocké en %
        $goalAmount  = $startCapital > 0 ? round($startCapital * $goalPct / 100, 2) : 0;
        $monthlyPnl  = $this->t->getMonthlyPnlForMonth($uid, $month);

        // Progression vers l'objectif
        $progress    = $goalAmount > 0 ? round($monthlyPnl / $goalAmount * 100, 1) : 0;
        $progressMsg = $this->getProgressMessage($progress, $monthlyPnl, $goalAmount);

        $recent = array_slice($this->t->getAllByUser($uid, 'all', 'date', 'DESC'), 0, 8);

        $this->view('dashboard/index', [
            'stats'        => $stats,
            'monthly'      => $this->t->getMonthlyPnl($uid),
            'equity'       => $this->t->getDailyEquity($uid, $capInit),
            'distribution' => $this->t->getDistribution($uid),
            'streak'       => $this->t->getStreak($uid),
            'recentTrades' => $recent,
            'capital'      => $capital,
            'capInit'      => $capInit,
            'startCapital' => $startCapital,
            'goalPct'      => $goalPct,
            'goalAmount'   => $goalAmount,
            'monthlyPnl'   => $monthlyPnl,
            'progress'     => $progress,
            'progressMsg'  => $progressMsg,
            'flash'        => $this->getFlash(),
            'csrf_token'   => $this->generateCsrf(),
        ]);
    }

    private function getProgressMessage(float $pct, float $pnl, float $goal): array {
        if ($goal <= 0) return ['text' => 'Aucun objectif défini ce mois-ci.', 'color' => 'muted'];
        if ($pnl <= 0 && $goal > 0) return ['text' => 'Tu t\'éloignes de l\'objectif — remonte la pente !', 'color' => 'down'];
        if ($pct >= 100) return ['text' => '🎯 Objectif du mois atteint ! Excellent travail.', 'color' => 'up'];
        if ($pct >= 75)  return ['text' => '💪 Tu es à ' . $pct . '% de l\'objectif — continue !', 'color' => 'up'];
        if ($pct >= 50)  return ['text' => '📈 A mi-chemin vers l\'objectif (' . $pct . '%).', 'color' => 'gold'];
        if ($pct >= 25)  return ['text' => '⚡ Tu avances (' . $pct . '%) — reste discipliné.', 'color' => 'gold'];
        return ['text' => 'Début de mois — ' . $pct . '% de l\'objectif en cours.', 'color' => 'muted'];
    }
}
