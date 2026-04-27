<?php
abstract class Model {
    protected PDO $db;
    public function __construct() { $this->db = Database::getInstance(); }
    protected function query(string $sql, array $p = []): PDOStatement {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($p);
        return $stmt;
    }
}
