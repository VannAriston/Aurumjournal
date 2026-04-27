<?php
class StrategyModel extends Model {

    // ── Checklists ───────────────────────────────────────────────

    public function getAllChecklists(int $uid): array {
        $lists = $this->query(
            'SELECT * FROM strategy_checklists WHERE user_id=? ORDER BY position ASC, id ASC',
            [$uid]
        )->fetchAll();

        foreach ($lists as &$list) {
            $list['items'] = $this->getItems($list['id']);
        }
        return $lists;
    }

    public function getChecklist(int $id, int $uid): ?array {
        $r = $this->query(
            'SELECT * FROM strategy_checklists WHERE id=? AND user_id=? LIMIT 1',
            [$id, $uid]
        )->fetch();
        if (!$r) return null;
        $r['items'] = $this->getItems($id);
        return $r;
    }

    public function createChecklist(int $uid, string $name): int {
        $pos = (int)$this->query(
            'SELECT COALESCE(MAX(position),0)+1 FROM strategy_checklists WHERE user_id=?', [$uid]
        )->fetchColumn();
        $this->query(
            'INSERT INTO strategy_checklists (user_id,name,position) VALUES (?,?,?)',
            [$uid, $name, $pos]
        );
        return (int)$this->db->lastInsertId();
    }

    public function renameChecklist(int $id, int $uid, string $name): void {
        $this->query(
            'UPDATE strategy_checklists SET name=? WHERE id=? AND user_id=?',
            [$name, $id, $uid]
        );
    }

    public function deleteChecklist(int $id, int $uid): void {
        $this->query(
            'DELETE FROM strategy_checklists WHERE id=? AND user_id=?', [$id, $uid]
        );
    }

    // ── Items ────────────────────────────────────────────────────

    public function getItems(int $checklistId): array {
        return $this->query(
            'SELECT * FROM strategy_items WHERE checklist_id=? ORDER BY position ASC, id ASC',
            [$checklistId]
        )->fetchAll();
    }

    public function addItem(int $checklistId, int $uid, string $label): int {
        $pos = (int)$this->query(
            'SELECT COALESCE(MAX(position),0)+1 FROM strategy_items WHERE checklist_id=?',
            [$checklistId]
        )->fetchColumn();
        $this->query(
            'INSERT INTO strategy_items (checklist_id,user_id,label,position) VALUES (?,?,?,?)',
            [$checklistId, $uid, $label, $pos]
        );
        return (int)$this->db->lastInsertId();
    }

    public function toggleItem(int $itemId, int $uid): bool {
        $r = $this->query(
            'SELECT checked FROM strategy_items WHERE id=? AND user_id=? LIMIT 1',
            [$itemId, $uid]
        )->fetch();
        if (!$r) return false;
        $newVal = $r['checked'] ? 0 : 1;
        $this->query(
            'UPDATE strategy_items SET checked=? WHERE id=? AND user_id=?',
            [$newVal, $itemId, $uid]
        );
        return (bool)$newVal;
    }

    public function deleteItem(int $itemId, int $uid): void {
        $this->query(
            'DELETE FROM strategy_items WHERE id=? AND user_id=?', [$itemId, $uid]
        );
    }

    public function resetChecklist(int $checklistId, int $uid): void {
        $this->query(
            'UPDATE strategy_items SET checked=0 WHERE checklist_id=? AND user_id=?',
            [$checklistId, $uid]
        );
    }

    public function resetAllChecklists(int $uid): void {
        $this->query(
            'UPDATE strategy_items SET checked=0 WHERE user_id=?', [$uid]
        );
    }

    public function renameItem(int $itemId, int $uid, string $label): void {
        $this->query(
            'UPDATE strategy_items SET label=? WHERE id=? AND user_id=?',
            [$label, $itemId, $uid]
        );
    }
}
