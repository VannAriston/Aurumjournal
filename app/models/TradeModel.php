<?php
class TradeModel extends Model {

    public function getAllByUser(int $uid, string $filter='all', string $sort='date', string $order='DESC',
                                string $pair='', string $dateFrom='', string $dateTo='', string $dir=''): array {
        $sorts  = ['date','pnl','pair','result','created_at'];
        $orders = ['ASC','DESC'];
        $sort  = in_array($sort,  $sorts)  ? $sort  : 'date';
        $order = in_array($order, $orders) ? $order : 'DESC';
        $sql   = 'SELECT * FROM trades WHERE user_id=?';
        $p     = [$uid];
        if (in_array($filter, ['win','loss','be','slp'])) { $sql .= ' AND result=?'; $p[] = $filter; }
        if ($pair)     { $sql .= ' AND pair=?';      $p[] = $pair; }
        if ($dateFrom) { $sql .= ' AND date>=?';     $p[] = $dateFrom; }
        if ($dateTo)   { $sql .= ' AND date<=?';     $p[] = $dateTo; }
        if (in_array($dir, ['LONG','SHORT'])) { $sql .= ' AND direction=?'; $p[] = $dir; }
        $sql .= " ORDER BY $sort $order";
        return $this->query($sql, $p)->fetchAll();
    }

    public function findById(int $id, int $uid): ?array {
        $r = $this->query('SELECT * FROM trades WHERE id=? AND user_id=?', [$id, $uid])->fetch();
        return $r ?: null;
    }

    public function create(array $d): void {
        $this->query(
            'INSERT INTO trades (user_id,date,pair,direction,result,pnl,rr,setup,note,screenshot)
             VALUES (:user_id,:date,:pair,:direction,:result,:pnl,:rr,:setup,:note,:screenshot)',
            [':user_id'=>$d['user_id'],':date'=>$d['date'],':pair'=>$d['pair'],
             ':direction'=>$d['direction'],':result'=>$d['result'],':pnl'=>$d['pnl'],
             ':rr'=>$d['rr']??null,':setup'=>$d['setup']??null,':note'=>$d['note']??null,
             ':screenshot'=>$d['screenshot']??null]
        );
    }

    public function update(int $id, int $uid, array $d): void {
        $this->query(
            'UPDATE trades SET date=:date,pair=:pair,direction=:direction,result=:result,
             pnl=:pnl,rr=:rr,setup=:setup,note=:note,screenshot=:screenshot
             WHERE id=:id AND user_id=:uid',
            [':date'=>$d['date'],':pair'=>$d['pair'],':direction'=>$d['direction'],
             ':result'=>$d['result'],':pnl'=>$d['pnl'],':rr'=>$d['rr']??null,
             ':setup'=>$d['setup']??null,':note'=>$d['note']??null,
             ':screenshot'=>$d['screenshot']??null,':id'=>$id,':uid'=>$uid]
        );
    }

    public function findByScreenshot(string $filename, int $uid): ?array {
        $r = $this->query(
            'SELECT * FROM trades WHERE screenshot=? AND user_id=? LIMIT 1',
            [$filename, $uid]
        )->fetch();
        return $r ?: null;
    }

    public function delete(int $id, int $uid): void {
        $this->query('DELETE FROM trades WHERE id=? AND user_id=?', [$id, $uid]);
    }

    public function getStats(int $uid): array {
        $r = $this->query('SELECT * FROM v_user_stats WHERE user_id=?', [$uid])->fetch();
        return $r ?: ['total_trades'=>0,'total_pnl'=>0,'wins'=>0,'losses'=>0,'bes'=>0,
                      'win_rate'=>0,'avg_win'=>0,'avg_loss'=>0,'best_trade'=>0,'worst_trade'=>0,'slps'=>0];
    }

    public function getMonthlyPnl(int $uid): array {
        return $this->query(
            'SELECT DATE_FORMAT(date,"%Y-%m") AS month, SUM(pnl) AS pnl, COUNT(*) AS trades
             FROM trades WHERE user_id=? GROUP BY month ORDER BY month ASC LIMIT 12', [$uid]
        )->fetchAll();
    }

    public function getDailyEquity(int $uid, float $capital): array {
        $rows = $this->query(
            'SELECT date, SUM(pnl) AS daily_pnl FROM trades WHERE user_id=?
             GROUP BY date ORDER BY date ASC', [$uid]
        )->fetchAll();
        $equity = $capital; $out = [];
        foreach ($rows as $r) { $equity += $r['daily_pnl']; $out[] = ['date'=>$r['date'],'equity'=>round($equity,2)]; }
        return $out;
    }

