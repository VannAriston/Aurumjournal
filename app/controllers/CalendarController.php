<?php
class CalendarController extends Controller {
    private TradeModel $t;
    private TransactionModel $tx;

    public function __construct() {
        $this->t  = new TradeModel();
        $this->tx = new TransactionModel();
    }

    public function index(): void {
        $this->requireSubscription();
        $uid   = $_SESSION['user_id'];
        $year  = (int)($_GET['year']  ?? date('Y'));
        $month = (int)($_GET['month'] ?? date('n'));
        if ($month < 1)  { $month = 12; $year--; }
        if ($month > 12) { $month = 1;  $year++; }

        $monthKey     = sprintf('%04d-%02d', $year, $month);
        $capInit      = $_SESSION['capital_initial'] ?? 1000;

        // Capital réel au 1er du mois
        $startCapital = $this->tx->getCapitalAtStartOfMonth($uid, $capInit, $monthKey);

        // Objectif en % (depuis session dashboard)
        $goalPct      = (float)($_SESSION['monthly_goal'] ?? 0);
        $goalAmount   = $startCapital > 0 && $goalPct > 0
                        ? round($startCapital * $goalPct / 100, 2)
                        : 0;

        // P&L du mois affiché
        $monthPnl     = $this->t->getMonthlyPnlForMonth($uid, $monthKey);

        // Progression
        $progress     = $goalAmount > 0 ? round($monthPnl / $goalAmount * 100, 1) : 0;

        // Données calendrier
        $byDate       = $this->t->getCalendarMonth($uid, $monthKey);

        // Stats du mois
        $monthStats   = $this->t->getMonthStats($uid, $monthKey);

        $this->view('calendar/index', [
            'byDate'       => $byDate,
            'year'         => $year,
            'month'        => $month,
            'monthKey'     => $monthKey,
            'monthPnl'     => $monthPnl,
            'startCapital' => $startCapital,
            'goalPct'      => $goalPct,
            'goalAmount'   => $goalAmount,
            'progress'     => $progress,
            'monthStats'   => $monthStats,
            'capital'      => $_SESSION['capital'],
            'flash'        => $this->getFlash(),
            'csrf_token'   => $this->generateCsrf(),
        ]);
    }

    public function setGoal(): void {
        $this->verifyCsrf();
        $this->requireSubscription();
        $uid   = $_SESSION['user_id'];
        $month = $this->sanitize($_POST['month'] ?? date('Y-m'));
        $goal  = max(0, (float)($_POST['goal'] ?? 0));
        $this->t->setMonthlyGoal($uid, $month, $goal);
        $this->flash('success', 'Objectif mis à jour ✓');
        $this->redirect('/calendar?year='.substr($month,0,4).'&month='.(int)substr($month,5,2));
    }
}
