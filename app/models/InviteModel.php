<?php
class InviteModel extends Model {

    // ── Demandes d'inscription ───────────────────────────────────

    public function createRequest(string $username, string $email, string $message): int {
        // Vérifie si une demande existe déjà pour cet email
        $existing = $this->query(
            'SELECT id, status FROM registration_requests WHERE email=? LIMIT 1', [$email]
        )->fetch();
        if ($existing) return -1; // Email déjà en demande

        $this->query(
            'INSERT INTO registration_requests (username,email,message) VALUES (?,?,?)',
            [$username, $email, $message]
        );
        return (int)$this->db->lastInsertId();
    }

    public function getAllRequests(): array {
        return $this->query(
            'SELECT r.*, ic.code, ic.used, ic.expires_at
             FROM registration_requests r
             LEFT JOIN invite_codes ic ON ic.request_id=r.id
             ORDER BY r.created_at DESC'
        )->fetchAll();
    }

    public function getRequest(int $id): ?array {
        $r = $this->query('SELECT * FROM registration_requests WHERE id=? LIMIT 1', [$id])->fetch();
        return $r ?: null;
    }

    public function updateStatus(int $id, string $status): void {
        $this->query('UPDATE registration_requests SET status=? WHERE id=?', [$status, $id]);
    }

    public function deleteRequest(int $id): void {
        $this->query('DELETE FROM registration_requests WHERE id=?', [$id]);
    }

    // ── Codes d'invitation ───────────────────────────────────────

    public function generateCode(int $requestId, string $email): string {
        // Supprime un ancien code si existant
        $this->query('DELETE FROM invite_codes WHERE request_id=?', [$requestId]);

        // Génère un code lisible : XXX-XXXX-XXX
        $code = strtoupper(
            substr(bin2hex(random_bytes(2)), 0, 3) . '-' .
            substr(bin2hex(random_bytes(2)), 0, 4) . '-' .
            substr(bin2hex(random_bytes(2)), 0, 3)
        );

        $expiresAt = date('Y-m-d H:i:s', strtotime('+7 days'));
        $this->query(
            'INSERT INTO invite_codes (code,email,request_id,expires_at) VALUES (?,?,?,?)',
            [$code, $email, $requestId, $expiresAt]
        );
        $this->updateStatus($requestId, 'approved');
        return $code;
    }

    public function validateCode(string $code, string $email): ?array {
        $r = $this->query(
            'SELECT ic.*, rr.username AS requested_username
             FROM invite_codes ic
             JOIN registration_requests rr ON rr.id=ic.request_id
             WHERE ic.code=? AND ic.email=? AND ic.used=0 AND ic.expires_at > NOW()
             LIMIT 1',
            [strtoupper(trim($code)), $email]
        )->fetch();
        return $r ?: null;
    }

    public function markUsed(string $code): void {
        $this->query('UPDATE invite_codes SET used=1 WHERE code=?', [$code]);
    }

    public function getPendingCount(): int {
        return (int)$this->query(
            'SELECT COUNT(*) FROM registration_requests WHERE status="pending"'
        )->fetchColumn();
    }
}
