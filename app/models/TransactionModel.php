<?php
class TransactionModel extends Model {

    public function getAllByUser(int $uid): array {
        return $this->query(
            'SELECT * FROM transactions WHERE user_id=? ORDER BY date DESC, id DESC',
            [$uid]
        )->fetchAll();
    }

    public function create(int $uid, string $date, string $type, float $amount, string $note): void {
        $this->query(
            'INSERT INTO transactions (user_id,date,type,amount,note) VALUES (?,?,?,?,?)',
            [$uid, $date, $type, $amount, $note]
        );
    }

    public function delete(int $id, int $uid): void {
        $this->query('DELETE FROM transactions WHERE id=? AND user_id=?', [$id, $uid]);
    }

    // Somme nette des transactions (dépôts - retraits)
    public function getNetTransactions(int $uid): float {
        $r = $this->query(
            'SELECT COALESCE(SUM(CASE WHEN type="deposit" THEN amount ELSE -amount END),0) AS net
             FROM transactions WHERE user_id=?',
            [$uid]
        )->fetch();
        return (float)($r['net'] ?? 0);
    }

    // Capital calculé = capital_initial + net_transactions + pnl_trades
    public function computeCurrentCapital(int $uid, float $capitalInitial, float $totalPnl): float {
        return round($capitalInitial + $this->getNetTransactions($uid) + $totalPnl, 2);
    }

    // Capital au début d'un mois donné (pour objectif %)
    public function getCapitalAtStartOfMonth(int $uid, float $capitalInitial, string $month): float {
        // Transactions avant le mois
        $txNet = (float)$this->query(
            'SELECT COALESCE(SUM(CASE WHEN type="deposit" THEN amount ELSE -amount END),0) AS net
             FROM transactions WHERE user_id=? AND date < ?',
            [$uid, $month . '-01']
        )->fetchColumn();

        // P&L des trades avant le mois
        $pnlBefore = (float)$this->query(
            'SELECT COALESCE(SUM(pnl),0) AS pnl FROM trades
             WHERE user_id=? AND date < ?',
            [$uid, $month . '-01']
        )->fetchColumn();

        return round($capitalInitial + $txNet + $pnlBefore, 2);
    }
}
