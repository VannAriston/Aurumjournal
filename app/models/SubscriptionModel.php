<?php
class SubscriptionModel extends Model {

    // ── Récupérer l'abonnement d'un user ─────────────────────────
    public function getByUser(int $uid): ?array {
        $r = $this->query('SELECT * FROM subscriptions WHERE user_id=? LIMIT 1', [$uid])->fetch();
        return $r ?: null;
    }

    // ── Vérifier si l'accès est autorisé ─────────────────────────
    public function hasAccess(int $uid): array {
        $sub = $this->getByUser($uid);

        // Accès gratuit admin
        if ($sub && $sub['free_access']) {
            return ['access' => true, 'status' => 'free', 'sub' => $sub];
        }

        // Abonnement actif payant
        if ($sub && $sub['status'] === 'active' && strtotime($sub['expires_at']) > time()) {
            return ['access' => true, 'status' => 'active', 'sub' => $sub];
        }

        // Période de grâce après expiration
        if ($sub && $sub['grace_until'] && strtotime($sub['grace_until']) > time()) {
            return ['access' => true, 'status' => 'grace', 'sub' => $sub,
                    'grace_until' => $sub['grace_until']];
        }

        // Période d'essai (7 jours depuis création du compte)
        $user = $this->query('SELECT trial_ends_at FROM users WHERE id=? LIMIT 1', [$uid])->fetch();
        if ($user && $user['trial_ends_at'] && strtotime($user['trial_ends_at']) > time()) {
            $daysLeft = ceil((strtotime($user['trial_ends_at']) - time()) / 86400);
            return ['access' => true, 'status' => 'trial', 'sub' => $sub,
                    'trial_ends_at' => $user['trial_ends_at'], 'days_left' => $daysLeft];
        }

        return ['access' => false, 'status' => 'expired', 'sub' => $sub];
    }

    // ── Activer un abonnement payant ──────────────────────────────
    public function activate(int $uid, string $plan, string $method, string $paymentId, float $amount): void {
        $now      = date('Y-m-d H:i:s');
        $duration = $plan === 'annual' ? '+1 year' : '+1 month';
        $expires  = date('Y-m-d H:i:s', strtotime($duration));
        $grace    = date('Y-m-d H:i:s', strtotime($expires . ' +' . GRACE_DAYS . ' days'));

        $existing = $this->getByUser($uid);
        if ($existing && $existing['status'] === 'active' && strtotime($existing['expires_at']) > time()) {
            $expires = date('Y-m-d H:i:s', strtotime($existing['expires_at'] . ' ' . $duration));
            $grace   = date('Y-m-d H:i:s', strtotime($expires . ' +' . GRACE_DAYS . ' days'));
        }

        if ($existing) {
            $this->query(
                'UPDATE subscriptions SET plan=?,status="active",payment_method=?,
                 starts_at=?,expires_at=?,grace_until=?,amount_paid=? WHERE user_id=?',
                [$plan, $method, $now, $expires, $grace, $amount, $uid]
            );
        } else {
            $this->query(
                'INSERT INTO subscriptions (user_id,plan,status,payment_method,starts_at,expires_at,grace_until,amount_paid)
                 VALUES (?,?,?,?,?,?,?,?)',
                [$uid, $plan, 'active', $method, $now, $expires, $grace, $amount]
            );
        }
        $col = $method === 'stripe' ? 'stripe_id' : 'paypal_id';
        $this->query("UPDATE subscriptions SET {$col}=? WHERE user_id=?", [$paymentId, $uid]);
    }

    // ── Accès gratuit admin ───────────────────────────────────────
    public function grantFreeAccess(int $uid): void {
        $now      = date('Y-m-d H:i:s');
        $existing = $this->getByUser($uid);
        if ($existing) {
            $this->query(
                'UPDATE subscriptions SET free_access=1,status="active",free_granted_at=? WHERE user_id=?',
                [$now, $uid]
            );
        } else {
            $this->query(
                'INSERT INTO subscriptions (user_id,plan,status,free_access,payment_method,free_granted_at)
                 VALUES (?,?,?,?,?,?)',
                [$uid, 'monthly', 'active', 1, 'admin', $now]
            );
        }
    }

    public function revokeFreeAccess(int $uid): void {
        $this->query(
            'UPDATE subscriptions SET free_access=0,free_granted_at=NULL WHERE user_id=?', [$uid]
        );
        $sub = $this->getByUser($uid);
        if ($sub && (!$sub['expires_at'] || strtotime($sub['expires_at']) < time())) {
            $this->query('UPDATE subscriptions SET status="expired" WHERE user_id=?', [$uid]);
        }
    }

    // ── Enregistrer un paiement ───────────────────────────────────
    public function logPayment(int $uid, string $plan, float $amount, string $method, string $paymentId, string $status = 'completed'): void {
        $this->query(
            'INSERT INTO payments (user_id,plan,amount,currency,payment_method,payment_id,status)
             VALUES (?,?,?,?,?,?,?)',
            [$uid, $plan, $amount, 'EUR', $method, $paymentId, $status]
        );
    }

    // ── Stats admin ───────────────────────────────────────────────
    public function getAllSubscriptions(): array {
        return $this->query(
            'SELECT s.*, u.username, u.email, u.created_at AS user_created_at, u.trial_ends_at
             FROM subscriptions s JOIN users u ON u.id=s.user_id
             ORDER BY s.updated_at DESC'
        )->fetchAll();
    }

    public function getRevenueStats(): array {
        $r = $this->query(
            'SELECT COUNT(*) AS total_payments, SUM(amount) AS total_revenue,
               SUM(CASE WHEN plan="monthly" THEN amount ELSE 0 END) AS monthly_revenue,
               SUM(CASE WHEN plan="annual"  THEN amount ELSE 0 END) AS annual_revenue,
               COUNT(DISTINCT user_id) AS paying_users
             FROM payments WHERE status="completed"'
        )->fetch();
        return $r ?: [];
    }

    public function getPaymentHistory(int $uid): array {
        return $this->query(
            'SELECT * FROM payments WHERE user_id=? ORDER BY created_at DESC', [$uid]
        )->fetchAll();
    }

    // ── Vérifier si l'essai vient d'expirer (pour notifier au login) ──
    public function checkTrialExpiry(int $uid): bool {
        $r = $this->query(
            'SELECT trial_ends_at, trial_notified FROM users WHERE id=? LIMIT 1', [$uid]
        )->fetch();
        if (!$r || !$r['trial_ends_at']) return false;
        // Essai expiré et notification pas encore envoyée
        return strtotime($r['trial_ends_at']) < time() && !$r['trial_notified'];
    }

    public function markTrialNotified(int $uid): void {
        $this->query('UPDATE users SET trial_notified=1 WHERE id=?', [$uid]);
    }

    // ── Jours depuis l'accès gratuit ─────────────────────────────
    public function freeDaysSince(string $grantedAt): int {
        return (int)floor((time() - strtotime($grantedAt)) / 86400);
    }
}
