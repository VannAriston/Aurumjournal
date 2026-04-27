<?php
class NotebookModel extends Model {

    public function get(int $uid): array {
        $r = $this->query('SELECT * FROM notebook WHERE user_id=? LIMIT 1', [$uid])->fetch();
        return $r ?: [
            'objectives'     => '',
            'notes'          => '',
            'trading_rules'  => '',
            'mental_journal' => '',
            'updated_at'     => null,
        ];
    }

    public function save(int $uid, string $objectives, string $notes, string $rules, string $mental): void {
        $this->query(
            'INSERT INTO notebook (user_id,objectives,notes,trading_rules,mental_journal)
             VALUES (?,?,?,?,?)
             ON DUPLICATE KEY UPDATE
               objectives=VALUES(objectives),
               notes=VALUES(notes),
               trading_rules=VALUES(trading_rules),
               mental_journal=VALUES(mental_journal),
               updated_at=NOW()',
            [$uid, $objectives, $notes, $rules, $mental]
        );
    }
}
