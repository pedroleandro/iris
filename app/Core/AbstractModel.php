<?php

declare(strict_types=1);

namespace App\Core;

use InvalidArgumentException;
use PDO;
use PDOStatement;
use Throwable;

abstract class AbstractModel
{
    protected string $table;
    protected string $primaryKey = 'id';
    protected array $fillable = [];
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function all(): array
    {
        return $this->query("SELECT * FROM {$this->table} ORDER BY {$this->primaryKey}")->fetchAll();
    }

    public function find(int $id): ?array
    {
        $row = $this->query(
            "SELECT * FROM {$this->table} WHERE {$this->primaryKey} = :id LIMIT 1",
            ['id' => $id]
        )->fetch();

        return $row ?: null;
    }

    public function findBy(string $column, mixed $value): ?array
    {
        $this->assertColumn($column);

        $row = $this->query(
            "SELECT * FROM {$this->table} WHERE {$column} = :value LIMIT 1",
            ['value' => $value]
        )->fetch();

        return $row ?: null;
    }

    public function where(string $column, mixed $value): array
    {
        $this->assertColumn($column);

        return $this->query(
            "SELECT * FROM {$this->table} WHERE {$column} = :value ORDER BY {$this->primaryKey}",
            ['value' => $value]
        )->fetchAll();
    }

    public function count(): int
    {
        return (int) $this->query("SELECT COUNT(*) FROM {$this->table}")->fetchColumn();
    }

    public function create(array $data): int
    {
        $data = $this->onlyFillable($data);

        $columns = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_map(fn ($column) => ":{$column}", array_keys($data)));

        $this->query("INSERT INTO {$this->table} ({$columns}) VALUES ({$placeholders})", $data);

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $data = $this->onlyFillable($data);

        $set = implode(', ', array_map(fn ($column) => "{$column} = :{$column}", array_keys($data)));

        $statement = $this->query(
            "UPDATE {$this->table} SET {$set} WHERE {$this->primaryKey} = :__id",
            [...$data, '__id' => $id]
        );

        return $statement->rowCount() > 0;
    }

    public function delete(int $id): bool
    {
        return $this->query(
                "DELETE FROM {$this->table} WHERE {$this->primaryKey} = :id",
                ['id' => $id]
            )->rowCount() > 0;
    }

    public function transaction(callable $callback): mixed
    {
        $this->db->beginTransaction();

        try {
            $result = $callback($this);
            $this->db->commit();

            return $result;
        } catch (Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }

    protected function query(string $sql, array $params = []): PDOStatement
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);

        return $statement;
    }

    protected function onlyFillable(array $data): array
    {
        $data = array_intersect_key($data, array_flip($this->fillable));

        if ($data === []) {
            throw new InvalidArgumentException('Nenhum campo permitido foi informado.');
        }

        return $data;
    }

    protected function assertColumn(string $column): void
    {
        if (!preg_match('/^[a-z_][a-z0-9_]*$/', $column)) {
            throw new InvalidArgumentException("Coluna inválida: {$column}");
        }
    }
}