<?php
declare(strict_types=1);

namespace App;

use OutOfBoundsException;
use InvalidArgumentException;

final class UsersTableWrapper implements TableWrapperInterface
{
    private array $rows = [];
    private int $nextId = 1;
    private const COLUMNS = ['id', 'name', 'email', 'age'];

    public function insert(array $values): void
    {
        if (!array_key_exists('name', $values) || !array_key_exists('email', $values)) {
            throw new InvalidArgumentException('name и email обязательны');
        }
        $id = $this->nextId++;
        $this->rows[$id] = [
            'id'    => $id,
            'name'  => (string)$values['name'],
            'email' => (string)$values['email'],
            'age'   => array_key_exists('age', $values) ? (int)$values['age'] : null,
        ];
    }

    public function update(int $id, array $values): array
    {
        if (!isset($this->rows[$id])) {
            throw new OutOfBoundsException("Row {$id} not found");
        }
        foreach ($values as $k => $v) {
            if ($k === 'id' || !in_array($k, self::COLUMNS, true)) continue;
            if ($k === 'age' && $v !== null) $v = (int)$v;
            if (($k === 'name' || $k === 'email') && $v !== null) $v = (string)$v;
            $this->rows[$id][$k] = $v;
        }
        return $this->rows[$id];
    }

    public function delete(int $id): void
    {
        if (!isset($this->rows[$id])) {
            throw new OutOfBoundsException("Row {$id} not found");
        }
        unset($this->rows[$id]);
    }

    public function get(): array
    {
        ksort($this->rows);
        return array_values($this->rows);
    }
}
