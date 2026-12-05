<?php

declare(strict_types=1);

// guitar type model
final class GuitarType extends Model
{
    // list guitar types
    public function all(): array
    {
        return $this->run('SELECT * FROM guitar_types ORDER BY name')->fetchAll();
    }

    // find guitar type by id
    public function find(int $id): array
    {
        return $this->one('SELECT * FROM guitar_types WHERE id = ?', [$id]);
    }

    // save guitar type data
    public function save(array $data, ?int $id): void
    {
        // build type fields
        $fields = [
            $this->required($data['name'] ?? '', 'Type name', 60),
            $this->required($data['description'] ?? '', 'Description', 255),
        ];
        // insert or update type
        if ($id === null) {
            $this->run('INSERT INTO guitar_types (name, description) VALUES (?, ?)', $fields);
        } else {
            $this->change('UPDATE guitar_types SET name = ?, description = ? WHERE id = ?', [...$fields, $id]);
        }
    }

    // delete guitar type record
    public function delete(int $id): void
    {
        $this->change('DELETE FROM guitar_types WHERE id = ?', [$id]);
    }
}