    public function getStreak(int $uid): array {
        $rows = $this->query(
            'SELECT result FROM trades WHERE user_id=? AND result!="be"
             ORDER BY date DESC, id DESC LIMIT 20', [$uid]
        )->fetchAll();
        if (empty($rows)) return ['type'=>null,'count'=>0];
        $type = $rows[0]['result']; $count = 0;
        foreach ($rows as $r) { if ($r['result']===$type) $count++; else break; }
        return ['type'=>$type,'count'=>$count];
    }

    public function getDistribution(int $uid): array {
        $r = $this->query(
            'SELECT
               SUM(CASE WHEN result="win"  THEN 1 ELSE 0 END) AS wins,
               SUM(CASE WHEN result="loss" THEN 1 ELSE 0 END) AS losses,
               SUM(CASE WHEN result="be"   THEN 1 ELSE 0 END) AS bes,
               SUM(CASE WHEN result="slp"  THEN 1 ELSE 0 END) AS slps
             FROM trades WHERE user_id=?', [$uid]
        )->fetch();
        return $r ?: ['wins'=>0,'losses'=>0,'bes'=>0,'slps'=>0];
    }

    public function getCalendarMonth(int $uid, string $month): array {
        $rows = $this->query(
            'SELECT date, SUM(pnl) AS day_pnl, COUNT(*) AS count,
                    SUM(CASE WHEN result="win"  THEN 1 ELSE 0 END) AS wins,
                    SUM(CASE WHEN result="loss" THEN 1 ELSE 0 END) AS losses,
                    SUM(CASE WHEN result="be"   THEN 1 ELSE 0 END) AS bes,
                    SUM(CASE WHEN result="slp"  THEN 1 ELSE 0 END) AS slps
             FROM trades WHERE user_id=? AND DATE_FORMAT(date,"%Y-%m")=?
             GROUP BY date ORDER BY date ASC',
            [$uid, $month]
        )->fetchAll();
        $out = [];
        foreach ($rows as $r) $out[$r['date']] = $r;
        return $out;
    }

    public function getMonthlyGoal(int $uid, string $month): float {
        $r = $this->query(
            'SELECT goal FROM monthly_goals WHERE user_id=? AND month=? LIMIT 1',
            [$uid, $month]
        )->fetch();
        return $r ? (float)$r['goal'] : 0;
    }

    public function setMonthlyGoal(int $uid, string $month, float $goal): void {
        $this->query(
            'INSERT INTO monthly_goals (user_id,month,goal) VALUES (?,?,?)
             ON DUPLICATE KEY UPDATE goal=VALUES(goal)',
            [$uid, $month, $goal]
        );
    }

    public function getMonthStats(int $uid, string $month): array {
        $r = $this->query(
            'SELECT
               COUNT(*) AS total,
               COALESCE(SUM(pnl),0) AS pnl,
               SUM(CASE WHEN result="win"  THEN 1 ELSE 0 END) AS wins,
               SUM(CASE WHEN result="loss" THEN 1 ELSE 0 END) AS losses,
               SUM(CASE WHEN result="be"   THEN 1 ELSE 0 END) AS bes,
               COALESCE(MAX(pnl),0) AS best,
               COALESCE(MIN(pnl),0) AS worst,
               ROUND(SUM(CASE WHEN result="win" THEN 1 ELSE 0 END)*100.0/
                 NULLIF(SUM(CASE WHEN result!="be" THEN 1 ELSE 0 END),0),1) AS win_rate
             FROM trades WHERE user_id=? AND DATE_FORMAT(date,"%Y-%m")=?',
            [$uid, $month]
        )->fetch();
        return $r ?: ['total'=>0,'pnl'=>0,'wins'=>0,'losses'=>0,'bes'=>0,'best'=>0,'worst'=>0,'win_rate'=>0];
    }

    public function getMonthlyPnlForMonth(int $uid, string $month): float {
        $r = $this->query(
            'SELECT COALESCE(SUM(pnl),0) AS pnl FROM trades
             WHERE user_id=? AND DATE_FORMAT(date,"%Y-%m")=?',
            [$uid, $month]
        )->fetch();
        return (float)($r['pnl'] ?? 0);
    }

    public function getUsedPairs(int $uid): array {
        return $this->query(
            'SELECT DISTINCT pair FROM trades WHERE user_id=? ORDER BY pair ASC', [$uid]
        )->fetchAll(PDO::FETCH_COLUMN);
    }

    public function exportCsv(int $uid): array {
        return $this->query(
            'SELECT date,pair,direction,result,pnl,rr,setup,note FROM trades
             WHERE user_id=? ORDER BY date DESC', [$uid]
        )->fetchAll();
    }
}
