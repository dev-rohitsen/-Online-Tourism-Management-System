<?php
require_once dirname(__DIR__) . '/includes/D1Client.php';

class DBConnection
{
    public D1Client $conn;

    public function __construct()
    {
        $this->conn = new D1Client();
    }

    public function query(string $sql, array $params = []): array
    {
        return $this->conn->query($sql, $params);
    }

    public function fetchAll(string $sql, array $params = []): array
    {
        return $this->conn->fetchAll($sql, $params);
    }

    public function fetchOne(string $sql, array $params = []): ?array
    {
        return $this->conn->fetchOne($sql, $params);
    }

    public function execute(string $sql, array $params = []): bool
    {
        return $this->conn->execute($sql, $params);
    }

    public function batch(array $statements): array
    {
        return $this->conn->batch($statements);
    }

    public function lastInsertId(): int|string
    {
        return $this->conn->lastInsertId();
    }

    public function getLastError(): ?string
    {
        return $this->conn->getLastError();
    }

    public function ping(): bool
    {
        return $this->conn->ping();
    }
}
