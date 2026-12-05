<?php

declare(strict_types=1);

// base model for database access
abstract class Model
{
    // store database connection
    public function __construct(protected PDO $db)
    {
    }

    // declare shared data operations
    abstract public function all(): array;
    abstract public function find(int $id): array;
    abstract public function save(array $data, ?int $id): void;
    abstract public function delete(int $id): void;

    // prepare and run query
    protected function run(string $sql, array $parameters = []): PDOStatement
    {
        $query = $this->db->prepare($sql);
        // bind each parameter with its type
        foreach ($parameters as $index => $value) {
            $type = match (true) {
                is_int($value) => PDO::PARAM_INT,
                $value === null => PDO::PARAM_NULL,
                default => PDO::PARAM_STR,
            };
            $query->bindValue($index + 1, $value, $type);
        }
        try {
            $query->execute();
        } catch (PDOException $error) {
            // translate common database errors
            throw match ((int) ($error->errorInfo[1] ?? 0)) {
                1062 => new DomainException('That name or email is already registered.'),
                1451 => new DomainException('This record is still used by another record and cannot be deleted.'),
                1452 => new DomainException('A selected record no longer exists.'),
                default => $error,
            };
        }

        return $query;
    }

    // fetch single record or fail
    protected function one(string $sql, array $parameters): array
    {
        $record = $this->run($sql, $parameters)->fetch();
        if ($record === false) {
            throw new DomainException('Record not found.');
        }
        return $record;
    }

    // run change and require affected row
    protected function change(string $sql, array $parameters): void
    {
        if ($this->run($sql, $parameters)->rowCount() === 0) {
            throw new DomainException('Record not found.');
        }
    }

    // validate required text
    protected function required(string $value, string $label, int $maxLength): string
    {
        $value = trim($value);
        if ($value === '' || mb_strlen($value, 'UTF-8') > $maxLength) {
            throw new DomainException("$label is required and can contain up to $maxLength characters.");
        }
        return $value;
    }

    // validate whole number
    protected function integer(string $value, string $label, int $minimum): int
    {
        $number = filter_var($value, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => $minimum, 'max_range' => 4294967295],
        ]);
        if ($number === false) {
            throw new DomainException("$label must be a whole number of at least $minimum.");
        }
        return $number;
    }

    // validate money value
    protected function money(string $value, string $label): string
    {
        if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $value)) {
            throw new DomainException("$label must be between 0 and 9,999,999,999.99.");
        }
        return $value;
    }

    // run operation in transaction
    protected function transaction(callable $operation): void
    {
        $this->db->beginTransaction();
        try {
            $operation();
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }
}
