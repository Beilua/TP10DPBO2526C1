<?php

declare(strict_types=1);

final class GuitarType extends Model
{
    public function all(): array
    {
        return $this->run('SELECT * FROM guitar_types ORDER BY name')->fetchAll();
    }

    public function find(int $id): array
    {
        return $this->one('SELECT * FROM guitar_types WHERE id = ?', [$id]);
    }

    public function save(array $data, ?int $id): void
    {
        $fields = [
            $this->required($data['name'] ?? '', 'Type name', 60),
            $this->required($data['description'] ?? '', 'Description', 255),
        ];
        if ($id === null) {
            $this->run('INSERT INTO guitar_types (name, description) VALUES (?, ?)', $fields);
        } else {
            $this->change('UPDATE guitar_types SET name = ?, description = ? WHERE id = ?', [...$fields, $id]);
        }
    }

    public function delete(int $id): void
    {
        $this->change('DELETE FROM guitar_types WHERE id = ?', [$id]);
    }
}
