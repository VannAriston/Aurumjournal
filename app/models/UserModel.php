<?php
class UserModel extends Model {

    public function findByEmail(string $email): ?array {
        $r = $this->query('SELECT * FROM users WHERE email=? LIMIT 1', [$email])->fetch();
        return $r ?: null;
    }

    public function findById(int $id): ?array {
        $r = $this->query('SELECT * FROM users WHERE id=? LIMIT 1', [$id])->fetch();
        return $r ?: null;
    }

    public function create(string $username, string $email, string $password): int {
        $this->query(
            'INSERT INTO users (username,email,password,capital_initial) VALUES (?,?,?,1000)',
            [$username, $email, password_hash($password, PASSWORD_BCRYPT)]
        );
        return (int)$this->db->lastInsertId();
    }

    public function updateProfile(int $id, string $username, string $email): bool {
        // Vérifie que l'email/username ne sont pas pris par un AUTRE user
        $emailTaken = $this->query(
            'SELECT COUNT(*) FROM users WHERE email=? AND id!=?', [$email,$id]
        )->fetchColumn();
        $userTaken = $this->query(
            'SELECT COUNT(*) FROM users WHERE username=? AND id!=?', [$username,$id]
        )->fetchColumn();
        if ($emailTaken || $userTaken) return false;
        $this->query('UPDATE users SET username=?,email=? WHERE id=?', [$username,$email,$id]);
        return true;
    }

    public function updatePassword(int $id, string $newPassword): void {
        $this->query('UPDATE users SET password=? WHERE id=?',
            [password_hash($newPassword, PASSWORD_BCRYPT), $id]);
    }

    public function updateCapital(int $userId, float $capital): void {
        $this->query('UPDATE users SET capital=? WHERE id=?', [$capital, $userId]);
    }

    public function updateCapitalInitial(int $userId, float $capital): void {
        $this->query('UPDATE users SET capital_initial=?,capital=? WHERE id=?', [$capital,$capital,$userId]);
    }

    public function updateGoal(int $userId, float $goal): void {
        $this->query('UPDATE users SET monthly_goal=? WHERE id=?', [$goal,$userId]);
    }

    public function setTrialEnd(int $id, string $trialEndsAt): void {
        $this->query('UPDATE users SET trial_ends_at=? WHERE id=?', [$trialEndsAt, $id]);
    }

    public function emailExists(string $email): bool {
        return (int)$this->query('SELECT COUNT(*) FROM users WHERE email=?', [$email])->fetchColumn() > 0;
    }

    public function usernameExists(string $username): bool {
        return (int)$this->query('SELECT COUNT(*) FROM users WHERE username=?', [$username])->fetchColumn() > 0;
    }

    // ── Admin ────────────────────────────────────────────────────
    public function getAllUsers(): array {
        return $this->query(
            'SELECT u.*,
               (SELECT COUNT(*) FROM trades WHERE user_id=u.id) AS trade_count,
               (SELECT COALESCE(SUM(pnl),0) FROM trades WHERE user_id=u.id) AS total_pnl
             FROM users u ORDER BY u.created_at DESC'
        )->fetchAll();
    }

    public function setRole(int $id, string $role): void {
        $this->query('UPDATE users SET role=? WHERE id=?', [$role,$id]);
    }

    public function deleteUser(int $id): void {
        $this->query('DELETE FROM users WHERE id=?', [$id]);
    }

    public function isAdmin(int $id): bool {
        $r = $this->query('SELECT role FROM users WHERE id=? LIMIT 1', [$id])->fetch();
        return ($r['role'] ?? '') === 'admin';
    }

    public function getGlobalStats(): array {
        $r = $this->query(
            'SELECT
               COUNT(DISTINCT u.id) AS total_users,
               COUNT(t.id)          AS total_trades,
               COALESCE(SUM(t.pnl),0) AS total_pnl,
               SUM(CASE WHEN t.result="win"  THEN 1 ELSE 0 END) AS wins,
               SUM(CASE WHEN t.result="loss" THEN 1 ELSE 0 END) AS losses
             FROM users u
             LEFT JOIN trades t ON t.user_id=u.id'
        )->fetch();
        return $r ?: [];
    }
}
